<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Refund;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminReportController extends Controller
{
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
        if ($status !== '' && $status !== 'all') {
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

        // Data transaksi untuk tabel dengan paginasi
        $transactions = $query->paginate(10)->withQueryString();

        // 1. Metric: Omzet Bulan Ini (Semua transaksi berstatus success)
        $totalRevenue = (int) Transaction::where('status', 'success')->sum('amount');

        // 2. Metric: Total DP Diterima
        $totalDp = (int) Transaction::where('status', 'success')
            ->where(function ($q) {
                $q->where('payment_stage', 'dp')
                    ->orWhere('payment_method', 'like', '%DP%');
            })
            ->sum('amount');
        $dpCount = Transaction::where('status', 'success')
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
        $tourRevenue = (int) Transaction::where('status', 'success')
            ->whereHas('booking', fn ($q) => $q->whereNotNull('package_id'))
            ->sum('amount');

        $rentalRevenue = (int) Transaction::where('status', 'success')
            ->whereHas('booking', fn ($q) => $q->whereNotNull('vehicle_id')->orWhereNotNull('selected_armada'))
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

        $success = Transaction::where('status', 'success');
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

        $rows = Transaction::where('status', 'success')->get(['amount', 'payment_method', 'payment_channel', 'paid_at']);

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

    public function exportCsv(Request $request): StreamedResponse
    {
        $fileName = 'Ledger_Transaksi_DJava_Tour_' . date('Y-m-d_His') . '.csv';

        $query = Transaction::with(['booking.package', 'booking.trip', 'booking.vehicle', 'booking.user'])
            ->latest('id');

        $status = $request->query('status');
        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        $service = $request->query('service');
        if ($service === 'paket') {
            $query->whereHas('booking', fn ($bq) => $bq->whereNotNull('package_id'));
        } elseif ($service === 'armada') {
            $query->whereHas('booking', fn ($bq) => $bq->whereNotNull('vehicle_id')->orWhereNotNull('selected_armada'));
        }

        $transactions = $query->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($transactions) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM

            // CSV Header
            fputcsv($file, [
                'No. Invoice / Kode Transaksi',
                'Waktu Transaksi',
                'Kode Booking',
                'Nama Tamu',
                'Kontak Tamu',
                'Email Tamu',
                'Jenis Layanan',
                'Nama Paket / Armada',
                'Detail / Pax / Rute',
                'Nilai Total Tagihan (IDR)',
                'Nominal Terbayar (IDR)',
                'Status Transaksi',
                'Metode Pembayaran',
                'Gateway / Channel',
                'Tanggal Settlement',
            ]);

            foreach ($transactions as $t) {
                $b = $t->booking;
                $serviceType = $t->service_type === 'armada' ? 'Rental Armada' : 'Paket Wisata';
                $serviceName = $t->service_name;
                $detail = $t->service_detail;

                fputcsv($file, [
                    $t->transaction_code,
                    $t->created_at ? $t->created_at->format('Y-m-d H:i:s') : '-',
                    $b ? $b->booking_code : '-',
                    $b ? $b->customer_name : '-',
                    $b ? $b->customer_phone : '-',
                    $b ? $b->customer_email : '-',
                    $serviceType,
                    $serviceName,
                    $detail,
                    $b ? $b->total_price : $t->amount,
                    $t->amount,
                    strtoupper($t->status),
                    $t->payment_method,
                    $t->payment_channel ?? 'Online Gateway',
                    $t->paid_at ? $t->paid_at->format('Y-m-d H:i:s') : '-',
                ]);
            }

            fclose($file);
        }, 200, $headers);
    }
}
