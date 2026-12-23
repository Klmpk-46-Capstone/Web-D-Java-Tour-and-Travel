<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Trip;
use App\Support\TableExport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Manifes Penumpang & Verifikasi Check-in (super_admin & admin_ops).
 */
class AdminManifestController extends Controller
{
    /** Status booking yang tampil di manifes. */
    private const MANIFEST_STATUSES = ['pending', 'confirmed', 'completed', 'refund_requested'];

    public const CATEGORIES = [
        'sharing' => 'Sharing Trip',
        'private' => 'Private Trip',
        'armada' => 'Sewa Armada',
    ];

    public function index(Request $request): View
    {
        $category = (string) $request->query('category', 'sharing');
        if (! array_key_exists($category, self::CATEGORIES)) {
            $category = 'sharing';
        }

        $filter = (string) $request->query('filter', 'all');
        $search = trim((string) $request->query('q', ''));
        $period = (string) $request->query('period', 'all');
        if (! in_array($period, ['upcoming', 'past', 'all'], true)) {
            $period = 'all';
        }

        $trips = Trip::with(['package', 'vehicle', 'vehicleUnit'])
            ->where('status', '!=', 'cancelled')
            ->orderBy('departure_date')
            ->get();

        $categoryCounts = $this->categoryCounts($trips);

        $selectedTrip = null;
        $selectedBooking = null;
        $orders = null;
        $orderOptions = collect();
        $all = collect();

        if ($category === 'sharing') {
            $selectedTrip = $this->resolveTrip($request, $trips);
            if ($selectedTrip) {
                $all = $this->manifestQuery($selectedTrip)->get();
            }
        } else {
            $orders = $this->orderListQuery($category, $period, $search)
                ->paginate(8)
                ->withQueryString();

            $orderOptions = $this->categoryBookings($category)
                ->with(['package', 'vehicle'])
                ->orderBy($category === 'private' ? 'private_departure_date' : 'rental_date')
                ->orderBy('id')
                ->get();

            $selectedBooking = $this->resolveOrder($request, $category, $orders, $orderOptions);
            if ($selectedBooking) {
                $all = collect([$selectedBooking]);
            }
        }

        $passengers = $this->expandPassengers($all)
            ->when($category === 'sharing' && $search !== '', function ($c) use ($search) {
                $needle = Str::lower($search);

                return $c->filter(fn ($p) => Str::contains(Str::lower(
                    $p->name . ' ' . $p->booking_code . ' ' . $p->phone . ' ' . $p->email . ' ' . ($p->booking?->customer_name ?? '')
                ), $needle));
            })
            ->when($filter === 'checked_in', fn ($c) => $c->filter(fn ($p) => $p->is_checked_in))
            ->when($filter === 'not_checked_in', fn ($c) => $c->filter(fn ($p) => ! $p->is_checked_in))
            ->when($filter === 'dp', fn ($c) => $c->where('payment_status', 'partial'))
            ->when($filter === 'unpaid', fn ($c) => $c->filter(
                fn ($p) => ! in_array($p->payment_status, ['paid', 'partial'], true)
            ))
            ->values();

        $summary = [
            'total_bookings' => $all->count(),
            'total_pax' => (int) $all->sum('pax'),
            'checked_in_bookings' => $all->filter(fn (Booking $b) => $b->is_checked_in)->count(),
            'checked_in_pax' => (int) $all->filter(fn (Booking $b) => $b->is_checked_in)->sum('pax'),
            'waiting_pax' => (int) $all->filter(fn (Booking $b) => ! $b->is_checked_in)->sum('pax'),
            'waiting_bookings' => $all->filter(fn (Booking $b) => ! $b->is_checked_in)->count(),
            'dp_count' => $all->where('payment_status', 'partial')->count(),
            'unpaid_count' => $all->filter(
                fn (Booking $b) => ! in_array($b->payment_status, ['paid', 'partial'], true)
            )->count(),
        ];

        $quota = (int) ($selectedTrip->quota ?? 0);
        $occupied = (int) ($selectedTrip->booked_seats ?? 0);
        $summary['quota'] = $quota;
        $summary['occupied'] = $occupied;
        $summary['occupancy'] = $quota > 0 ? (int) min(100, round(($occupied / $quota) * 100)) : 0;
        $summary['remaining'] = max(0, $quota - $occupied);

        $reminders = $all
            ->filter(fn (Booking $b) => $b->can_check_in && ! $b->is_checked_in && ! $b->isBlockedByPrivateScheduleApproval())
            ->map(fn (Booking $b) => [
                'name' => $b->customer_name,
                'code' => $b->booking_code,
                'url' => $this->whatsappUrl($b, $selectedTrip),
            ])
            ->values();

        return view('admin.manifest.index', compact(
            'trips', 'selectedTrip', 'selectedBooking', 'orders', 'orderOptions', 'category', 'categoryCounts',
            'period', 'passengers', 'summary', 'filter', 'search', 'reminders'
        ));
    }

