<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Refund;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class CustomerNotificationService
{
    /**
     * Mengambil seluruh notifikasi aktif untuk customer yang sedang login.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function forUser(?User $user): Collection
    {
        if (! $user) {
            return collect();
        }

        $notifications = collect();
        $tomorrow = Carbon::tomorrow()->toDateString();
        $today = Carbon::today()->toDateString();

        // 1. Notifikasi H-1: Trip / Sewa Armada berangkat BESOK
        $h1Bookings = Booking::with(['trip.package', 'package', 'vehicle'])
            ->where('user_id', $user->id)
            ->whereIn('booking_status', ['confirmed', 'completed'])
            ->whereIn('payment_status', ['partial', 'paid'])
            ->where(function ($q) use ($tomorrow) {
                $q->whereHas('trip', fn ($t) => $t->whereDate('departure_date', $tomorrow))
                    ->orWhereDate('private_departure_date', $tomorrow)
                    ->orWhereDate('rental_date', $tomorrow);
            })
            ->get();

        foreach ($h1Bookings as $b) {
            $title = $b->trip?->package?->name ?? $b->package?->name ?? $b->vehicle?->name ?? $b->selected_armada ?? __('customer.notifications.fallback_trip');
            $departureTime = __('customer.notifications.fallback_time');
            if ($b->trip?->departure_time) {
                try {
                    $departureTime = Carbon::parse($b->trip->departure_time)->format('H:i') . ' WIB';
                } catch (\Exception $e) {
                    $departureTime = __('customer.notifications.fallback_time');
                }
            } elseif (! $b->package_id && $b->pickup_details) {
                $departureTime = $b->pickup_details . ' WIB';
            }
            $meetingPoint = $b->pickup_location ?: ($b->trip?->meeting_point ?: __('customer.notifications.fallback_meeting'));

            $notifications->push([
                'id' => 'h1-' . $b->id,
                'type' => 'h1_reminder',
                'level' => 'urgent',
                'icon' => 'calendar-clock',
                'title' => __('customer.notifications.departure_tomorrow_title'),
                'message' => __('customer.notifications.departure_tomorrow_msg', [
                    'title' => $title,
                    'time' => $departureTime,
                    'meeting' => $meetingPoint,
                ]),
                'booking_code' => $b->booking_code,
                'url' => localized_route('customer.bookings.detail', ['bookingCode' => $b->booking_code]),
                'date' => Carbon::tomorrow()->translatedFormat('d M Y'),
                'is_unread' => true,
            ]);
        }

        // 2. Notifikasi HARI-H: Trip / Sewa Armada berangkat HARI INI
        $todayBookings = Booking::with(['trip.package', 'package', 'vehicle'])
            ->where('user_id', $user->id)
            ->whereIn('booking_status', ['confirmed', 'completed'])
            ->whereIn('payment_status', ['partial', 'paid'])
            ->where(function ($q) use ($today) {
                $q->whereHas('trip', fn ($t) => $t->whereDate('departure_date', $today))
                    ->orWhereDate('private_departure_date', $today)
                    ->orWhereDate('rental_date', $today);
            })
            ->get();

        foreach ($todayBookings as $b) {
            $title = $b->trip?->package?->name ?? $b->package?->name ?? $b->vehicle?->name ?? $b->selected_armada ?? __('customer.notifications.fallback_trip');
            $notifications->push([
                'id' => 'today-' . $b->id,
                'type' => 'today_trip',
                'level' => 'urgent',
                'icon' => 'flag',
                'title' => __('customer.notifications.departure_today_title'),
                'message' => __('customer.notifications.departure_today_msg', [
                    'title' => $title,
                ]),
                'booking_code' => $b->booking_code,
                'url' => localized_route('customer.bookings.detail', ['bookingCode' => $b->booking_code]),
                'date' => Carbon::today()->translatedFormat('d M Y'),
                'is_unread' => true,
            ]);
        }

        // 3. Notifikasi Booking Belum Bayar / Menunggu Pembayaran
        $pendingBookings = Booking::where('user_id', $user->id)
            ->where('payment_status', 'pending')
            ->where('booking_status', 'pending')
            ->latest('id')
            ->limit(2)
            ->get();

        foreach ($pendingBookings as $b) {
            $notifications->push([
                'id' => 'pending-' . $b->id,
                'type' => 'payment_pending',
                'level' => 'warning',
                'icon' => 'credit-card',
                'title' => __('customer.notifications.waiting_payment_title'),
                'message' => __('customer.notifications.waiting_payment_msg', [
                    'code' => $b->booking_code,
                ]),
                'booking_code' => $b->booking_code,
                'url' => localized_route('customer.bookings.detail', ['bookingCode' => $b->booking_code]),
                'date' => $b->created_at->diffForHumans(),
                'is_unread' => true,
            ]);
        }

        // 3b. Notifikasi DP Sudah Dibayar -> Menunggu Pelunasan
        $partialBookings = Booking::with(['package', 'vehicle'])
            ->where('user_id', $user->id)
            ->where('payment_status', 'partial')
            ->where('booking_status', 'confirmed')
            ->latest('id')
            ->limit(3)
            ->get();

        foreach ($partialBookings as $b) {
            $title = $b->package?->name ?? $b->vehicle?->name ?? $b->selected_armada ?? __('customer.notifications.fallback_booking');
            $notifications->push([
                'id' => 'partial-' . $b->id,
                'type' => 'payment_partial',
                'level' => 'info',
                'icon' => 'credit-card',
                'title' => __('customer.notifications.dp_verified_title'),
                'message' => __('customer.notifications.dp_verified_msg', [
                    'title' => $title,
                    'code' => $b->booking_code,
                ]),
                'booking_code' => $b->booking_code,
                'url' => localized_route('customer.bookings.detail', ['bookingCode' => $b->booking_code]),
                'date' => $b->updated_at?->diffForHumans() ?? $b->created_at->diffForHumans(),
                'is_unread' => false,
            ]);
        }

        // 4. Notifikasi Refund Status Update (7 hari terakhir)
        $recentRefunds = Refund::with('booking')
            ->whereHas('booking', fn ($q) => $q->where('user_id', $user->id))
            ->where('updated_at', '>=', Carbon::now()->subDays(7))
            ->latest('updated_at')
            ->limit(2)
            ->get();

        foreach ($recentRefunds as $r) {
            $statusLabel = match ($r->status) {
                'approved' => __('customer.notifications.refund_status_approved'),
                'rejected' => __('customer.notifications.refund_status_rejected'),
                'completed', 'refunded' => __('customer.notifications.refund_status_completed'),
                default => __('customer.notifications.refund_status_pending'),
            };

            $notifications->push([
                'id' => 'refund-' . $r->id,
                'type' => 'refund_update',
                'level' => $r->status === 'approved' || $r->status === 'completed' ? 'success' : 'info',
                'icon' => 'refresh',
                'title' => __('customer.notifications.refund_update_title'),
                'message' => __('customer.notifications.refund_update_msg', [
                    'code' => $r->booking?->booking_code ?? '-',
                    'status' => $statusLabel,
                ]),
                'booking_code' => $r->booking?->booking_code,
                'url' => localized_route('customer.bookings.detail', ['bookingCode' => $r->booking?->booking_code]),
                'date' => $r->updated_at->diffForHumans(),
                'is_unread' => false,
            ]);
        }

        return $notifications;
    }
}
