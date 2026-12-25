<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Refund;
use App\Models\Transaction;
use App\Models\Trip;
use App\Support\TableExport;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminReportController extends Controller
{
    /** Status transaksi yang dihitung sebagai pembayaran masuk/berhasil. */
    private const PAID_STATUSES = ['success', 'paid', 'settled', 'settlement', 'completed', 'capture'];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = $request->query('status', '');
        $service = $request->query('service', '');
        $method = $request->query('method', '');
        $dateRange = $request->query('range', '30'); // 7, 30, this_month, all, custom
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        $query = Transaction::with(['booking.package', 'booking.trip', 'booking.vehicle', 'booking.user'])
            ->latest('id');

        // Filter: Search Keyword
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('transaction_code', 'like', "%{$search}%")
                    ->orWhere('external_id', 'like', "%{$search}%")
                    ->orWhereHas('booking', function ($bq) use ($search) {
                        $bq->where('booking_code', 'like', "%{$search}%")
                            ->orWhere('customer_name', 'like', "%{$search}%")
                            ->orWhere('customer_phone', 'like', "%{$search}%")
                            ->orWhere('customer_email', 'like', "%{$search}%")
                            ->orWhere('selected_armada', 'like', "%{$search}%")
                            ->orWhere('notes', 'like', "%{$search}%")
                            ->orWhereHas('package', function ($pq) use ($search) {
                                $pq->where('name', 'like', "%{$search}%");
                            })
                            ->orWhereHas('vehicle', function ($vq) use ($search) {
                                $vq->where('name', 'like', "%{$search}%");
                            });
                    });
            });
        }

        // Filter: Status
        if ($status === 'success') {
            $query->whereIn('status', self::PAID_STATUSES);
        } elseif ($status === 'refunded') {
            $query->whereIn('status', ['refunded', 'expired', 'failed', 'cancelled', 'canceled']);
        } elseif ($status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        // Filter: Service Type (Paket vs Rental Armada)
        if ($service === 'paket') {
            $query->whereHas('booking', function ($bq) {
                $bq->whereNotNull('package_id');
            });
        } elseif ($service === 'armada') {
            $query->whereHas('booking', function ($bq) {
                $bq->where(function ($sq) {
                    $sq->whereNotNull('vehicle_id')
                        ->orWhereNotNull('selected_armada');
                });
            });
        }

        // Filter: Payment Method
        if ($method !== '' && $method !== 'all') {
            $query->where(function ($mq) use ($method) {
                $mq->where('payment_method', 'like', "%{$method}%")
                    ->orWhere('payment_channel', 'like', "%{$method}%");
            });
        }

        // Filter: Date Range
        if ($dateRange === '7') {
            $query->where('created_at', '>=', Carbon::now()->subDays(7));
        } elseif ($dateRange === '30') {
            $query->where('created_at', '>=', Carbon::now()->subDays(30));
        } elseif ($dateRange === 'this_month') {
            $query->whereMonth('created_at', Carbon::now()->month)
                  ->whereYear('created_at', Carbon::now()->year);
        } elseif ($dateRange === 'custom' && $dateFrom && $dateTo) {
            $query->whereBetween('created_at', [
                Carbon::parse($dateFrom)->startOfDay(),
                Carbon::parse($dateTo)->endOfDay(),
            ]);
        }

        // Data transaksi untuk cetak PDF (seluruh entri sesuai filter) & tabel berpaginasi
        $printTransactions = (clone $query)->get();
        $transactions = $query->paginate(10)->withQueryString();

        // 1. Metric: Omzet Bulan Ini (Semua transaksi berhasil/terbayar)
        $totalRevenue = (int) Transaction::whereIn('status', self::PAID_STATUSES)->sum('amount');

        // 2. Metric: Total DP Diterima
        $totalDp = (int) Transaction::whereIn('status', self::PAID_STATUSES)
            ->where(function ($q) {
                $q->where('payment_stage', 'dp')
                    ->orWhere('payment_method', 'like', '%DP%');
            })
            ->sum('amount');
        $dpCount = Transaction::whereIn('status', self::PAID_STATUSES)
            ->where(function ($q) {
                $q->where('payment_stage', 'dp')
                    ->orWhere('payment_method', 'like', '%DP%');
            })
            ->count();

        // 3. Metric: Pelunasan Gateway
        $totalPelunasan = max(0, $totalRevenue - $totalDp);

        // 4. Metric: Refund / Batal
        $refundAmount = (int) Refund::where('status', 'approved')->sum('amount');
        $refundCount = Refund::where('status', 'approved')->count();

        // Ringkasan Arus Kas Masuk: Komposisi Paket vs Rental Armada
        $tourRevenue = (int) Transaction::whereIn('status', self::PAID_STATUSES)
            ->whereHas('booking', fn ($q) => $q->whereNotNull('package_id'))
            ->sum('amount');

        $rentalRevenue = (int) Transaction::whereIn('status', self::PAID_STATUSES)
            ->whereHas('booking', fn ($q) => $q->whereNull('package_id')->where(function ($sq) {
                $sq->whereNotNull('vehicle_id')
                    ->orWhereNotNull('selected_armada')
                    ->orWhereNotNull('rental_date');
            }))
            ->sum('amount');

        $calcTotal = $tourRevenue + $rentalRevenue;
        if ($calcTotal > 0) {
            $tourPercent = (int) round(($tourRevenue / $calcTotal) * 100);
            $rentalPercent = 100 - $tourPercent;
        } else {
            $tourPercent = 0;
            $rentalPercent = 0;
        }

        // Rekonsiliasi per channel: dihitung langsung dari transaksi tercatat.
        $channelStats = $this->channelStats();
        $pendingCount = Transaction::where('status', 'pending')->count();
        $pendingAmount = (int) Transaction::where('status', 'pending')->sum('amount');

        $lastPaid = $channelStats->pluck('last_paid_at')->filter()->max();
        $lastReconciledAt = session('last_reconciled_at')
            ?? ($lastPaid ? $lastPaid->format('d M Y, H:i') . ' WIB' : 'Belum ada transaksi');

        return view('admin.reports.index', compact(
            'transactions',
            'printTransactions',
            'search',
            'status',
            'service',
            'method',
            'dateRange',
            'dateFrom',
            'dateTo',
            'totalRevenue',
            'totalDp',
            'dpCount',
            'totalPelunasan',
            'refundAmount',
            'refundCount',
            'tourRevenue',
            'rentalRevenue',
            'tourPercent',
            'rentalPercent',
            'lastReconciledAt',
            'channelStats',
            'pendingCount',
            'pendingAmount'
        ));
    }

    public function show(Transaction $transaction): JsonResponse|View
    {
        $transaction->load(['booking.package', 'booking.trip', 'booking.vehicle', 'booking.user']);

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $transaction->id,
                    'transaction_code' => $transaction->transaction_code,
                    'amount' => $transaction->amount,
                    'formatted_amount' => $transaction->formatted_amount,
                    'status' => $transaction->status,
                    'payment_method' => $transaction->payment_method,
                    'payment_channel' => $transaction->payment_channel,
                    'paid_at' => $transaction->paid_at ? $transaction->paid_at->format('d M Y, H:i WIB') : '-',
                    'customer_name' => $transaction->booking?->customer_name ?? 'Pelanggan Umum',
                    'customer_phone' => $transaction->booking?->customer_phone ?? '-',
                    'customer_email' => $transaction->booking?->customer_email ?? '-',
                    'service_name' => $transaction->service_name,
                    'service_detail' => $transaction->service_detail,
                    'service_type' => $transaction->service_type,
                    'total_price' => $transaction->booking?->total_price ?? $transaction->amount,
                    'down_payment' => $transaction->booking?->down_payment ?? 0,
                    'notes' => $transaction->booking?->notes ?? '-',
                ],
            ]);
        }

        return view('admin.reports.show', compact('transaction'));
    }

    public function reconcile(Request $request): RedirectResponse
    {
        $nowFormatted = Carbon::now()->format('d M Y, H:i') . ' WIB';
        session(['last_reconciled_at' => $nowFormatted]);

        $success = Transaction::whereIn('status', self::PAID_STATUSES);
        $count = (clone $success)->count();
        $sum = number_format((int) (clone $success)->sum('amount'), 0, ',', '.');
        $pending = Transaction::where('status', 'pending')->count();

        return redirect()->route('admin.reports.index')
            ->with('success', "Data transaksi disinkronkan dari database ({$nowFormatted}): {$count} transaksi sukses senilai Rp {$sum}, {$pending} menunggu pembayaran.");
    }

    /**
     * Ringkasan transaksi sukses per channel (BCA, Mandiri, lainnya) dari database.
     */
    private function channelStats(): \Illuminate\Support\Collection
    {
        $groups = [
            'BCA' => ['BCA Virtual Account', 'bg-blue-600', 'BCA'],
            'Mandiri' => ['Mandiri Virtual Account', 'bg-amber-600', 'MDR'],
            'Lainnya' => ['QRIS, Kartu & Channel Lain', 'bg-teal-700', 'ETC'],
        ];

        $rows = Transaction::whereIn('status', self::PAID_STATUSES)->get(['amount', 'payment_method', 'payment_channel', 'paid_at']);

        return collect($groups)->map(function (array $meta, string $key) use ($rows) {
            $matched = $rows->filter(function (Transaction $t) use ($key) {
                $hay = strtolower($t->payment_method . ' ' . $t->payment_channel);
                $isBca = str_contains($hay, 'bca');
                $isMandiri = str_contains($hay, 'mandiri');

                return match ($key) {
                    'BCA' => $isBca,
                    'Mandiri' => $isMandiri && ! $isBca,
                    default => ! $isBca && ! $isMandiri,
                };
            });

            return (object) [
                'label' => $meta[0],
                'color' => $meta[1],
                'badge' => $meta[2],
                'count' => $matched->count(),
                'amount' => (int) $matched->sum('amount'),
                'last_paid_at' => $matched->pluck('paid_at')->filter()->max(),
            ];
        })->values();
    }

    public function exportCsv(Request $request): Response
    {
        $format = $request->query('format') === 'xlsx' ? 'xlsx' : 'csv';

        $query = Transaction::with(['booking.package', 'booking.trip', 'booking.vehicle', 'booking.user'])
            ->latest('id');

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('transaction_code', 'like', "%{$search}%")
                    ->orWhereHas('booking', fn ($bq) => $bq->where('booking_code', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%")
                        ->orWhere('customer_phone', 'like', "%{$search}%"));
            });
        }

        $status = $request->query('status');
        if ($status === 'success') {
            $query->whereIn('status', self::PAID_STATUSES);
        } elseif ($status === 'refunded') {
            $query->whereIn('status', ['refunded', 'expired', 'failed', 'cancelled', 'canceled']);
        } elseif ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        $service = $request->query('service');
        if ($service === 'paket') {
            $query->whereHas('booking', fn ($bq) => $bq->whereNotNull('package_id'));
        } elseif ($service === 'armada') {
            $query->whereHas('booking', fn ($bq) => $bq->whereNotNull('vehicle_id')->orWhereNotNull('selected_armada'));
        }

        $range = (string) $request->query('range', '30');
        if ($range === '7') {
            $query->where('created_at', '>=', Carbon::now()->subDays(7));
        } elseif ($range === '30') {
            $query->where('created_at', '>=', Carbon::now()->subDays(30));
        } elseif ($range === 'this_month') {
            $query->whereMonth('created_at', Carbon::now()->month)->whereYear('created_at', Carbon::now()->year);
        } elseif ($range === 'custom' && $request->query('date_from') && $request->query('date_to')) {
            $query->whereBetween('created_at', [
                Carbon::parse($request->query('date_from'))->startOfDay(),
                Carbon::parse($request->query('date_to'))->endOfDay(),
            ]);
        }

        $transactions = $query->get();

        $rows = $transactions->map(fn (Transaction $t, int $i) => $this->exportRow($t, $i + 1))->all();
        $success = (int) $transactions
            ->filter(fn (Transaction $t) => in_array(strtolower((string) $t->status), self::PAID_STATUSES, true))
            ->sum('amount');

        return TableExport::download(
            $format,
            'Ledger_Transaksi_DJava_Tour_' . date('Y-m-d_His'),
            ["D'Java Tour & Travel - Ledger Transaksi", 'Dicetak: ' . now()->format('d/m/Y H:i') . ' WIB', $transactions->count() . ' transaksi sesuai filter'],
            self::EXPORT_HEADERS,
            $rows,
            [9, 10],
            array_merge(array_fill(0, 9, ''), [(int) $transactions->sum(fn ($t) => $t->booking?->total_price ?? $t->amount), $success], array_fill(0, 5, '')),
        );
    }

    private const EXPORT_HEADERS = [
        'No', 'No. Invoice', 'Waktu Transaksi', 'Kode Booking', 'Nama Tamu', 'Kontak', 'Jenis Layanan',
        'Paket / Armada', 'Detail / Pax / Rute', 'Nilai Total Tagihan', 'Nominal Terbayar', 'Status',
        'Metode Pembayaran', 'Channel', 'Tanggal Settlement',
    ];

    private function exportRow(Transaction $t, int $no): array
    {
        $b = $t->booking;

        return [
            $no,
            $t->transaction_code,
            $t->created_at?->format('d/m/Y H:i') ?? '-',
            $b?->booking_code ?? '-',
            $b?->customer_name ?? '-',
            $b?->customer_phone ?? '-',
            $t->service_type === 'armada' ? 'Rental Armada' : 'Paket Wisata',
            $t->service_name,
            $t->service_detail,
            (int) ($b?->total_price ?? $t->amount),
            (int) $t->amount,
            strtoupper($t->status),
            $t->payment_method,
            $t->payment_channel ?? 'Online Gateway',
            $t->paid_at?->format('d/m/Y H:i') ?? '-',
        ];
    }

    // ------------------------------------------------------------------
    // Buku Besar (Ledger) & statistik tahunan / bulanan / mingguan
    // ------------------------------------------------------------------

    public function ledger(Request $request): View
    {
        $ctx = $this->ledgerContext($request);

        $entries = $ctx['entries'];
        $perPage = 25;
        $page = max(1, (int) $request->query('page', 1));
        $paged = new \Illuminate\Pagination\LengthAwarePaginator(
            $entries->forPage($page, $perPage)->values(),
            $entries->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('admin.reports.ledger', $ctx + ['paged' => $paged]);
    }

    public function ledgerPrint(Request $request): View
    {
        return view('admin.reports.ledger-print', $this->ledgerContext($request));
    }

    public function ledgerExport(Request $request): Response
    {
        $ctx = $this->ledgerContext($request);
        $format = $request->query('format') === 'xlsx' ? 'xlsx' : 'csv';

        $rows = $ctx['entries']->values()->map(fn ($e, $i) => [
            $i + 1,
            $e->date->format('d/m/Y H:i'),
            $e->code,
            $e->booking_code,
            $e->customer,
            $e->service,
            $e->method,
            $e->type,
            $e->debit,
            $e->credit,
            $e->balance,
        ])->all();

        return TableExport::download(
            $format,
            'Buku_Besar_' . Str::slug($ctx['scopeLabel']) . '_' . date('Ymd'),
            ["D'Java Tour & Travel - Buku Besar Keuangan", 'Periode: ' . $ctx['scopeLabel'], 'Dicetak: ' . now()->format('d/m/Y H:i') . ' WIB'],
            ['No', 'Tanggal', 'No. Invoice / Ref', 'Kode Booking', 'Nama Tamu', 'Layanan', 'Metode', 'Keterangan', 'Debit (Masuk)', 'Kredit (Refund)', 'Saldo'],
            $rows,
            [8, 9, 10],
            ['', '', '', '', '', '', '', 'TOTAL', $ctx['scopeTotals']['omzet'], $ctx['scopeTotals']['refund'], $ctx['scopeTotals']['net']],
        );
    }

    /**
     * Hitung seluruh data buku besar & statistik untuk satu permintaan.
     */
    private function ledgerContext(Request $request): array
    {
        $now = Carbon::now();
        $view = $request->query('view') === 'mingguan' ? 'mingguan' : 'bulanan';

        $success = Transaction::with(['booking.package', 'booking.vehicle'])->whereIn('status', self::PAID_STATUSES)->get()
            ->each(fn (Transaction $t) => $t->setAttribute('effective_at', $t->paid_at ?? $t->created_at));
        $refunds = Refund::with('booking.package')->where('status', 'approved')->get()
            ->each(fn (Refund $r) => $r->setAttribute('effective_at', $r->reviewed_at ?? $r->created_at));
        $trips = Trip::all();

        $minYear = (int) collect([$success->min('effective_at'), $refunds->min('effective_at'), $now])->filter()->map(fn ($d) => Carbon::parse($d)->year)->min();
        $years = range($now->year, min($minYear, $now->year));

        $year = (int) $request->query('year', $now->year);
        if (! in_array($year, $years, true)) {
            $year = $now->year;
        }
        $month = max(1, min(12, (int) $request->query('month', $year === $now->year ? $now->month : 1)));

        // Statistik tahunan (perbandingan antar tahun).
        $yearly = collect($years)->sortDesc()->values()->map(function (int $y) use ($success, $refunds, $trips) {
            $from = Carbon::create($y, 1, 1)->startOfDay();
            $to = Carbon::create($y, 12, 31)->endOfDay();

            return ['label' => (string) $y, 'year' => $y] + $this->summarize($success, $refunds, $trips, $from, $to);
        });
        $yearly = $yearly->map(function (array $row) use ($yearly) {
            $prev = $yearly->firstWhere('year', $row['year'] - 1);
            $row['growth'] = $prev && $prev['omzet'] > 0 ? round((($row['omzet'] - $prev['omzet']) / $prev['omzet']) * 100, 1) : null;

            return $row;
        });

        // Statistik bulanan pada tahun terpilih.
        $monthly = collect(range(1, 12))->map(function (int $m) use ($success, $refunds, $trips, $year) {
            $from = Carbon::create($year, $m, 1)->startOfDay();

            return ['label' => $from->translatedFormat('F'), 'short' => $from->translatedFormat('M'), 'month' => $m]
                + $this->summarize($success, $refunds, $trips, $from, $from->copy()->endOfMonth());
        });

        // Statistik mingguan pada bulan terpilih (Senin-Minggu, dipotong batas bulan).
        $monthStart = Carbon::create($year, $month, 1)->startOfDay();
        $monthEnd = $monthStart->copy()->endOfMonth();
        $weekly = collect();
        $cursor = $monthStart->copy();
        $n = 1;
        while ($cursor->lte($monthEnd)) {
            $wEnd = $cursor->copy()->endOfWeek(Carbon::SUNDAY)->min($monthEnd)->endOfDay();
            $weekly->push(['label' => 'Minggu ' . $n, 'short' => 'M' . $n, 'range' => $cursor->format('d M') . ' - ' . $wEnd->format('d M')]
                + $this->summarize($success, $refunds, $trips, $cursor->copy()->startOfDay(), $wEnd));
            $cursor = $wEnd->copy()->addDay()->startOfDay();
            $n++;
        }

        $series = $view === 'mingguan' ? $weekly : $monthly;
        $scopeFrom = $view === 'mingguan' ? $monthStart : Carbon::create($year, 1, 1)->startOfDay();
        $scopeTo = $view === 'mingguan' ? $monthEnd->copy()->endOfDay() : Carbon::create($year, 12, 31)->endOfDay();
        $scopeLabel = $view === 'mingguan' ? $monthStart->translatedFormat('F Y') : 'Tahun ' . $year;

        // Entri buku besar (urut kronologis + saldo berjalan).
        $balance = 0;
        $entries = collect();
        foreach ($success->filter(fn ($t) => $t->effective_at->between($scopeFrom, $scopeTo)) as $t) {
            $entries->push((object) [
                'date' => $t->effective_at,
                'code' => $t->transaction_code,
                'booking_code' => $t->booking?->booking_code ?? '-',
                'customer' => $t->booking?->customer_name ?? 'Pelanggan Umum',
                'service' => $t->service_name,
                'method' => $t->payment_channel ?: $t->payment_method,
                'type' => $this->isDp($t) ? 'Pembayaran DP' : 'Pelunasan / Bayar Penuh',
                'debit' => (int) $t->amount,
                'credit' => 0,
            ]);
        }
        foreach ($refunds->filter(fn ($r) => $r->effective_at->between($scopeFrom, $scopeTo)) as $r) {
            $entries->push((object) [
                'date' => $r->effective_at,
                'code' => $r->refund_code ?? ('RF-' . $r->id),
                'booking_code' => $r->booking?->booking_code ?? '-',
                'customer' => $r->booking?->customer_name ?? 'Pelanggan Umum',
                'service' => $r->booking?->package?->name ?? 'Refund',
                'method' => $r->bank_name ?: 'Transfer',
                'type' => 'Refund disetujui',
                'debit' => 0,
                'credit' => (int) $r->amount,
            ]);
        }
        $entries = $entries->sortBy(fn ($e) => $e->date->timestamp)->values()->each(function ($e) use (&$balance) {
            $balance += $e->debit - $e->credit;
            $e->balance = $balance;
        });

        $scopeTotals = $this->summarize($success, $refunds, $trips, $scopeFrom, $scopeTo);

        return compact('view', 'year', 'month', 'years', 'yearly', 'monthly', 'weekly', 'series', 'scopeLabel', 'scopeTotals', 'entries') + [
            'maxOmzet' => max(1, (int) $series->max('omzet')),
            'monthName' => $monthStart->translatedFormat('F Y'),
        ];
    }

    private function isDp(Transaction $t): bool
    {
        return $t->payment_stage === 'dp' || stripos((string) $t->payment_method, 'DP') !== false;
    }

    /**
     * Ringkasan statistik pada satu rentang waktu.
     *
     * @return array<string, int|float>
     */
    private function summarize($success, $refunds, $trips, Carbon $from, Carbon $to): array
    {
        $tx = $success->filter(fn ($t) => $t->effective_at->between($from, $to));
        $rf = $refunds->filter(fn ($r) => $r->effective_at->between($from, $to));
        $bookings = $tx->pluck('booking')->filter()->unique('id');
        $omzet = (int) $tx->sum('amount');
        $dp = (int) $tx->filter(fn ($t) => $this->isDp($t))->sum('amount');
        $refund = (int) $rf->sum('amount');
        $tripsIn = $trips->filter(fn ($t) => $t->departure_date && $t->departure_date->between($from, $to) && $t->status !== 'cancelled');
        $quota = (int) $tripsIn->sum('quota');
        $booked = (int) $tripsIn->sum('booked_seats');

        return [
            'omzet' => $omzet,
            'dp' => $dp,
            'pelunasan' => max(0, $omzet - $dp),
            'refund' => $refund,
            'net' => $omzet - $refund,
            'trx' => $tx->count(),
            'bookings' => $bookings->count(),
            'pax' => (int) $bookings->sum('pax'),
            'tour' => (int) $tx->filter(fn ($t) => $t->service_type === 'paket')->sum('amount'),
            'armada' => (int) $tx->filter(fn ($t) => $t->service_type === 'armada')->sum('amount'),
            'trips' => $tripsIn->count(),
            'occupancy' => $quota > 0 ? (int) round($booked / $quota * 100) : 0,
            'avg' => $tx->count() > 0 ? (int) round($omzet / $tx->count()) : 0,
        ];
    }
}
