<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Refund;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Layanan pengiriman notifikasi WhatsApp melalui gateway HTTP (Fonnte, Wablas, atau Webhook kustom).
 */
class WhatsAppNotificationService
{
    /**
     * Kirim pesan WhatsApp ke nomor tujuan apabila notifikasi aktif.
     */
    public function send(?string $phone, string $message, ?User $user = null): bool
    {
        if ($user && ! $user->whatsapp_notifications_enabled) {
            return false;
        }

        $target = $this->normalizePhone($phone ?: $user?->whatsapp);
        if (! $target) {
            return false;
        }

        $config = config('services.whatsapp', []);
        $enabled = (bool) ($config['enabled'] ?? false);
        $provider = strtolower((string) ($config['provider'] ?? 'fonnte'));
        $token = trim((string) ($config['token'] ?? ''));
        $apiUrl = trim((string) ($config['api_url'] ?? ''));
        $timeout = max(3, (int) ($config['timeout'] ?? 10));

        if (! $enabled || $provider === 'log' || $token === '' || $apiUrl === '') {
            Log::info('[WhatsApp Preview/Log]', [
                'target' => $target,
                'provider' => $provider,
                'enabled' => $enabled,
                'message' => $message,
            ]);

            return false;
        }

        try {
            $request = Http::timeout($timeout)->acceptJson();

            $response = match ($provider) {
                'wablas' => $request
                    ->withHeaders(['Authorization' => $token])
                    ->post($apiUrl, [
                        'phone' => $target,
                        'message' => $message,
                    ]),
                'webhook', 'custom' => $request
                    ->withToken($token)
                    ->post($apiUrl, [
                        'phone' => $target,
                        'message' => $message,
                    ]),
                default => $request
                    ->withHeaders(['Authorization' => $token])
                    ->asForm()
                    ->post($apiUrl, [
                        'target' => $target,
                        'message' => $message,
                        'countryCode' => '62',
                    ]),
            };

            if ($response->successful()) {
                Log::info('[WhatsApp Sent]', [
                    'target' => $target,
                    'provider' => $provider,
                    'status' => $response->status(),
                ]);

                return true;
            }

            Log::warning('[WhatsApp Failed]', [
                'target' => $target,
                'provider' => $provider,
                'status' => $response->status(),
                'body' => Str::limit($response->body(), 400),
            ]);
        } catch (Throwable $e) {
            Log::error('[WhatsApp Exception]', [
                'target' => $target,
                'provider' => $provider,
                'error' => $e->getMessage(),
            ]);
        }

        return false;
    }

    /**
     * Notifikasi saat user mengaktifkan preferensi WhatsApp di profil.
     */
    public function sendPreferenceEnabled(User $user): bool
    {
        $message = "Halo {$user->name},\n\n"
            . "Notifikasi WhatsApp D'Java Tour & Travel telah *AKTIF* untuk nomor ini.\n"
            . "Anda akan menerima informasi pembayaran, persetujuan jadwal, status refund, dan pengingat keberangkatan H-1.\n\n"
            . "Terima kasih telah menggunakan layanan kami.";

        return $this->send($user->whatsapp, $message, $user);
    }

    /**
     * Notifikasi saat pembayaran DP atau Pelunasan terkonfirmasi.
     */
    public function sendPaymentConfirmed(Booking $booking, string $stage, int $amount): bool
    {
        $booking->loadMissing(['user', 'package', 'vehicle']);
        $title = $booking->package?->name ?? $booking->vehicle?->name ?? $booking->selected_armada ?? 'Perjalanan Anda';
        $stageLabel = strtolower($stage) === 'dp' ? 'Uang Muka (DP)' : 'Pelunasan';
        $formattedAmount = 'Rp ' . number_format($amount, 0, ',', '.');
        $date = $booking->travel_departure_date
            ? Carbon::parse($booking->travel_departure_date)->translatedFormat('d F Y')
            : '-';

        $message = "Halo {$booking->customer_name},\n\n"
            . "Pembayaran *{$stageLabel}* untuk pemesanan *#{$booking->booking_code}* telah kami terima.\n"
            . "- Layanan: {$title}\n"
            . "- Tanggal: {$date}\n"
            . "- Nominal: {$formattedAmount}\n\n"
            . "Cek detail & e-invoice Anda di menu Riwayat Transaksi.\n"
            . "Terima kasih — D'Java Tour & Travel";

        return $this->send($booking->customer_phone, $message, $booking->user);
    }