    /**
     * @return array<string, int>
     */
    private function categoryCounts($trips): array
    {
        return [
            'sharing' => $trips->count(),
            'private' => $this->categoryBookings('private')->count(),
            'armada' => $this->categoryBookings('armada')->count(),
        ];
    }

    /**
     * Booking per kategori non-sharing (private trip / sewa armada) yang tampil di manifes.
     */
    private function categoryBookings(string $category)
    {
        $query = Booking::query()->whereIn('booking_status', self::MANIFEST_STATUSES);

        if ($category === 'private') {
            return $query->where('trip_type', 'private')->whereNotNull('package_id');
        }

        return $query->whereNull('package_id')->where(function ($q) {
            $q->whereNotNull('vehicle_id')->orWhereNotNull('rental_date');
        });
    }

    /**
     * Daftar order per kategori: cari, filter periode, urut terdekat, terpaginasi.
     */
    private function orderListQuery(string $category, string $period, string $search)
    {
        $dateColumn = $category === 'private' ? 'private_departure_date' : 'rental_date';
        $today = now()->toDateString();

        $query = $this->categoryBookings($category)
            ->with(['package', 'vehicle', 'vehicleUnit', 'transactions']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $like = '%' . $search . '%';
                $q->where('booking_code', 'like', $like)
                    ->orWhere('customer_name', 'like', $like)
                    ->orWhere('customer_phone', 'like', $like)
                    ->orWhere('customer_email', 'like', $like)
                    ->orWhere('selected_armada', 'like', $like)
                    ->orWhereHas('package', fn ($p) => $p->where('name', 'like', $like))
                    ->orWhereHas('vehicle', fn ($v) => $v->where('name', 'like', $like));
            });
        }

        if ($period === 'upcoming') {
            $query->where(fn ($q) => $q->whereDate($dateColumn, '>=', $today)->orWhereNull($dateColumn));
        } elseif ($period === 'past') {
            $query->whereDate($dateColumn, '<', $today);
        }

        return $period === 'past'
            ? $query->orderByDesc($dateColumn)->orderByDesc('id')
            : $query->orderBy($dateColumn)->orderBy('id');
    }

    private function resolveOrder(Request $request, string $category, $orders, $options): ?Booking
    {
        $id = $request->integer('booking_id');
        $pageHit = $id ? $orders->getCollection()->firstWhere('id', $id) : null;

        $booking = $pageHit
            ?? ($id ? $this->categoryBookings($category)->find($id) : null)
            ?? $this->defaultOrder($options)
            ?? $orders->getCollection()->first();

        return $booking?->loadMissing(['package', 'vehicle', 'vehicleUnit', 'transactions', 'user']);
    }

    /**
     * Order default: yang terdekat dari hari ini, atau yang terbaru bila semuanya sudah lewat.
     */
    private function defaultOrder($options): ?Booking
    {
        $today = now()->startOfDay();

        return $options->first(fn (Booking $b) => ! $b->travel_departure_date || $b->travel_departure_date->gte($today))
            ?? $options->last();
    }

    /**
     * Pecah booking menjadi baris penumpang individual.
     */
    private function expandPassengers($bookings)
    {
        $individualPassengers = collect();
        foreach ($bookings as $booking) {
            $participants = $booking->participants_list;
            $pax = max(1, (int) $booking->pax);
            for ($idx = 0; $idx < $pax; $idx++) {
                $pt = $participants[$idx] ?? [];
                $isLead = ($idx === 0);
                $pName = !empty($pt['name']) ? $pt['name'] : ($isLead ? $booking->customer_name : "{$booking->customer_name} (Peserta " . ($idx + 1) . ")");
                $pPhone = !empty($pt['phone']) ? $pt['phone'] : ($isLead ? $booking->customer_phone : null);
                $pEmail = !empty($pt['email']) ? $pt['email'] : ($isLead ? $booking->customer_email : null);
                $pIdFile = !empty($pt['identity_file_path']) ? $pt['identity_file_path'] : ($isLead ? $booking->identity_file_path : null);

                $individualPassengers->push((object) [
                    'booking_id' => $booking->id,
                    'booking' => $booking,
                    'passenger_index' => $idx,
                    'is_lead' => $isLead,
                    'name' => $pName,
                    'phone' => $pPhone,
                    'email' => $pEmail,
                    'identity_type' => $pt['identity_type'] ?? 'KTP',
                    'identity_number' => $pt['identity_number'] ?? null,
                    'identity_file_path' => $pIdFile,
                    'booking_code' => $booking->booking_code,
                    'pickup_location' => $booking->pickup_location,
                    'pickup_details' => $booking->pickup_details,
                    'payment_status' => $booking->payment_status,
                    'booking_status' => $booking->booking_status,
                    'is_checked_in' => $booking->trip_id
                        ? ! empty($pt['checked_in_at'])
                        : (bool) $booking->is_checked_in,
                    'checked_in_at' => $booking->trip_id
                        ? (! empty($pt['checked_in_at']) ? \Illuminate\Support\Carbon::parse($pt['checked_in_at']) : null)
                        : $booking->checked_in_at,
                    'notes' => $pt['notes'] ?? $booking->notes,
                ]);
            }
        }

        return $individualPassengers;
    }

    public function checkIn(Request $request, Booking $booking): RedirectResponse
    {
        $request->validate([
            'action' => ['nullable', 'in:in,out'],
            'passenger_index' => ['nullable', 'integer', 'min:0'],
        ]);

        $back = fn () => redirect()->route('admin.manifest.index', array_filter([
            'category' => $request->input('category'),
            'trip_id' => $booking->trip_id,
            'booking_id' => $booking->trip_id ? null : $booking->id,
            'period' => $request->input('period'),
            'filter' => $request->input('filter'),
            'q' => $request->input('q'),
        ]));

        $action = $request->input('action', $booking->is_checked_in ? 'out' : 'in');

        // Sharing trip: check-in per orang (tanpa grup / PJ), disimpan di data peserta.
        if ($booking->trip_id && $request->filled('passenger_index')) {
            if ($action === 'in' && (! $booking->can_check_in)) {
                return $back()->with('error', "Check-in ditolak: {$booking->customer_name} belum membayar DP/lunas atau booking belum terkonfirmasi.");
            }

            $pax = max(1, (int) $booking->pax);
            $idx = max(0, min($pax - 1, (int) $request->input('passenger_index')));
            $participants = $booking->participants_list;
            for ($i = 0; $i < $pax; $i++) {
                $participants[$i] = $participants[$i] ?? [
                    'name' => $i === 0 ? $booking->customer_name : "{$booking->customer_name} (Peserta " . ($i + 1) . ")",
                    'phone' => $i === 0 ? $booking->customer_phone : null,
                    'email' => $i === 0 ? $booking->customer_email : null,
                    'is_lead' => ($i === 0),
                ];
            }
            $name = $participants[$idx]['name'] ?? $booking->customer_name;
            if ($action === 'out') {
                unset($participants[$idx]['checked_in_at']);
            } else {
                $participants[$idx]['checked_in_at'] = now()->toDateTimeString();
            }
            ksort($participants);
            $all = collect(range(0, $pax - 1))->every(fn ($i) => ! empty($participants[$i]['checked_in_at']));
            $booking->forceFill([
                'participants' => array_values($participants),
                'checked_in_at' => $all ? now() : null,
                'checked_in_by' => $all ? $request->user()->id : null,
            ])->save();

            return $back()->with('success', $action === 'out' ? "Check-in {$name} dibatalkan." : "{$name} berhasil check-in.");
        }

        if ($action === 'out') {
            $booking->forceFill(['checked_in_at' => null, 'checked_in_by' => null])->save();

            return $back()->with('success', "Check-in {$booking->customer_name} dibatalkan.");
        }

        if ($booking->isBlockedByPrivateScheduleApproval()) {
            return $back()->with(
                'error',
                "Check-in ditolak: jadwal Private Trip {$booking->customer_name} belum disetujui (ACC)."
            );
        }

        if (! $booking->can_check_in) {
            return $back()->with(
                'error',
                "Check-in ditolak: {$booking->customer_name} belum membayar DP/lunas atau booking belum terkonfirmasi."
            );
        }

        $booking->forceFill([
            'checked_in_at' => now(),
            'checked_in_by' => $request->user()->id,
        ])->save();

        return $back()->with('success', "{$booking->customer_name} ({$booking->pax} pax) berhasil check-in.");
    }

    public function storePassenger(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'trip_id' => ['required', 'exists:trips,id'],
            'customer_name' => ['required', 'string', 'max:150'],
            'customer_phone' => ['required', 'string', 'max:50'],
            'customer_email' => ['nullable', 'email', 'max:150'],
            'identity_type' => ['nullable', 'string', 'max:50'],
            'identity_number' => ['nullable', 'string', 'max:50'],
            'identity_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            'pax' => ['required', 'integer', 'min:1', 'max:50'],
            'pickup_location' => ['nullable', 'string', 'max:200'],
            'payment_status' => ['required', 'in:paid,partial'],
            'notes' => ['nullable', 'string', 'max:500'],
            'check_in_now' => ['nullable', 'boolean'],
        ]);

        $booking = DB::transaction(function () use ($validated, $request) {
            $trip = Trip::with('package')->lockForUpdate()->findOrFail($validated['trip_id']);

            if (in_array($trip->status, ['cancelled', 'completed'], true)) {
                throw ValidationException::withMessages([
                    'trip_id' => 'Trip ini sudah ' . strtolower($trip->status_label) . ' dan tidak dapat menerima penumpang baru.',
                ]);
            }

            $pax = (int) $validated['pax'];
            if ($pax > $trip->remaining_seats) {
                throw ValidationException::withMessages([
                    'pax' => "Kursi tidak cukup. Sisa kursi trip ini hanya {$trip->remaining_seats} pax.",
                ]);
            }

            $identityPath = null;
            if ($request->hasFile('identity_file')) {
                $identityPath = $request->file('identity_file')->store('booking-identities', 'local');
            }

            $participants = [];
            $participants[] = [
                'name' => $validated['customer_name'],
                'phone' => $validated['customer_phone'],
                'email' => $validated['customer_email'] ?? null,
                'identity_type' => $validated['identity_type'] ?? 'KTP',
                'identity_number' => $validated['identity_number'] ?? null,
                'identity_file_path' => $identityPath,
                'is_lead' => true,
            ];

            for ($i = 2; $i <= $pax; $i++) {
                $participants[] = [
                    'name' => $validated['customer_name'] . ' (Peserta ' . $i . ')',
                    'phone' => null,
                    'email' => null,
                    'identity_type' => 'KTP',
                    'identity_number' => null,
                    'identity_file_path' => null,
                    'is_lead' => false,
                ];
            }

            $total = (int) ($trip->package->price ?? 0) * $pax;
            $paidNow = $validated['payment_status'] === 'paid' ? $total : (int) round($total * 0.30);
            $checkInNow = $request->boolean('check_in_now');

            $booking = new Booking();
            $booking->forceFill([
                'booking_code' => 'DJT-' . Str::upper(Str::random(8)),
                'user_id' => null,
                'trip_id' => $trip->id,
                'package_id' => $trip->package_id,
                'customer_name' => $validated['customer_name'],
                'customer_email' => $validated['customer_email'] ?? '-',
                'customer_phone' => $validated['customer_phone'],
                'pax' => $pax,
                'participants' => $participants,
                'pickup_location' => $validated['pickup_location'] ?? null,
                'identity_file_path' => $identityPath,
                'total_price' => $total,
                'down_payment' => $paidNow,
                'payment_method' => 'Tunai (Loket Offline)',
                'payment_status' => $validated['payment_status'],
                'booking_status' => 'confirmed',
                'checked_in_at' => $checkInNow ? now() : null,
                'checked_in_by' => $checkInNow ? $request->user()->id : null,
                'notes' => $validated['notes'] ?? null,
            ])->save();

            $booking->transactions()->create([
                'transaction_code' => 'TRX-' . Str::upper(Str::random(10)),
                'amount' => $paidNow,
                'payment_method' => 'Tunai (Loket Offline)',
                'payment_channel' => 'Kasir ' . $request->user()->name,
                'paid_at' => now(),
                'status' => 'success',
                'payment_stage' => $validated['payment_status'] === 'paid' ? 'pelunasan' : 'dp',
            ]);

            $trip->booked_seats = (int) $trip->booked_seats + $pax;
            $trip->status = $trip->resolveStatus();
            $trip->save();

            return $booking;
        });

        return redirect()
            ->route('admin.manifest.index', ['trip_id' => $booking->trip_id])
            ->with('success', "Penumpang {$booking->customer_name} ({$booking->pax} pax) berhasil ditambahkan ke manifes.");
    }

    public function showPassenger(Booking $booking, int $index = 0): View
    {
        $booking->load(['trip.package', 'trip.vehicle', 'trip.vehicleUnit', 'package', 'vehicle', 'vehicleUnit', 'user', 'transactions']);
        $pax = max(1, (int) $booking->pax);
        $index = max(0, min($pax - 1, $index));

        $participants = $booking->participants_list;
        $participant = $participants[$index] ?? [
            'name' => $index === 0 ? $booking->customer_name : "{$booking->customer_name} (Peserta " . ($index + 1) . ")",
            'phone' => $index === 0 ? $booking->customer_phone : null,
            'email' => $index === 0 ? $booking->customer_email : null,
            'is_lead' => $index === 0,
        ];

        $passenger = (object) [
            'booking_id' => $booking->id,
            'passenger_index' => $index,
            'is_lead' => ($index === 0),
            'name' => $participant['name'] ?? ($index === 0 ? $booking->customer_name : "Peserta " . ($index + 1)),
            'phone' => $participant['phone'] ?? ($index === 0 ? $booking->customer_phone : null),
            'email' => $participant['email'] ?? ($index === 0 ? $booking->customer_email : null),
            'identity_type' => $participant['identity_type'] ?? 'KTP',
            'identity_number' => $participant['identity_number'] ?? null,
            'identity_file_path' => $participant['identity_file_path'] ?? ($index === 0 ? $booking->identity_file_path : null),
            'notes' => $participant['notes'] ?? $booking->notes,
            'booking' => $booking,
        ];

        return view('admin.manifest.show', compact('booking', 'passenger', 'index', 'pax'));
    }

    public function updatePassenger(Request $request, Booking $booking, int $index = 0): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:150'],
            'identity_type' => ['nullable', 'string', 'max:50'],
            'identity_number' => ['nullable', 'string', 'max:50'],
            'identity_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $pax = max(1, (int) $booking->pax);
        $index = max(0, min($pax - 1, $index));

        $participants = $booking->participants_list;

        for ($i = 0; $i < $pax; $i++) {
            if (!isset($participants[$i])) {
                $participants[$i] = [
                    'name' => $i === 0 ? $booking->customer_name : "{$booking->customer_name} (Peserta " . ($i + 1) . ")",
                    'phone' => $i === 0 ? $booking->customer_phone : null,
                    'email' => $i === 0 ? $booking->customer_email : null,
                    'is_lead' => ($i === 0),
                ];
            }
        }

        $existingPath = $participants[$index]['identity_file_path'] ?? ($index === 0 ? $booking->identity_file_path : null);
        if ($request->hasFile('identity_file')) {
            $newPath = $request->file('identity_file')->store('booking-identities', 'local');
            $existingPath = $newPath;
        }

        $participants[$index]['name'] = $validated['name'];
        $participants[$index]['phone'] = $validated['phone'] ?? null;
        $participants[$index]['email'] = $validated['email'] ?? null;
        $participants[$index]['identity_type'] = $validated['identity_type'] ?? 'KTP';
        $participants[$index]['identity_number'] = $validated['identity_number'] ?? null;
        $participants[$index]['identity_file_path'] = $existingPath;
        $participants[$index]['notes'] = $validated['notes'] ?? null;
        $participants[$index]['is_lead'] = ($index === 0);

        $booking->participants = $participants;

        if ($index === 0) {
            $booking->customer_name = $validated['name'];
            if (!empty($validated['phone'])) {
                $booking->customer_phone = $validated['phone'];
            }
            if (!empty($validated['email'])) {
                $booking->customer_email = $validated['email'];
            }
            if ($existingPath) {
                $booking->identity_file_path = $existingPath;
            }
        }

        $booking->save();

        return redirect()->route('admin.manifest.passengers.show', ['booking' => $booking->id, 'index' => $index])
            ->with('success', "Data dan berkas identitas penumpang '{$validated['name']}' berhasil disimpan.");
    }

    public function downloadIdentityFile(Booking $booking, int $index = 0)
    {
        $participants = $booking->participants_list;
        $path = $participants[$index]['identity_file_path'] ?? ($index === 0 ? $booking->identity_file_path : null);

        if (!$path || !Storage::disk('local')->exists($path)) {
            abort(404, 'Berkas identitas tidak ditemukan.');
        }

        return response()->file(Storage::disk('local')->path($path));
    }

    public function export(Request $request): \Symfony\Component\HttpFoundation\Response|RedirectResponse
    {
        $trip = null;
        $bookings = collect();

        if ($request->filled('booking_id')) {
            $single = Booking::with(['package', 'vehicle', 'transactions'])
                ->whereIn('booking_status', self::MANIFEST_STATUSES)
                ->find($request->query('booking_id'));
            if ($single) {
                $bookings = collect([$single]);
                $title = $single->trip_type_label . ' - ' . ($single->package?->name ?? $single->vehicle?->name ?? $single->selected_armada ?? '-');
                $date = $single->travel_departure_date;
                $dateLabel = $date ? $date->format('d/m/Y') : '-';
                $fileName = 'Manifes_' . Str::slug($single->booking_code) . '.csv';
            }
        } else {
            $trip = Trip::with('package')->find($request->query('trip_id'));
            if ($trip) {
                $bookings = $this->manifestQuery($trip)->get();
                $title = $trip->batch_name;
                $dateLabel = $trip->departure_date->format('d/m/Y') . ($trip->departure_time ? ' ' . $trip->departure_time : '');
                $fileName = 'Manifes_' . Str::slug($trip->batch_name) . '_' . $trip->departure_date->format('Ymd') . '.csv';
            }
        }

        if (! isset($fileName)) {
            return redirect()->route('admin.manifest.index')->with('error', 'Pilih trip atau order terlebih dahulu untuk mengekspor manifes.');
        }

        $format = $request->query('format') === 'xlsx' ? 'xlsx' : 'csv';
        $baseName = preg_replace('/\.csv$/', '', $fileName);

        $rows = [];
        foreach ($bookings as $i => $b) {
            $rows[] = [
                $i + 1,
                $b->booking_code,
                $b->customer_name,
                (int) $b->pax,
                $b->customer_phone,
                $b->customer_email === '-' ? '' : $b->customer_email,
                $b->pickup_location,
                $this->paymentLabel($b),
                (int) $b->total_price,
                $b->checked_in_at ? $b->checked_in_at->format('d/m/Y H:i') : 'Belum hadir',
                $b->notes,
            ];
        }

        return TableExport::download(
            $format,
            $baseName,
            ['Manifes Penumpang - ' . $title, 'Keberangkatan: ' . $dateLabel, 'Dicetak: ' . now()->format('d/m/Y H:i') . ' WIB'],
            ['No', 'Kode Booking', 'Nama Pemesan', 'Pax', 'WhatsApp / HP', 'Email', 'Penjemputan', 'Status Bayar', 'Total Tagihan', 'Check-in', 'Catatan'],
            $rows,
            [8],
            ['', '', 'TOTAL', (int) $bookings->sum('pax'), '', '', '', '', (int) $bookings->sum('total_price'), '', ''],
        );
    }

    /**
     * Cetak lembar jalan / manifest peserta perjalanan untuk sopir & tour leader.
     */
    public function printDriver(Request $request): View|RedirectResponse
    {
        $category = (string) $request->query('category', 'sharing');
        if (! array_key_exists($category, self::CATEGORIES)) {
            $category = 'sharing';
        }

        if ($category === 'sharing') {
            $trips = Trip::with(['package', 'vehicle', 'vehicleUnit'])
                ->where('status', '!=', 'cancelled')
                ->orderBy('departure_date')
                ->get();

            $trip = $this->resolveTrip($request, $trips);
            if (! $trip) {
                return redirect()->route('admin.manifest.index')
                    ->with('error', 'Pilih jadwal trip terlebih dahulu untuk mencetak lembar sopir.');
            }

            $all = $this->manifestQuery($trip)->get();
            $passengers = $this->expandPassengers($all)->values();

            $vehicleName = $trip->vehicle?->name ?? '-';
            $plateNumber = $trip->vehicleUnit?->plate_number;
            $depDate = $trip->departure_date->translatedFormat('d F Y');
            $retDate = $trip->return_date && $trip->return_date->ne($trip->departure_date)
                ? ' – ' . $trip->return_date->translatedFormat('d F Y')
                : '';

            $sheet = [
                'nama_perjalanan' => $trip->package?->name ?? $trip->batch_name,
                'paket_destinasi' => $trip->package?->name
                    ? $trip->package->name . ($trip->batch_name ? ' (' . $trip->batch_name . ')' : '')
                    : $trip->batch_name,
                'titik_kumpul' => $trip->meeting_point ?: '-',
                'armada_nopol' => $plateNumber ? "{$vehicleName} / {$plateNumber}" : $vehicleName,
                'tanggal_keberangkatan' => $depDate . $retDate,
                'kode_trip_booking' => 'TRIP-' . $trip->departure_date->format('Ymd') . '-' . str_pad($trip->id, 2, '0', STR_PAD_LEFT),
                'jam_kumpul' => $trip->departure_time ? substr((string) $trip->departure_time, 0, 5) . ' WIB' : '-',
                'driver_tour_leader' => $trip->driver_name ?: '-',
                'back_url' => route('admin.manifest.index', ['trip_id' => $trip->id]),
            ];
        } else {
            $bookingId = $request->integer('booking_id');
            $booking = $bookingId
                ? $this->categoryBookings($category)
                    ->with(['package', 'vehicle', 'vehicleUnit', 'user'])
                    ->find($bookingId)
                : null;

            if (! $booking) {
                return redirect()->route('admin.manifest.index', ['category' => $category])
                    ->with('error', 'Pilih order terlebih dahulu untuk mencetak lembar sopir.');
            }

            $passengers = $this->expandPassengers(collect([$booking]))->values();
            $unit = $booking->assigned_vehicle_unit;
            $vehicleName = $booking->vehicle?->name ?? $booking->selected_armada ?? '-';
            $plateNumber = $unit?->plate_number;
            $depDate = $booking->travel_departure_date?->translatedFormat('d F Y') ?? '-';
            $retDate = $booking->travel_return_date && $booking->travel_departure_date && $booking->travel_return_date->ne($booking->travel_departure_date)
                ? ' – ' . $booking->travel_return_date->translatedFormat('d F Y')
                : '';

            $sheet = [
                'nama_perjalanan' => $category === 'private'
                    ? ($booking->package?->name ?? 'Private Trip')
                    : ('Sewa Armada — ' . $vehicleName),
                'paket_destinasi' => $category === 'private'
                    ? (($booking->package?->name ?? '-') . ' (Private Trip)')
                    : ($vehicleName . ($booking->duration ? " ({$booking->duration} Hari)" : '')),
                'titik_kumpul' => $booking->pickup_location ?: '-',
                'armada_nopol' => $plateNumber ? "{$vehicleName} / {$plateNumber}" : $vehicleName,
                'tanggal_keberangkatan' => $depDate . $retDate,
                'kode_trip_booking' => $booking->booking_code,
                'jam_kumpul' => $booking->pickup_details ?: '-',
                'driver_tour_leader' => $booking->driver_name ?: '-',
                'back_url' => route('admin.manifest.index', ['category' => $category, 'booking_id' => $booking->id]),
            ];
        }

        return view('admin.manifest.print-driver', compact('sheet', 'passengers', 'category'));
    }

    // ------------------------------------------------------------------

    private function manifestQuery(Trip $trip)
    {
        return Booking::with(['transactions', 'user'])
            ->where('trip_id', $trip->id)
            ->whereIn('booking_status', self::MANIFEST_STATUSES)
            ->orderBy('id');
    }

    private function resolveTrip(Request $request, $trips): ?Trip
    {
        if ($request->filled('trip_id')) {
            $found = Trip::with(['package', 'vehicle', 'vehicleUnit'])->find($request->query('trip_id'));
            if ($found) {
                return $found;
            }
        }

        $today = now()->startOfDay();
        $pick = $trips->first(fn (Trip $t) => $t->departure_date->gte($today)) ?? $trips->last();

        return $pick ? Trip::with(['package', 'vehicle', 'vehicleUnit'])->find($pick->id) : null;
    }

    private function paymentLabel(Booking $b): string
    {
        return match ($b->payment_status) {
            'paid' => 'Lunas',
            'partial' => 'Bayar DP',
            'refunded' => 'Refund',
            default => 'Menunggu Pembayaran',
        };
    }

    private function whatsappUrl(Booking $b, ?Trip $trip): string
    {
        $phone = preg_replace('/\D+/', '', (string) $b->customer_phone);
        if (Str::startsWith($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        }

        if ($trip) {
            $time = $trip->departure_time ?: '-';
            $point = $trip->meeting_point ?: 'titik kumpul yang telah diinformasikan';
            $name = $trip->batch_name;
            $date = $trip->departure_date->translatedFormat('d F Y');
        } else {
            $time = '-';
            $point = $b->pickup_location ?: 'titik penjemputan yang telah diinformasikan';
            $name = $b->trip_type_label . ' ' . ($b->package?->name ?? $b->vehicle?->name ?? $b->selected_armada ?? '');
            $date = $b->travel_departure_date?->translatedFormat('d F Y') ?? '-';
        }

        $message = "Halo {$b->customer_name}, pengingat keberangkatan " . trim($name) . " pada {$date}"
            . " pukul {$time} di {$point}. Kode booking: {$b->booking_code}. Terima kasih - D'Java Tour & Travel.";

        return 'https://wa.me/' . $phone . '?text=' . rawurlencode($message);
    }
}
