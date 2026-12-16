<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Package;
use App\Models\Refund;
use App\Models\Review;
use App\Models\Transaction;
use App\Models\Trip;
use App\Models\User;
use App\Models\VehicleUnit;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardAnalyticsService
{
    public const PAID_TRANSACTION_STATUSES = [
        'success',
        'paid',
        'settled',
        'settlement',
        'completed',
        'capture',
    ];

    public const PERIOD_OPTIONS = [
        '7' => '7 Hari Terakhir',
        '30' => '30 Hari Terakhir',
        'this_month' => 'Bulan Ini',
        'all' => 'Semua Waktu',
    ];

    public function __construct(private readonly FleetAvailability $fleet)
    {
    }

    /**
     * Resolusi kode periode filter dashboard agar selalu valid.
     */
    public function resolvePeriod(?string $period): string
    {
        return array_key_exists((string) $period, self::PERIOD_OPTIONS) ? (string) $period : '30';
    }

    /**
     * Mengembalikan rentang tanggal [start, end] berdasarkan periode filter, atau null untuk semua waktu.
     *
     * @return array{start: Carbon, end: Carbon}|null
     */
    public function periodBounds(string $period): ?array
    {
        $now = Carbon::now();

        return match ($period) {
            '7' => ['start' => $now->copy()->subDays(6)->startOfDay(), 'end' => $now->copy()->endOfDay()],
            '30' => ['start' => $now->copy()->subDays(29)->startOfDay(), 'end' => $now->copy()->endOfDay()],
            'this_month' => ['start' => $now->copy()->startOfMonth(), 'end' => $now->copy()->endOfMonth()],
            default => null,
        };
    }

    /**
     * Membangun seluruh dataset analitik real-time untuk Dashboard Admin.
     *
     * @return array<string, mixed>
     */
    public function buildDashboardData(string $period, ?string $searchQuery = null): array
    {
        $resolvedPeriod = $this->resolvePeriod($period);
        $bounds = $this->periodBounds($resolvedPeriod);

        $revenueSummary = $this->buildRevenueSummary($bounds);
        $bookingSummary = $this->buildBookingSummary($bounds);
        $topPackage = $this->buildTopPackage($bounds);
        $actionSummary = $this->buildActionSummary();
        $departureMonitor = $this->buildDepartureMonitor();
        $categoryPerformance = $this->buildCategoryPerformance($bounds);
        $monthlyTrends = $this->buildMonthlyTrends($categoryPerformance['series']);
        $peakMonth = $monthlyTrends->sortByDesc('pax')->first();
        $reviewSummary = $this->buildReviewSummary($bounds);
        $ecosystemSummary = $this->buildEcosystemSummary();
        $feed = $this->buildLatestBookingsFeed($bounds, $searchQuery);
        $warningTrips = $this->buildQuotaWarnings();

        return [
            'period' => $resolvedPeriod,
            'periodLabel' => self::PERIOD_OPTIONS[$resolvedPeriod],
            'periodOptions' => self::PERIOD_OPTIONS,
            'periodBounds' => $bounds,
            'searchQuery' => $searchQuery,
            'revenueSummary' => $revenueSummary,
            'bookingSummary' => $bookingSummary,
            'topPackage' => $topPackage,
            'actionSummary' => $actionSummary,
            'departureMonitor' => $departureMonitor,
            'monthlyTrends' => $monthlyTrends,
            'trendSeries' => $categoryPerformance['series'],
            'peakMonth' => $peakMonth,
            'categoryBreakdown' => $categoryPerformance['breakdown'],
            'totalCategoryPax' => $categoryPerformance['total_pax'],
            'reviewSummary' => $reviewSummary,
            'ecosystemSummary' => $ecosystemSummary,
            'latestBookings' => $feed['bookings'],
            'totalFilteredBookings' => $feed['total_count'],
            'warningTrips' => $warningTrips,
            // Real-time flat summary keys for backward compatibility with dashboard assertions
            'totalGrossRevenue' => $revenueSummary['total'],
            'totalBookingsPax' => $bookingSummary['total_pax'],
            'topPackagePax' => $topPackage['total_pax'] ?? 0,
            'topPackageRevenue' => $topPackage['paid_revenue'] ?? 0,
        ];
    }

    /**
     * Ringkasan pendapatan aktual murni dari transaksi sukses (DP vs Pelunasan & Paket vs Armada).
     *
     * @param  array{start: Carbon, end: Carbon}|null  $bounds
     * @return array<string, int>
     */
    private function buildRevenueSummary(?array $bounds): array
    {
        $paidTransactions = Transaction::with('booking:id,package_id,vehicle_id,selected_armada,payment_status')
            ->whereIn(DB::raw('LOWER(status)'), self::PAID_TRANSACTION_STATUSES)
            ->when($bounds, function (Builder $query) use ($bounds) {
                $query->whereBetween(
                    DB::raw('COALESCE(paid_at, created_at)'),
                    [$bounds['start']->toDateTimeString(), $bounds['end']->toDateTimeString()]
                );
            })
            ->get();

        $dpTotal = 0;
        $dpCount = 0;
        $pelunasanTotal = 0;
        $pelunasanCount = 0;
        $paketTotal = 0;
        $armadaTotal = 0;

        foreach ($paidTransactions as $tx) {
            $amount = (int) $tx->amount;
            $stage = strtolower((string) ($tx->payment_stage ?? ''));
            $isDp = $stage === 'dp'
                || ($stage === '' && stripos((string) $tx->payment_method, 'dp') !== false);

            if ($isDp) {
                $dpTotal += $amount;
                $dpCount++;
            } else {
                $pelunasanTotal += $amount;
                $pelunasanCount++;
            }

            if ($tx->booking?->package_id) {
                $paketTotal += $amount;
            } else {
                $armadaTotal += $amount;
            }
        }

        return [
            'total' => $dpTotal + $pelunasanTotal,
            'transaction_count' => $paidTransactions->count(),
            'dp_total' => $dpTotal,
            'dp_count' => $dpCount,
            'pelunasan_total' => $pelunasanTotal,
            'pelunasan_count' => $pelunasanCount,
            'paket_total' => $paketTotal,
            'armada_total' => $armadaTotal,
        ];
    }

    /**
     * Ringkasan reservasi & peserta aktif berdasarkan kategori Sharing Trip, Private Trip, dan Sewa Armada.
     *
     * @param  array{start: Carbon, end: Carbon}|null  $bounds
     * @return array<string, mixed>
     */
    private function buildBookingSummary(?array $bounds): array
    {
        $bookings = $this->activeBookingsQuery($bounds)
            ->select(['id', 'package_id', 'trip_type', 'pax', 'total_price'])
            ->get();

        $sharing = $bookings->filter(fn (Booking $b) => $b->package_id !== null && $b->trip_type !== 'private');
        $private = $bookings->filter(fn (Booking $b) => $b->package_id !== null && $b->trip_type === 'private');
        $armada = $bookings->filter(fn (Booking $b) => $b->package_id === null);

        return [
            'total_bookings' => $bookings->count(),
            'total_pax' => (int) $bookings->sum('pax'),
            'sharing' => [
                'bookings' => $sharing->count(),
                'pax' => (int) $sharing->sum('pax'),
            ],
            'private' => [
                'bookings' => $private->count(),
                'pax' => (int) $private->sum('pax'),
            ],
            'armada' => [
                'bookings' => $armada->count(),
                'pax' => (int) $armada->sum('pax'),
            ],
        ];
    }

    /**
     * Paket wisata terlaris real-time lengkap dengan total pax, nominal transaksi, & rating ulasan asli.
     *
     * @param  array{start: Carbon, end: Carbon}|null  $bounds
     * @return array<string, mixed>|null
     */
    private function buildTopPackage(?array $bounds): ?array
    {
        $topStat = $this->activeBookingsQuery($bounds)
            ->whereNotNull('package_id')
            ->select(
                'package_id',
                DB::raw('SUM(pax) as total_pax'),
                DB::raw('COUNT(*) as total_bookings'),
                DB::raw('SUM(total_price) as booking_value')
            )
            ->groupBy('package_id')
            ->orderByDesc('total_pax')
            ->orderByDesc('total_bookings')
            ->first();

        if (! $topStat) {
            return null;
        }

        $package = Package::find($topStat->package_id);
        if (! $package) {
            return null;
        }

        $paidRevenue = (int) Transaction::whereIn(DB::raw('LOWER(status)'), self::PAID_TRANSACTION_STATUSES)
            ->whereHas('booking', function (Builder $query) use ($package, $bounds) {
                $query->where('package_id', $package->id)
                    ->whereNotIn(DB::raw('LOWER(booking_status)'), ['cancelled', 'canceled', 'refunded'])
                    ->when($bounds, fn (Builder $q) => $q->whereBetween('created_at', [
                        $bounds['start']->toDateTimeString(),
                        $bounds['end']->toDateTimeString(),
                    ]));
            })
            ->sum('amount');

        $reviewAgg = Review::where('package_id', $package->id)
            ->where('is_approved', true)
            ->where('is_hidden', false)
            ->selectRaw('COUNT(*) as total_reviews, AVG(rating) as avg_rating')
            ->first();

        $reviewsCount = (int) ($reviewAgg->total_reviews ?? 0);
        $avgRating = $reviewsCount > 0 ? round((float) $reviewAgg->avg_rating, 1) : null;

        return [
            'id' => $package->id,
            'name' => $package->name,
            'category' => $package->category ?: 'Paket Wisata',
            'total_pax' => (int) $topStat->total_pax,
            'total_bookings' => (int) $topStat->total_bookings,
            'paid_revenue' => $paidRevenue,
            'booking_value' => (int) $topStat->booking_value,
            'reviews_count' => $reviewsCount,
            'avg_rating' => $avgRating,
        ];
    }

    /**
     * Tinjauan tindakan & isu operasional aktual yang membutuhkan tindak lanjut admin saat ini.
     *
     * @return array<string, int>
     */
    private function buildActionSummary(): array
    {
        $privatePendingAcc = Booking::where('trip_type', 'private')
            ->whereNotIn(DB::raw('LOWER(booking_status)'), ['cancelled', 'canceled', 'refunded', 'completed', 'finished'])
            ->where(function (Builder $query) {
                $query->whereNull('private_schedule_status')
                    ->orWhere('private_schedule_status', '!=', Booking::PRIVATE_SCHEDULE_APPROVED);
            })
            ->count();

        $awaitingPaymentBookings = Booking::whereNotIn(DB::raw('LOWER(booking_status)'), ['cancelled', 'canceled', 'refunded', 'completed', 'finished'])
            ->whereIn(DB::raw('LOWER(payment_status)'), ['pending', 'unpaid', 'waiting_dp', 'partial'])
            ->count();

        $pendingRefundsCount = Refund::where('status', 'pending')->count();
        $pendingRefundsNominal = (int) Refund::where('status', 'pending')->sum('amount');
        $pendingReviewsCount = Review::where('is_approved', false)->where('is_hidden', false)->count();

        return [
            'total_actions' => $privatePendingAcc + $awaitingPaymentBookings + $pendingRefundsCount,
            'private_pending_acc' => $privatePendingAcc,
            'awaiting_payment' => $awaitingPaymentBookings,
            'pending_refunds_count' => $pendingRefundsCount,
            'pending_refunds_nominal' => $pendingRefundsNominal,
            'pending_reviews_count' => $pendingReviewsCount,
        ];
    }

    /**
     * Monitor keberangkatan operasional harian (Hari Ini & Besok / H-1) untuk Sharing Trip, Private Trip ACC, dan Sewa Armada.
     *
     * @return array<string, mixed>
     */
    private function buildDepartureMonitor(): array
    {
        $today = Carbon::today()->toDateString();
        $tomorrow = Carbon::tomorrow()->toDateString();

        $trips = Trip::with(['package', 'vehicle', 'vehicleUnit', 'bookings.user'])
            ->whereBetween('departure_date', [$today, $tomorrow])
            ->where('status', '!=', 'cancelled')
            ->orderBy('departure_date')
            ->orderBy('departure_time')
            ->get();

        $privateBookings = Booking::with(['package', 'user'])
            ->where('trip_type', 'private')
            ->where('private_schedule_status', Booking::PRIVATE_SCHEDULE_APPROVED)
            ->whereBetween('private_departure_date', [$today, $tomorrow])
            ->whereNotIn(DB::raw('LOWER(booking_status)'), ['cancelled', 'canceled', 'refunded'])
            ->orderBy('private_departure_date')
            ->get();

        $rentalBookings = Booking::with(['vehicle', 'vehicleUnit', 'user'])
            ->whereNull('package_id')
            ->whereBetween('rental_date', [$today, $tomorrow])
            ->whereNotIn(DB::raw('LOWER(booking_status)'), ['cancelled', 'canceled', 'refunded'])
            ->orderBy('rental_date')
            ->get();

        // Booking yang berangkat besok (termasuk Sharing Trip, Private ACC, dan Sewa Armada) untuk daftar pengingat
        $h1Trips = $trips->filter(fn (Trip $t) => $t->departure_date?->toDateString() === $tomorrow)->values();
        $h1Private = $privateBookings->filter(fn (Booking $b) => $b->private_departure_date?->toDateString() === $tomorrow)->values();
        $h1Rentals = $rentalBookings->filter(fn (Booking $b) => $b->rental_date?->toDateString() === $tomorrow)->values();

        $h1Bookings = Booking::with(['user', 'trip.package', 'trip.vehicleUnit', 'package', 'vehicle', 'vehicleUnit'])
            ->where(function (Builder $q) use ($tomorrow) {
                $q->whereHas('trip', fn (Builder $t) => $t->whereDate('departure_date', $tomorrow))
                    ->orWhere(function (Builder $p) use ($tomorrow) {
                        $p->where('trip_type', 'private')
                            ->where('private_schedule_status', Booking::PRIVATE_SCHEDULE_APPROVED)
                            ->whereDate('private_departure_date', $tomorrow);
                    })
                    ->orWhere(function (Builder $r) use ($tomorrow) {
                        $r->whereNull('package_id')
                            ->whereDate('rental_date', $tomorrow);
                    });
            })
            ->whereIn(DB::raw('LOWER(booking_status)'), ['confirmed', 'completed', 'pending'])
            ->get();

        $todayBookingsCount = $trips->filter(fn (Trip $t) => $t->departure_date?->toDateString() === $today)->sum('booked_seats')
            + $privateBookings->filter(fn (Booking $b) => $b->private_departure_date?->toDateString() === $today)->sum('pax')
            + $rentalBookings->filter(fn (Booking $b) => $b->rental_date?->toDateString() === $today)->sum('pax');

        $tomorrowTotalPax = (int) $h1Trips->sum('booked_seats')
            + (int) $h1Private->sum('pax')
            + (int) $h1Rentals->sum('pax');

        return [
            'today_date' => $today,
            'tomorrow_date' => $tomorrow,
            'trips' => $trips,
            'private_bookings' => $privateBookings,
            'rental_bookings' => $rentalBookings,
            'h1_trips' => $h1Trips,
            'h1_private' => $h1Private,
            'h1_rentals' => $h1Rentals,
            'h1_bookings' => $h1Bookings,
            'today_count' => $trips->filter(fn (Trip $t) => $t->departure_date?->toDateString() === $today)->count()
                + $privateBookings->filter(fn (Booking $b) => $b->private_departure_date?->toDateString() === $today)->count()
                + $rentalBookings->filter(fn (Booking $b) => $b->rental_date?->toDateString() === $today)->count(),
            'tomorrow_count' => $h1Trips->count() + $h1Private->count() + $h1Rentals->count(),
            'today_pax' => (int) $todayBookingsCount,
            'tomorrow_pax' => $tomorrowTotalPax,
            'total_items' => $trips->count() + $privateBookings->count() + $rentalBookings->count(),
        ];
    }

    /**
     * Pangsa pasar kategori wisata & sewa armada berdasarkan seluruh kategori terdaftar di database.
     *
     * @param  array{start: Carbon, end: Carbon}|null  $bounds
     * @return array<string, mixed>
     */
    private function buildCategoryPerformance(?array $bounds): array
    {
        $dbCategories = Package::query()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->pluck('category')
            ->all();

        $packageCategories = collect(Package::MASTER_CATEGORIES)
            ->merge($dbCategories)
            ->map(fn ($c) => trim((string) $c))
            ->filter()
            ->unique()
            ->values();

        $palette = [
            ['bar' => 'bg-teal-600', 'dot' => 'bg-teal-600'],
            ['bar' => 'bg-slate-700', 'dot' => 'bg-slate-700'],
            ['bar' => 'bg-cyan-500', 'dot' => 'bg-cyan-500'],
            ['bar' => 'bg-indigo-600', 'dot' => 'bg-indigo-600'],
            ['bar' => 'bg-amber-500', 'dot' => 'bg-amber-500'],
        ];

        $packagePaxByCategory = $this->activeBookingsQuery($bounds)
            ->join('packages', 'bookings.package_id', '=', 'packages.id')
            ->select('packages.category', DB::raw('SUM(bookings.pax) as total_pax'))
            ->groupBy('packages.category')
            ->pluck('total_pax', 'packages.category');

        $armadaPax = (int) $this->activeBookingsQuery($bounds)
            ->whereNull('package_id')
            ->sum('pax');

        $series = collect();
        $index = 0;

        foreach ($packageCategories as $catName) {
            $color = $palette[$index % count($palette)];
            $pax = (int) ($packagePaxByCategory[$catName] ?? 0);
            $series->push([
                'key' => 'cat_' . $index,
                'type' => 'package',
                'label' => $catName,
                'pax' => $pax,
                'bar_class' => $color['bar'],
                'dot_class' => $color['dot'],
            ]);
            $index++;
        }

        // Sertakan Sewa Armada Privat agar seluruh pendapatan & pax layanan tercatat transparan
        $armadaColor = $palette[$index % count($palette)];
        $series->push([
            'key' => 'sewa_armada',
            'type' => 'armada',
            'label' => 'Sewa Armada Privat',
            'pax' => $armadaPax,
            'bar_class' => $armadaColor['bar'],
            'dot_class' => $armadaColor['dot'],
        ]);

        $totalPax = (int) $series->sum('pax');

        $breakdown = $series->map(function (array $item) use ($totalPax) {
            $item['percent'] = $totalPax > 0 ? (int) round(($item['pax'] / $totalPax) * 100) : 0;

            return $item;
        });

        return [
            'series' => $breakdown->values(),
            'breakdown' => $breakdown->values(),
            'total_pax' => $totalPax,
        ];
    }

    /**
     * Tren penjualan & reservasi 6 bulan terakhir mengikuti kategori layanan aktual di database.
     *
     * @param  Collection<int, array<string, mixed>>  $series
     * @return Collection<int, array<string, mixed>>
     */
    private function buildMonthlyTrends(Collection $series): Collection
    {
        $trends = collect();

        for ($i = 5; $i >= 0; $i--) {
            $mDate = Carbon::now()->subMonths($i);
            $start = $mDate->copy()->startOfMonth();
            $end = $mDate->copy()->endOfMonth();

            $bookings = $this->activeBookingsQuery(['start' => $start, 'end' => $end])
                ->with('package:id,category')
                ->get(['id', 'package_id', 'pax']);

            $revenue = (int) Transaction::whereIn(DB::raw('LOWER(status)'), self::PAID_TRANSACTION_STATUSES)
                ->whereBetween(DB::raw('COALESCE(paid_at, created_at)'), [
                    $start->toDateTimeString(),
                    $end->toDateTimeString(),
                ])
                ->sum('amount');

            $seriesPax = [];
            foreach ($series as $s) {
                if ($s['type'] === 'armada') {
                    $seriesPax[$s['key']] = (int) $bookings->whereNull('package_id')->sum('pax');
                } else {
                    $seriesPax[$s['key']] = (int) $bookings
                        ->filter(fn (Booking $b) => ($b->package?->category ?? '') === $s['label'])
                        ->sum('pax');
                }
            }

            $trends->push([
                'label' => $mDate->translatedFormat('M Y'),
                'month' => $mDate->month,
                'year' => $mDate->year,
                'pax' => (int) $bookings->sum('pax'),
                'bookings_count' => $bookings->count(),
                'revenue' => $revenue,
                'series_pax' => $seriesPax,
                'is_current' => ($i === 0),
            ]);
        }

        return $trends;
    }

    /**
     * Ringkasan ulasan & kepuasan pelanggan asli dari modul Moderasi Ulasan.
     *
     * @param  array{start: Carbon, end: Carbon}|null  $bounds
     * @return array<string, mixed>
     */
    private function buildReviewSummary(?array $bounds): array
    {
        $query = Review::where('is_approved', true)
            ->where('is_hidden', false)
            ->when($bounds, fn (Builder $q) => $q->whereBetween('created_at', [
                $bounds['start']->toDateTimeString(),
                $bounds['end']->toDateTimeString(),
            ]));

        $agg = $query->selectRaw('COUNT(*) as total, AVG(rating) as avg_rating')->first();
        $count = (int) ($agg->total ?? 0);

        return [
            'count' => $count,
            'average' => $count > 0 ? round((float) $agg->avg_rating, 2) : null,
        ];
    }

    /**
     * Ringkasan modul ekosistem: Akun Customer, Unit Armada, Manifes Penumpang, dan Moderasi Ulasan.
     *
     * @return array<string, int>
     */
    private function buildEcosystemSummary(): array
    {
        $today = \Carbon\CarbonImmutable::today();
        $activeUnits = VehicleUnit::where('status', VehicleUnit::STATUS_ACTIVE)->get(['id']);
        $usageToday = $this->fleet->usageForUnits($activeUnits->pluck('id'), $today, $today);
        $onDutyUnits = $activeUnits->filter(fn (VehicleUnit $u) => isset($usageToday[$u->id]))->count();

        $totalCustomers = User::where('role', 'customer')->count();
        $blacklistedCustomers = User::where('role', 'customer')->where('is_blacklisted', true)->count();

        $checkedInBookings = Booking::whereNotNull('checked_in_at')
            ->whereNotIn(DB::raw('LOWER(booking_status)'), ['cancelled', 'canceled', 'refunded'])
            ->count();

        return [
            'customers_total' => $totalCustomers,
            'customers_active' => max(0, $totalCustomers - $blacklistedCustomers),
            'customers_blacklisted' => $blacklistedCustomers,
            'units_total' => $activeUnits->count(),
            'units_on_duty' => $onDutyUnits,
            'units_standby' => max(0, $activeUnits->count() - $onDutyUnits),
            'checked_in_count' => $checkedInBookings,
            'published_reviews' => Review::where('is_approved', true)->where('is_hidden', false)->count(),
            'pending_reviews' => Review::where('is_approved', false)->where('is_hidden', false)->count(),
        ];
    }

    /**
     * Feed reservasi terbaru sesuai filter periode dan pencarian.
     *
     * @param  array{start: Carbon, end: Carbon}|null  $bounds
     * @return array{bookings: Collection<int, Booking>, total_count: int}
     */
    private function buildLatestBookingsFeed(?array $bounds, ?string $searchQuery): array
    {
        $query = Booking::with(['package', 'trip', 'vehicle', 'user'])
            ->when($bounds, fn (Builder $q) => $q->whereBetween('created_at', [
                $bounds['start']->toDateTimeString(),
                $bounds['end']->toDateTimeString(),
            ]))
            ->latest('id');

        if (filled($searchQuery)) {
            $term = trim((string) $searchQuery);
            $query->where(function (Builder $q) use ($term) {
                $q->where('booking_code', 'like', "%{$term}%")
                    ->orWhere('customer_name', 'like', "%{$term}%")
                    ->orWhere('customer_email', 'like', "%{$term}%")
                    ->orWhereHas('package', fn (Builder $pq) => $pq->where('name', 'like', "%{$term}%"))
                    ->orWhereHas('vehicle', fn (Builder $vq) => $vq->where('name', 'like', "%{$term}%"));
            });
        }

        $totalCount = (clone $query)->count();
        $bookings = $query->limit(6)->get();

        return [
            'bookings' => $bookings,
            'total_count' => $totalCount,
        ];
    }

    /**
     * Peringatan kuota trip sharing mendatang yang mendekati kapasitas penuh.
     *
     * @return Collection<int, Trip>
     */
    private function buildQuotaWarnings(): Collection
    {
        return Trip::with('package')
            ->where('status', '!=', 'cancelled')
            ->where('quota', '>', 0)
            ->whereDate('departure_date', '>=', Carbon::today()->toDateString())
            ->orderByRaw('(booked_seats * 1.0 / quota) DESC')
            ->orderBy('departure_date')
            ->limit(3)
            ->get();
    }

    /**
     * Dataset transaksi dan reservasi lengkap untuk ekspor CSV sesuai filter periode & pencarian dashboard.
     *
     * @return Collection<int, Booking>
     */
    public function bookingsForExport(string $period, ?string $searchQuery = null): Collection
    {
        $bounds = $this->periodBounds($this->resolvePeriod($period));

        return Booking::with(['package', 'trip', 'vehicle', 'transactions'])
            ->when($bounds, fn (Builder $q) => $q->whereBetween('created_at', [
                $bounds['start']->toDateTimeString(),
                $bounds['end']->toDateTimeString(),
            ]))
            ->when(filled($searchQuery), function (Builder $q) use ($searchQuery) {
                $term = trim((string) $searchQuery);
                $q->where(function (Builder $sub) use ($term) {
                    $sub->where('booking_code', 'like', "%{$term}%")
                        ->orWhere('customer_name', 'like', "%{$term}%")
                        ->orWhere('customer_email', 'like', "%{$term}%");
                });
            })
            ->latest('id')
            ->get();
    }

    /**
     * Query dasar booking aktif (non-cancelled/refunded) yang terikat pada rentang waktu.
     *
     * @param  array{start: Carbon, end: Carbon}|null  $bounds
     */
    private function activeBookingsQuery(?array $bounds): Builder
    {
        return Booking::query()
            ->whereNotIn(DB::raw('LOWER(bookings.booking_status)'), ['cancelled', 'canceled', 'refunded'])
            ->when($bounds, fn (Builder $q) => $q->whereBetween('bookings.created_at', [
                $bounds['start']->toDateTimeString(),
                $bounds['end']->toDateTimeString(),
            ]));
    }
}
