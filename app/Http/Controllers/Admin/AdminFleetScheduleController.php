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
                    'type_label' => 'Paket Wisata',
                    'plate_number' => $trip->vehicleUnit?->plate_number ?? '-',
                    'vehicle_name' => $trip->vehicleUnit?->vehicle?->name ?? $trip->vehicle?->name ?? '-',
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
                    'url' => route('admin.trips.index'),
                ]);
            }
        }

        if (in_array($sourceType, ['all', 'booking'], true)) {
            $bookings = Booking::query()
                ->with(['vehicle', 'vehicleUnit.vehicle'])
                ->whereNotNull('vehicle_unit_id')
                ->where(function ($q) {
                    $q->whereNotNull('rental_date')->orWhereNotNull('private_departure_date');
                })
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
                        $timeValue = Carbon::parse($booking->pickup_details)->format('H:i');
                    } catch (\Throwable $e) {
                        $timeValue = (string) $booking->pickup_details;
                    }
                }

                $schedules->push([
                    'id' => $booking->id,
                    'type' => 'booking',
                    'type_label' => $isPrivate ? 'Private Trip' : 'Sewa Armada',
                    'plate_number' => $booking->vehicleUnit?->plate_number ?? '-',
                    'vehicle_name' => $booking->vehicleUnit?->vehicle?->name ?? $booking->vehicle?->name ?? $booking->selected_armada ?? '-',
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
                    'url' => route('admin.bookings.show', $booking),
                ]);
            }
        }

        $schedules = $schedules
            ->sortBy(fn ($item) => $item['start_date']->timestamp)
            ->values();

        return view('admin.jadwal_armada.index', compact(
            'schedules',
            'vehicles',
            'vehicleId',
            'sourceType',
            'dateFilter'
        ));
    }

    public function update(Request $request, string $type, int $id): RedirectResponse
    {
        if ($type === 'trip') {
            $trip = Trip::with('vehicleUnit')->findOrFail($id);

            $validated = $request->validate([
                'start_date' => ['required', 'date'],
                'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
                'time' => ['nullable', 'string', 'max:20'],
            ]);

            $start = Carbon::parse($validated['start_date'])->startOfDay();
            $end = Carbon::parse($validated['end_date'] ?? $validated['start_date'])->startOfDay();

            if ($trip->vehicleUnit && ! $this->fleet->isUnitAvailable($trip->vehicleUnit, $start, $end, $trip)) {
                return back()->withErrors([
                    'start_date' => "Plat {$trip->vehicleUnit->plate_number} sudah terpakai pada rentang tanggal tersebut.",
                ]);
            }

            $trip->update([
                'departure_date' => $start->toDateString(),
                'return_date' => $end->toDateString(),
                'departure_time' => $validated['time'] ?: null,
            ]);

            return back()->with('success', 'Tanggal dan jam jadwal trip armada berhasil diperbarui.');
        }

        $booking = Booking::with('vehicleUnit')->findOrFail($id);
        $isPrivate = ! $booking->rental_date && $booking->private_departure_date !== null;

        $validated = $request->validate([
            'start_date' => ['required', 'date'],
            'duration' => ['required', 'integer', 'min:1', 'max:30'],
            'time' => [$isPrivate ? 'nullable' : 'required', 'string', 'max:20'],
        ], [
            'time.required' => 'Jam penjemputan wajib diisi.',
        ]);

        $start = Carbon::parse($validated['start_date'])->startOfDay();
        $duration = (int) $validated['duration'];
        $end = $start->copy()->addDays($duration - 1);

        if ($booking->vehicleUnit && ! $this->fleet->isUnitAvailable($booking->vehicleUnit, $start, $end, null, $booking)) {
            return back()->withErrors([
                'start_date' => "Plat {$booking->vehicleUnit->plate_number} sudah terpakai pada rentang tanggal tersebut.",
            ]);
        }

        if ($isPrivate) {
            $booking->update([
                'private_departure_date' => $start->toDateString(),
                'private_return_date' => $end->toDateString(),
                'duration' => $duration,
            ]);

            return back()->with('success', 'Tanggal jadwal private trip berhasil diperbarui.');
        }

        $booking->update([
            'rental_date' => $start->toDateString(),
            'duration' => $duration,
            'pickup_details' => $validated['time'],
        ]);

        return back()->with('success', 'Tanggal dan jam jadwal sewa armada berhasil diperbarui.');
    }

    public function destroy(string $type, int $id): RedirectResponse
    {
        if ($type === 'trip') {
            $trip = Trip::findOrFail($id);
            $trip->update(['vehicle_unit_id' => null]);

            return back()->with('success', 'Jadwal unit armada pada trip berhasil dihapus dan unit kembali tersedia.');
        }

        $booking = Booking::findOrFail($id);
        $booking->update(['vehicle_unit_id' => null]);

        return back()->with('success', 'Jadwal unit armada pada booking berhasil dihapus dan unit kembali tersedia.');
    }
}
