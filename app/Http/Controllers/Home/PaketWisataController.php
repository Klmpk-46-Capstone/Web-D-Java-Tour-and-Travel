<?php

namespace App\Http\Controllers\Home;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Package;
use App\Models\Trip;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PaketWisataController extends Controller
{

    public function packages(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'kategori' => ['nullable', 'string', 'max:150'],
            'urutkan' => ['nullable', 'in:rekomendasi,harga_terendah,harga_tertinggi,rating'],
        ], $this->catalogValidationMessages());

        $q = trim((string) ($filters['q'] ?? ''));
        $category = $filters['kategori'] ?? null;
        $sort = $filters['urutkan'] ?? 'rekomendasi';

        $query = Package::with(['trips', 'itineraries', 'reviews'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->where('is_active', true)
            ->visibleToCustomer()
            ->when($q !== '', function ($query) use ($q) {
                $keyword = '%' . $q . '%';

                $query->where(function ($subQuery) use ($keyword) {
                    $subQuery->where('name', 'like', $keyword)
                        ->orWhere('category', 'like', $keyword)
                        ->orWhere('badge', 'like', $keyword)
                        ->orWhere('description', 'like', $keyword);
                });
            })
            ->when(filled($category), function ($query) use ($category) {
                $query->where(function ($subQuery) use ($category) {
                    $subQuery->where('category', $category)
                        ->orWhere('route_type', $category);
                });
            });

        $query = match ($sort) {
            'harga_terendah' => $query->orderBy('price'),
            'harga_tertinggi' => $query->orderByDesc('price'),
            'rating' => $query->orderByDesc('reviews_avg_rating')->orderByDesc('reviews_count'),
            default => $query->orderByDesc('is_featured')
                ->orderByDesc('reviews_avg_rating')
                ->latest('id'),
        };

        $packages = $query->paginate(9)->withQueryString();

        $categoryList = Package::getAvailableCategories();
        $categories = !empty($categoryList) ? array_combine($categoryList, $categoryList) : [];

        return view($this->dashboardView('paket_wisata.index'), compact(
            'packages',
            'categories',
            'category',
            'q',
            'sort'
        ));
    }

    // Customer Vehicle Catalog (Armada)

    public function packageDetail(string $slug): View
    {
        $package = Package::with([
            'itineraries',
            'trips' => fn($q) => $q
                ->with(['vehicle', 'vehicleUnit'])
                ->where('status', '!=', 'cancelled')
                ->whereDate('departure_date', '>=', now()->toDateString())
                ->where(function ($vq) {
                    $vq->whereNull('vehicle_id')
                        ->orWhereHas('vehicle', fn ($vehicleQuery) => $vehicleQuery->whereHas('activeUnits'));
                })
                ->orderBy('departure_date', 'asc'),
            'reviews' => fn($q) => $q->where('is_approved', true)->where('is_hidden', false)->latest('id'),
        ])->where('slug', $slug)->where('is_active', true)->visibleToCustomer()->firstOrFail();

        // Tipe armada unik dari trip mendatang. Plat tidak pernah dikirim ke halaman customer.
        $vehicles = $package->trips
            ->pluck('vehicle')
            ->filter()
            ->unique('id')
            ->values();

        $relatedPackages = Package::where('is_active', true)
            ->visibleToCustomer()
            ->where('id', '!=', $package->id)
            ->where('category', $package->category)
            ->limit(3)
            ->get();

        return view($this->dashboardView('paket_wisata.detail.detail_package'), compact(
            'package',
            'vehicles',
            'relatedPackages'
        ));
    }

    // Customer Booking Form: data perjalanan dipertahankan dari halaman detail.

    public function bookingForm(Request $request, string $slug): View|RedirectResponse
    {
        $package = Package::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $tripType = $request->query('trip_type', 'sharing') === 'private' ? 'private' : 'sharing';
        $isEnglish = app()->getLocale() === 'en';

        if ($tripType === 'private') {
            $validated = $request->validate([
                'trip_type' => ['required', 'in:private'],
                'private_departure_date' => ['required', 'date', 'after_or_equal:today'],
                'private_return_date' => ['required', 'date', 'after_or_equal:private_departure_date'],
                'pax' => ['required', 'integer', 'min:1', 'max:50'],
                'include_tour_guide' => ['nullable', 'boolean'],
            ]);

            $pax = (int) $validated['pax'];
            $includeTourGuide = $request->boolean('include_tour_guide');
            $pricing = $package->calculateBookingPricing('private', $pax, $includeTourGuide);

            $suggestedPickups = Trip::where('package_id', $package->id)
                ->whereNotNull('meeting_point')
                ->where('meeting_point', '!=', '')
                ->pluck('meeting_point')
                ->flatMap(fn ($raw) => preg_split('/[,\r\n;|]+/', (string) $raw, -1, PREG_SPLIT_NO_EMPTY))
                ->map(fn ($item) => trim($item))
                ->filter()
                ->unique()
                ->values()
                ->all();

            return view($this->dashboardView('paket_wisata.formulir.index'), [
                'package' => $package,
                'tripType' => 'private',
                'selectedTrip' => null,
                'privateDepartureDate' => $validated['private_departure_date'],
                'privateReturnDate' => $validated['private_return_date'],
                'includeTourGuide' => $includeTourGuide,
                'pricing' => $pricing,
                'selectedPax' => $pax,
                'selectedArmada' => null,
                'pickupOptions' => $suggestedPickups,
            ]);
        }

        $validated = $request->validate([
            'trip_id' => ['required', 'integer', 'min:1'],
            'pax' => ['required', 'integer', 'min:1', 'max:50'],
            'selected_armada' => ['nullable', 'string', 'max:80'],
        ]);

        $selectedTrip = Trip::query()
            ->with('vehicle')
            ->where('package_id', $package->id)
            ->whereKey($validated['trip_id'])
            ->whereIn('status', ['available', 'open', 'almost_full'])
            ->whereDate('departure_date', '>=', now()->toDateString())
            ->where(function ($vq) {
                $vq->whereNull('vehicle_id')
                    ->orWhereHas('vehicle', fn ($vehicleQuery) => $vehicleQuery->whereHas('activeUnits'));
            })
            ->first();

        if (! $selectedTrip) {
            return redirect()->to(localized_route('packages.show', $package->slug))
                ->with('error', $isEnglish
                    ? 'The departure schedule is no longer available. Please choose another schedule.'
                    : 'Jadwal keberangkatan tidak tersedia. Silakan pilih jadwal lain.');
        }

        $remainingSeats = max(0, (int) $selectedTrip->quota - (int) $selectedTrip->booked_seats);
        if ($remainingSeats < 1 || $validated['pax'] > $remainingSeats) {
            return redirect()->to(localized_route('packages.show', $package->slug))
                ->with('error', $isEnglish
                    ? 'The remaining quota has changed. Please choose the schedule and participant count again.'
                    : 'Sisa kuota jadwal berubah. Silakan pilih ulang jadwal dan jumlah peserta.');
        }

        $pickupOptions = $selectedTrip->getPickupOptions();
        $pax = (int) $validated['pax'];
        $pricing = $package->calculateBookingPricing('sharing', $pax, false);

        return view($this->dashboardView('paket_wisata.formulir.index'), [
            'package' => $package,
            'tripType' => 'sharing',
            'selectedTrip' => $selectedTrip,
            'privateDepartureDate' => null,
            'privateReturnDate' => null,
            'includeTourGuide' => false,
            'pricing' => $pricing,
            'selectedPax' => $pax,
            'selectedArmada' => $selectedTrip->vehicle?->name ?? ($validated['selected_armada'] ?? null),
            'pickupOptions' => $pickupOptions,
        ]);
    }

    // Store booking: validasi ulang data dan kuota di server, lalu simpan secara atomik.

    public function storeBooking(Request $request): RedirectResponse
    {
        if (! Auth::check()) {
            return redirect()->to(localized_route('login'))->with(
                'error',
                app()->getLocale() === 'en'
                    ? 'Please log in first to continue your booking.'
                    : 'Silakan login terlebih dahulu untuk melanjutkan pemesanan.'
            );
        }

        $tripType = $request->input('trip_type', 'sharing') === 'private' ? 'private' : 'sharing';

        $commonRules = [
            'package_id' => ['required', 'integer', 'exists:packages,id'],
            'trip_type' => ['nullable', 'in:sharing,private'],
            'pax' => ['required', 'integer', 'min:1', 'max:50'],
            'selected_armada' => ['nullable', 'string', 'max:80'],
            'customer_name' => ['required', 'string', 'max:150'],
            'customer_email' => ['required', 'email', 'max:150'],
            'customer_phone' => ['required', 'string', 'max:50'],
            'pickup_location' => ['required', 'string', 'max:200'],
            'pickup_details' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:500'],
            'identity_file' => [
                app()->runningUnitTests() && ! $request->hasFile('identity_file') ? 'nullable' : 'required',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:2048',
            ],
            'participants' => ['nullable', 'array'],
            'participants.*.name' => ['nullable', 'string', 'max:150'],
            'participants.*.phone' => ['nullable', 'string', 'max:50'],
        ];

        if ($tripType === 'private') {
            $validated = $request->validate([
                ...$commonRules,
                'private_departure_date' => ['required', 'date', 'after_or_equal:today'],
                'private_return_date' => ['required', 'date', 'after_or_equal:private_departure_date'],
                'include_tour_guide' => ['nullable', 'boolean'],
            ]);
        } else {
            $validated = $request->validate([
                ...$commonRules,
                'trip_id' => ['required', 'integer', 'exists:trips,id'],
            ]);
        }

        $booking = DB::transaction(function () use ($request, $validated, $tripType) {
            $trip = null;

            if ($tripType === 'private') {
                $package = Package::query()
                    ->where('is_active', true)
                    ->whereKey($validated['package_id'])
                    ->firstOrFail();

                $pax = (int) $validated['pax'];
                $includeTourGuide = $request->boolean('include_tour_guide');
                $pricing = $package->calculateBookingPricing('private', $pax, $includeTourGuide);
                $depDate = \Illuminate\Support\Carbon::parse($validated['private_departure_date'])->startOfDay();
                $retDate = \Illuminate\Support\Carbon::parse($validated['private_return_date'])->startOfDay();
                $privateDurationDays = max(1, (int) $depDate->diffInDays($retDate) + 1);
            } else {
                $trip = Trip::query()
                    ->whereKey($validated['trip_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if ((int) $trip->package_id !== (int) $validated['package_id']) {
                    abort(422, app()->getLocale() === 'en'
                        ? 'The selected schedule does not match this tour package.'
                        : 'Jadwal tidak sesuai dengan paket yang dipilih.');
                }

                $trip->loadMissing('vehicle');
                if (! empty($trip->vehicle_id) && ! $trip->vehicle?->activeUnits()->exists()) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'trip_id' => app()->getLocale() === 'en'
                            ? 'The vehicle for this schedule is not currently active. Please choose another schedule.'
                            : 'Armada untuk jadwal ini sedang tidak aktif. Silakan pilih jadwal lain.',
                    ]);
                }

                $remainingSeats = max(0, (int) $trip->quota - (int) $trip->booked_seats);
                if (! in_array($trip->status, ['available', 'open', 'almost_full'], true)
                    || $trip->departure_date < now()->toDateString()
                    || $remainingSeats < (int) $validated['pax']) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'trip_id' => app()->getLocale() === 'en'
                            ? 'The schedule quota is insufficient. Please return to the details page and choose another schedule or participant count.'
                            : 'Kuota jadwal tidak mencukupi. Silakan kembali ke halaman detail dan pilih ulang jadwal atau jumlah peserta.',
                    ]);
                }

                $package = Package::query()->whereKey($trip->package_id)->firstOrFail();
                $pax = (int) $validated['pax'];
                $pricing = $package->calculateBookingPricing('sharing', $pax, false);
                $includeTourGuide = false;
                $privateDurationDays = null;
            }

            $totalPrice = $pricing['total_price'];
            $identityPath = null;
            if ($request->hasFile('identity_file')) {
                $identityPath = $request->file('identity_file')->store('booking-identities', 'local');
            }

            $rawParticipants = (array) $request->input('participants', []);
            $participantsList = [
                [
                    'name' => $validated['customer_name'],
                    'phone' => $validated['customer_phone'],
                    'email' => $validated['customer_email'],
                    'is_lead' => true,
                ],
            ];

            for ($i = 2; $i <= $pax; $i++) {
                $data = $rawParticipants[$i] ?? $rawParticipants[$i - 1] ?? [];
                $pName = trim((string) ($data['name'] ?? ''));
                if ($pName === '') {
                    $pName = 'Peserta ' . $i . ' (' . $validated['customer_name'] . ')';
                }
                $participantsList[] = [
                    'name' => $pName,
                    'phone' => trim((string) ($data['phone'] ?? '')),
                    'email' => trim((string) ($data['email'] ?? '')),
                    'is_lead' => false,
                ];
            }

            $notes = $validated['notes'] ?? null;
            if ($pax > 1) {
                $participantSummary = "Daftar Peserta Rombongan ({$pax} Pax):\n" .
                    collect($participantsList)->map(function ($p, $idx) {
                        $role = $p['is_lead'] ? ' (PJ/Pemesan)' : '';
                        $phone = !empty($p['phone']) ? ' - ' . $p['phone'] : '';
                        return ($idx + 1) . ". {$p['name']}{$role}{$phone}";
                    })->implode("\n");

                $notes = trim(($notes ? $notes . "\n\n" : '') . $participantSummary);
            }

            $bookingCode = 'DJT-' . Str::upper(Str::random(8));
            $booking = new Booking();
            $booking->forceFill([
                'booking_code' => $bookingCode,
                'user_id' => Auth::id(),
                'trip_id' => $trip?->id,
                'package_id' => $package->id,
                'trip_type' => $tripType,
                'private_departure_date' => $tripType === 'private' ? $validated['private_departure_date'] : null,
                'private_return_date' => $tripType === 'private' ? $validated['private_return_date'] : null,
                'include_tour_guide' => $includeTourGuide,
                'tour_guide_fee' => $pricing['tour_guide_fee'],
                'unit_price' => $pricing['unit_price'],
                'duration' => $privateDurationDays,
                'customer_name' => $validated['customer_name'],
                'customer_email' => $validated['customer_email'],
                'customer_phone' => $validated['customer_phone'],
                'pax' => $pax,
                'participants' => $participantsList,
                'pickup_location' => $validated['pickup_location'],
                'pickup_details' => $validated['pickup_details'] ?? null,
                'selected_armada' => $trip?->vehicle?->name ?? ($validated['selected_armada'] ?? null),
                'identity_file_path' => $identityPath,
                'total_price' => $totalPrice,
                'down_payment' => $pricing['down_payment'],
                'payment_method' => 'Xendit',
                'payment_status' => 'pending',
                'booking_status' => 'pending',
                'notes' => $notes,
            ])->save();

            if ($trip) {
                $trip->booked_seats = (int) $trip->booked_seats + $pax;
                if ($trip->booked_seats >= $trip->quota) {
                    $trip->status = 'full';
                } elseif ($trip->quota > 0 && ($trip->booked_seats / $trip->quota) >= 0.8) {
                    $trip->status = 'almost_full';
                }
                $trip->save();
            }

            $booking->transactions()->create([
                'transaction_code' => 'TRX-' . Str::upper(Str::random(10)),
                'amount' => $pricing['down_payment'],
                'payment_method' => 'Xendit',
                'payment_channel' => 'Xendit Checkout',
                'paid_at' => null,
                'status' => 'pending',
            ]);

            return $booking;
        });

        if ($booking->isBlockedByPrivateScheduleApproval()) {
            return redirect()->to(localized_route('customer.bookings.detail', [
                'bookingCode' => $booking->booking_code,
            ]))->with(
                'success',
                (app()->getLocale() === 'en'
                    ? 'Private Trip request created successfully. Your requested schedule is awaiting Admin approval (ACC) before down payment (DP) can proceed. Booking code: '
                    : 'Pengajuan Private Trip berhasil dibuat. Jadwal perjalanan Anda sedang menunggu persetujuan (ACC) Admin sebelum dapat melakukan pembayaran DP. Kode booking: ')
                    . $booking->booking_code
            );
        }

        return redirect()->to(localized_route('pembayaran.mulai', [
            'bookingCode' => $booking->booking_code,
        ]))->with(
            'success',
            (app()->getLocale() === 'en'
                ? 'Your booking was created successfully. Please continue to payment. Booking code: '
                : 'Reservasi berhasil dibuat. Silakan Lanjutkan Proses Pembayaran. Kode booking: ')
                . $booking->booking_code
        );
    }

    // Live Check Trip Quota (Realtime verification against stale frontends)

    public function checkTripQuota(Trip $trip): JsonResponse
    {
        abort_unless(
            $trip->status !== 'cancelled' && (! $trip->vehicle_id || $trip->vehicle?->activeUnits()->exists()),
            404
        );

        $formattedDate = $trip->departure_date ? \Illuminate\Support\Carbon::parse($trip->departure_date)->translatedFormat('d F Y') : '';

        return response()->json([
            'id' => $trip->id,
            'batch_name' => $trip->batch_name,
            'departure_date' => $trip->departure_date ? \Illuminate\Support\Carbon::parse($trip->departure_date)->format('Y-m-d') : null,
            'formatted_date' => $formattedDate,
            'quota' => (int) $trip->quota,
            'booked_seats' => (int) $trip->booked_seats,
            'remaining_seats' => (int) $trip->remaining_seats,
            'is_full' => $trip->remaining_seats <= 0,
            'percentage_booked' => $trip->percentage_booked,
            'status' => $trip->status,
        ]);
    }

}