    /**
     * Notifikasi saat jadwal Private Trip disetujui (ACC) oleh admin.
     */
    public function sendPrivateScheduleApproved(Booking $booking): bool
    {
        $booking->loadMissing(['user', 'package']);
        $title = $booking->package?->name ?? 'Private Trip';
        $depDate = $booking->private_departure_date
            ? Carbon::parse($booking->private_departure_date)->translatedFormat('d F Y')
            : '-';

        $message = "Halo {$booking->customer_name},\n\n"
            . "Jadwal *Private Trip* Anda (*#{$booking->booking_code}*) telah *DISETUJUI (ACC)* oleh admin.\n"
            . "- Paket: {$title}\n"
            . "- Keberangkatan: {$depDate}\n\n"
            . "Silakan lanjutkan pembayaran DP melalui halaman Riwayat Transaksi.\n"
            . "Terima kasih — D'Java Tour & Travel";

        return $this->send($booking->customer_phone, $message, $booking->user);
    }

    /**
     * Notifikasi saat pengajuan refund disetujui atau ditolak oleh admin.
     */
    public function sendRefundReviewed(Booking $booking, Refund $refund): bool
    {
        $booking->loadMissing('user');
        $isApproved = $refund->status === 'approved';
        $statusText = $isApproved ? 'DISETUJUI' : 'DITOLAK';
        $amountText = 'Rp ' . number_format((int) $refund->amount, 0, ',', '.');
        $notes = $refund->admin_notes ? "\nCatatan: {$refund->admin_notes}" : '';

        $message = "Halo {$booking->customer_name},\n\n"
            . "Pengajuan refund *#{$refund->refund_code}* untuk booking *#{$booking->booking_code}* telah *{$statusText}*.\n"
            . ($isApproved ? "- Nominal Refund: {$amountText}" : '')
            . "{$notes}\n\n"
            . "Terima kasih — D'Java Tour & Travel";

        return $this->send($booking->customer_phone, $message, $booking->user);
    }

    /**
     * Notifikasi pengingat keberangkatan H-1.
     */
    public function sendDepartureReminderH1(Booking $booking): bool
    {
        $booking->loadMissing(['user', 'trip.package', 'package', 'vehicle']);
        $title = $booking->trip?->package?->name
            ?? $booking->package?->name
            ?? $booking->vehicle?->name
            ?? $booking->selected_armada
            ?? 'Perjalanan Anda';

        $date = $booking->travel_departure_date
            ? Carbon::parse($booking->travel_departure_date)->translatedFormat('d F Y')
            : Carbon::tomorrow()->translatedFormat('d F Y');

        $time = '-';
        if ($booking->trip?->departure_time) {
            try {
                $time = Carbon::parse($booking->trip->departure_time)->format('H:i') . ' WIB';
            } catch (Throwable $e) {
                $time = (string) $booking->trip->departure_time;
            }
        } elseif (! $booking->package_id && $booking->pickup_details) {
            $time = $booking->pickup_details . ' WIB';
        }

        $meeting = $booking->pickup_location ?: ($booking->trip?->meeting_point ?: 'Titik kumpul yang telah dikonfirmasi');
        $plate = $booking->revealed_plate ?: 'Akan diinformasikan';

        $message = "Halo {$booking->customer_name},\n\n"
            . "*Pengingat Keberangkatan Besok (H-1)*\n"
            . "- Kode Booking: *#{$booking->booking_code}*\n"
            . "- Layanan: {$title}\n"
            . "- Tanggal: {$date}\n"
            . "- Jam Kumpul: {$time}\n"
            . "- Titik Jemput: {$meeting}\n"
            . "- Plat Armada: {$plate}\n\n"
            . "Mohon bersiap 15 menit lebih awal. Sampai jumpa besok — D'Java Tour & Travel";

        return $this->send($booking->customer_phone, $message, $booking->user);
    }

    private function normalizePhone(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if ($digits === '') {
            return null;
        }

        if (Str::startsWith($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (! Str::startsWith($digits, '62')) {
            $digits = '62' . $digits;
        }

        return strlen($digits) >= 10 ? $digits : null;
    }
}
