<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Trip;
use App\Models\Vehicle;
use App\Services\FleetAvailability;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AdminFleetScheduleController extends Controller
{
    public function __construct(private readonly FleetAvailability $fleet)
    {
    }

    public function index(Request $request): View
    {
        $vehicleId = $request->integer('vehicle_id') ?: null;
        $sourceType = $request->query('type', 'all');
        $dateFilter = $request->query('date');
        $today = Carbon::today();

        $vehicles = Vehicle::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        $schedules = collect();

        if (in_array($sourceType, ['all', 'trip'], true)) {
            $trips = Trip::query()
                ->with(['package', 'vehicle', 'vehicleUnit.vehicle'])
                ->whereNotNull('vehicle_unit_id')
                ->where('status', '!=', 'cancelled')
                ->when($vehicleId, function ($q) use ($vehicleId) {
                    $q->whereHas('vehicleUnit', fn ($uq) => $uq->where('vehicle_id', $vehicleId));
                })
                ->orderBy('departure_date')
                ->get();

            foreach ($trips as $trip) {
                $start = Carbon::parse($trip->departure_date)->startOfDay();
                $end = Carbon::parse($trip->return_date ?? $trip->departure_date)->startOfDay();

                if ($dateFilter) {
                    $target = Carbon::parse($dateFilter)->startOfDay();
                    if ($target->lt($start) || $target->gt($end)) {
                        continue;
                    }
                }

                $timeValue = '';
                if ($trip->departure_time) {
                    try {
                        $timeValue = Carbon::parse($trip->departure_time)->format('H:i');
                    } catch (\Throwable $e) {
                        $timeValue = (string) $trip->departure_time;
                    }
                }

                $schedules->push([
                    'id' => $trip->id,
                    'type' => 'trip',
                    'type_label' => 'Sharing Trip',
                    'plate_number' => $trip->vehicleUnit?->plate_number ?? '-',
                    'vehicle_name' => $trip->vehicleUnit?->vehicle?->name ?? $trip->vehicle?->name ?? '-',
                    'service_name' => $trip->package?->name ?? $trip->batch_name ?? ('Trip #' . $trip->id),
                    'reference_code' => $trip->batch_name ?: ('TRIP #' . $trip->id),
                    'driver_name' => $trip->driver_name ?: 'Belum ditentukan',
                    'raw_driver_name' => $trip->driver_name ?? '',
                    'customer_name' => $trip->booked_seats . ' / ' . $trip->quota . ' peserta terdaftar',
                    'customer_phone' => '-',
                    'pax' => (int) $trip->booked_seats,
                    'pickup_location' => $trip->meeting_point ?: 'Belum ditentukan',
                    'notes' => '',
                    'start_date' => $start,
                    'end_date' => $end,
                    'start_date_input' => $start->format('Y-m-d'),
                    'end_date_input' => $end->format('Y-m-d'),
                    'duration' => max(1, $start->diffInDays($end) + 1),
                    'time' => $timeValue,
                    'title' => $trip->package?->name ?? $trip->batch_name ?? ('Trip #' . $trip->id),
                    'subtitle' => $trip->batch_name ? ($trip->batch_name . ' · ' . $trip->booked_seats . ' pax') : ($trip->booked_seats . ' pax'),
                    'status_label' => $end->lt($today) ? 'Selesai' : ($start->lte($today) && $end->gte($today) ? 'Berlangsung' : 'Terjadwal'),
                    'status_class' => $end->lt($today) ? 'bg-slate-600 text-white' : ($start->lte($today) && $end->gte($today) ? 'bg-amber-600 text-white' : 'bg-teal-700 text-white'),
                    'url' => route('admin.fleet-schedules.show-trip', $trip),
                ]);
            }
        }

        // Filter sumber: trip = sharing trip, private = private trip, booking = sewa armada.
        if (in_array($sourceType, ['all', 'private', 'booking'], true)) {
            $bookings = Booking::query()
                ->with(['package', 'vehicle', 'vehicleUnit.vehicle'])
                ->whereNotNull('vehicle_unit_id')
                ->where(function ($q) {
                    $q->whereNotNull('rental_date')->orWhereNotNull('private_departure_date');
                })
                ->when($sourceType === 'booking', fn ($q) => $q->whereNotNull('rental_date'))
                ->when($sourceType === 'private', fn ($q) => $q->whereNull('rental_date'))
                ->whereIn('booking_status', ['pending', 'confirmed', 'completed'])
                ->when($vehicleId, function ($q) use ($vehicleId) {
                    $q->whereHas('vehicleUnit', fn ($uq) => $uq->where('vehicle_id', $vehicleId));
                })
                ->orderByRaw('COALESCE(rental_date, private_departure_date)')
                ->get();

            foreach ($bookings as $booking) {
                $isPrivate = ! $booking->rental_date && $booking->private_departure_date !== null;
                $start = Carbon::parse($booking->rental_date ?? $booking->private_departure_date)->startOfDay();
                $duration = max(1, (int) ($booking->duration ?? 1));
                $end = $isPrivate && $booking->private_return_date
                    ? Carbon::parse($booking->private_return_date)->startOfDay()
                    : $start->copy()->addDays($duration - 1);
                $duration = max(1, $start->diffInDays($end) + 1);

                if ($dateFilter) {
                    $target = Carbon::parse($dateFilter)->startOfDay();
                    if ($target->lt($start) || $target->gt($end)) {
                        continue;
                    }
                }

                $timeValue = '';
                if (! $isPrivate && $booking->pickup_details) {
                    try {
                        // Data lama memakai titik ("19.00"), yang terbaca 00:00 bila tidak diubah ke titik dua.
                        $pickupTime = preg_replace('/^\s*(\d{1,2})\.(\d{2})\s*$/', '$1:$2', $booking->pickup_details);
                        $timeValue = Carbon::parse($pickupTime)->format('H:i');
                    } catch (\Throwable $e) {
                        $timeValue = (string) $booking->pickup_details;
                    }
                }

                $vehicleName = $booking->vehicleUnit?->vehicle?->name ?? $booking->vehicle?->name ?? $booking->selected_armada ?? '-';

                $schedules->push([
                    'id' => $booking->id,
                    'type' => 'booking',
                    'type_label' => $isPrivate ? 'Private Trip' : 'Sewa Armada',
                    'plate_number' => $booking->vehicleUnit?->plate_number ?? '-',
                    'vehicle_name' => $vehicleName,
                    'service_name' => $isPrivate ? ($booking->package?->name ?? 'Private Trip') : $vehicleName,
                    'reference_code' => '#' . $booking->booking_code,
                    'driver_name' => $booking->driver_name ?: ($isPrivate ? 'Belum ditentukan' : 'Termasuk Supir (Belum diisi)'),
                    'raw_driver_name' => $booking->driver_name ?? '',
                    'customer_name' => $booking->customer_name ?: '-',
                    'customer_phone' => $booking->customer_phone ?: '-',
                    'pax' => (int) ($booking->pax ?? 1),
                    'pickup_location' => $booking->pickup_location ?: 'Belum ditentukan',
                    'notes' => $booking->private_schedule_notes ?: ($booking->notes ?: ''),
                    'start_date' => $start,
                    'end_date' => $end,
                    'start_date_input' => $start->format('Y-m-d'),
                    'end_date_input' => $end->format('Y-m-d'),
                    'duration' => $duration,
                    'time' => $timeValue,
                    'title' => 'Booking #' . $booking->booking_code,
                    'subtitle' => $booking->customer_name . ' · ' . $duration . ' hari' . ($isPrivate ? ' · ' . $booking->pax . ' pax' : ''),
                    'status_label' => $end->lt($today) ? 'Selesai' : ($start->lte($today) && $end->gte($today) ? 'Berlangsung' : 'Terjadwal'),
                    'status_class' => $end->lt($today) ? 'bg-slate-600 text-white' : ($start->lte($today) && $end->gte($today) ? 'bg-amber-600 text-white' : 'bg-teal-700 text-white'),
                    'url' => route('admin.fleet-schedules.show-booking', $booking),
                ]);
            }
        }

        // Urutan: Berlangsung, lalu Terjadwal (terdekat dulu), lalu Selesai (terbaru dulu).
        $statusOrder = ['Berlangsung' => 0, 'Terjadwal' => 1, 'Selesai' => 2];
        $schedules = $schedules
            ->sortBy(fn ($item) => [
                $statusOrder[$item['status_label']],
                $item['status_label'] === 'Selesai' ? -$item['end_date']->timestamp : $item['start_date']->timestamp,
            ])
            ->values();

        $schedules = $this->paginateCollection($schedules, 10);

        return view('admin.jadwal_armada.index', compact(
            'schedules',
            'vehicles',
            'vehicleId',
            'sourceType',
            'dateFilter'
        ));
    }

    public function showTrip(Trip $trip): View
    {
        $trip->load([
            'package',
            'vehicle',
            'vehicleUnit.vehicle',
            'bookings' => fn ($q) => $q->where('booking_status', '!=', 'cancelled')->latest(),
        ]);

        return view('admin.jadwal_armada.show_trip', compact('trip'));
    }

    /**
     * Detail jadwal unit untuk private trip dan sewa armada (sharing trip memakai showTrip).
     */
    public function showBooking(Booking $booking): View
    {
        abort_unless($booking->rental_date || $booking->private_departure_date, 404);

        $booking->load(['package', 'vehicle', 'vehicleUnit.vehicle', 'transactions']);

        return view('admin.jadwal_armada.show_booking', compact('booking'));
    }

    public function update(Request $request, string $type, int $id): RedirectResponse
    {
        if ($type === 'trip') {
            $trip = Trip::with('vehicleUnit')->findOrFail($id);
            $currentStart = Carbon::parse($trip->departure_date)->startOfDay();
            $currentEnd = Carbon::parse($trip->return_date ?? $trip->departure_date)->startOfDay();

            $validated = $request->validate([
                'start_date' => $this->startDateRules($request, $currentStart),
                'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
                'time' => ['nullable', 'string', 'max:20'],
                'driver_name' => ['nullable', 'string', 'max:120'],
            ], [
                'start_date.after_or_equal' => 'Tanggal mulai tidak boleh sebelum hari ini.',
                'end_date.after_or_equal' => 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.',
            ]);

            $start = Carbon::parse($validated['start_date'])->startOfDay();
            $end = Carbon::parse($validated['end_date'] ?? $validated['start_date'])->startOfDay();

            $rangeChanged = ! $start->equalTo($currentStart) || ! $end->equalTo($currentEnd);

            if ($rangeChanged && $trip->vehicleUnit && ! $this->fleet->isUnitAvailable($trip->vehicleUnit, $start, $end, $trip)) {
                return back()->withErrors([
                    'start_date' => "Plat {$trip->vehicleUnit->plate_number} sudah terpakai pada rentang tanggal tersebut.",
                ]);
            }

            $trip->update([
                'departure_date' => $start->toDateString(),
                'return_date' => $end->toDateString(),
                'departure_time' => $validated['time'] ?: null,
                'driver_name' => filled($validated['driver_name'] ?? null) ? trim($validated['driver_name']) : null,
            ]);

            return back()->with('success', 'Tanggal, jam, dan driver jadwal trip armada berhasil diperbarui.');
        }

        $booking = Booking::with('vehicleUnit')->findOrFail($id);
        $isPrivate = ! $booking->rental_date && $booking->private_departure_date !== null;
        $currentStart = Carbon::parse($booking->rental_date ?? $booking->private_departure_date)->startOfDay();
        $currentEnd = $this->bookingEnd($booking);

        $validated = $request->validate([
            'start_date' => $this->startDateRules($request, $currentStart),
            'duration' => ['required', 'integer', 'min:1', 'max:30'],
            'time' => [$isPrivate ? 'nullable' : 'required', 'string', 'max:20'],
            'driver_name' => ['nullable', 'string', 'max:120'],
        ], [
            'start_date.after_or_equal' => 'Tanggal mulai tidak boleh sebelum hari ini.',
            'time.required' => 'Jam penjemputan wajib diisi.',
        ]);

        $start = Carbon::parse($validated['start_date'])->startOfDay();
        $duration = (int) $validated['duration'];
        $end = $start->copy()->addDays($duration - 1);

        $rangeChanged = ! $start->equalTo($currentStart) || ! $end->equalTo($currentEnd);

        if ($rangeChanged && $booking->vehicleUnit && ! $this->fleet->isUnitAvailable($booking->vehicleUnit, $start, $end, null, $booking)) {
            return back()->withErrors([
                'start_date' => "Plat {$booking->vehicleUnit->plate_number} sudah terpakai pada rentang tanggal tersebut.",
            ]);
        }

        $driverName = filled($validated['driver_name'] ?? null) ? trim($validated['driver_name']) : null;

        if ($isPrivate) {
            $booking->update([
                'private_departure_date' => $start->toDateString(),
                'private_return_date' => $end->toDateString(),
                'duration' => $duration,
                'driver_name' => $driverName,
            ]);

            return back()->with('success', 'Jadwal dan driver private trip berhasil diperbarui.');
        }

        $booking->update([
            'rental_date' => $start->toDateString(),
            'duration' => $duration,
            'pickup_details' => $validated['time'],
            'driver_name' => $driverName,
        ]);

        return back()->with('success', 'Jadwal dan driver sewa armada berhasil diperbarui.');
    }

    /**
     * Tanggal mulai baru tidak boleh lampau, tetapi tanggal lama yang tidak diubah tetap
     * diterima supaya supir bisa diisi pada jadwal yang sudah berjalan atau selesai.
     *
     * @return array<int, string>
     */
    private function startDateRules(Request $request, Carbon $currentStart): array
    {
        $rules = ['required', 'date'];

        if ($request->input('start_date') !== $currentStart->toDateString()) {
            $rules[] = 'after_or_equal:today';
        }

        return $rules;
    }

    private function bookingEnd(Booking $booking): Carbon
    {
        if (! $booking->rental_date && $booking->private_return_date) {
            return Carbon::parse($booking->private_return_date)->startOfDay();
        }

        return Carbon::parse($booking->rental_date ?? $booking->private_departure_date)
            ->startOfDay()
            ->addDays(max(1, (int) ($booking->duration ?? 1)) - 1);
    }

    /**
     * Hanya jadwal yang sudah selesai yang boleh dihapus, supaya unit yang masih
     * terjadwal atau sedang dipakai tidak terlepas dari perjalanannya.
     */
    public function destroy(string $type, int $id): RedirectResponse
    {
        $notFinished = ['schedule' => 'Jadwal armada hanya bisa dihapus jika statusnya sudah Selesai.'];

        if ($type === 'trip') {
            $trip = Trip::findOrFail($id);

            if (! Carbon::parse($trip->return_date ?? $trip->departure_date)->startOfDay()->lt(Carbon::today())) {
                return back()->withErrors($notFinished);
            }

            $trip->update(['vehicle_unit_id' => null]);

            return back()->with('success', 'Jadwal unit armada pada trip berhasil dihapus dan unit kembali tersedia.');
        }

        $booking = Booking::findOrFail($id);

        if (! $this->bookingEnd($booking)->lt(Carbon::today())) {
            return back()->withErrors($notFinished);
        }

        $booking->update(['vehicle_unit_id' => null]);

        return back()->with('success', 'Jadwal unit armada pada booking berhasil dihapus dan unit kembali tersedia.');
    }
}
