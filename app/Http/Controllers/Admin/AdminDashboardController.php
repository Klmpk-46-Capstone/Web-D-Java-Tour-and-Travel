<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\DashboardAnalyticsService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminDashboardController extends Controller
{
    public function __construct(private readonly DashboardAnalyticsService $analytics)
    {
    }

    public function index(Request $request): View
    {
        $period = (string) $request->query('period', '30');
        $searchQuery = $request->query('q');

        $data = $this->analytics->buildDashboardData($period, is_string($searchQuery) ? $searchQuery : null);

        return view('admin.dashboard.index', $data);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $period = $this->analytics->resolvePeriod($request->query('period', '30'));
        $searchQuery = $request->query('q');
        $search = is_string($searchQuery) ? $searchQuery : null;

        $data = $this->analytics->buildDashboardData($period, $search);
        $bookings = $this->analytics->bookingsForExport($period, $search);

        $fileName = 'Ringkasan_Dashboard_DJava_' . $period . '_' . Carbon::now()->format('Y-m-d_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($data, $bookings) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

            $rev = $data['revenueSummary'];
            $bk = $data['bookingSummary'];
            $act = $data['actionSummary'];

            fputcsv($out, ['RINGKASAN DASHBOARD ANALITIK - D\'JAVA TOUR & TRAVEL']);
            fputcsv($out, ['Periode Filter', $data['periodLabel']]);
            fputcsv($out, ['Diekspor Pada', Carbon::now()->timezone('Asia/Jakarta')->format('d M Y H:i:s') . ' WIB']);
            fputcsv($out, []);

            fputcsv($out, ['METRIK RINGKASAN', 'NILAI']);
            fputcsv($out, ['Total Pendapatan Aktual Masuk (IDR)', $rev['total']]);
            fputcsv($out, ['Total DP Masuk (IDR)', $rev['dp_total']]);
            fputcsv($out, ['Total Pelunasan / Lunas (IDR)', $rev['pelunasan_total']]);
            fputcsv($out, ['Kontribusi Pendapatan Paket Wisata (IDR)', $rev['paket_total']]);
            fputcsv($out, ['Kontribusi Pendapatan Sewa Armada (IDR)', $rev['armada_total']]);
            fputcsv($out, ['Total Reservasi Aktif', $bk['total_bookings']]);
            fputcsv($out, ['Total Peserta Aktif (Pax)', $bk['total_pax']]);
            fputcsv($out, ['Sharing Trip (Reservasi / Pax)', $bk['sharing']['bookings'] . ' / ' . $bk['sharing']['pax']]);
            fputcsv($out, ['Private Trip (Reservasi / Pax)', $bk['private']['bookings'] . ' / ' . $bk['private']['pax']]);
            fputcsv($out, ['Sewa Armada (Reservasi / Pax)', $bk['armada']['bookings'] . ' / ' . $bk['armada']['pax']]);
            fputcsv($out, ['Private Trip Menunggu ACC Jadwal', $act['private_pending_acc']]);
            fputcsv($out, ['Menunggu Pembayaran DP / Pelunasan', $act['awaiting_payment']]);
            fputcsv($out, ['Refund Aktif (Jumlah / Nominal IDR)', $act['pending_refunds_count'] . ' / ' . $act['pending_refunds_nominal']]);
            fputcsv($out, []);

            fputcsv($out, [
                'Kode Booking',
                'Tanggal Pemesanan',
                'Pelanggan',
                'Email',
                'No. HP',
                'Tipe Layanan',
                'Nama Paket / Armada',
                'Tanggal Keberangkatan',
                'Pax',
                'Total Tagihan (IDR)',
                'Nominal Terbayar (IDR)',
                'Status Pembayaran',
                'Status Booking',
                'Status Jadwal Private',
            ]);

            foreach ($bookings as $b) {
                $paidAmount = (int) $b->transactions
                    ->filter(fn ($tx) => in_array(strtolower((string) $tx->status), DashboardAnalyticsService::PAID_TRANSACTION_STATUSES, true))
                    ->sum('amount');

                $serviceName = $b->package?->name ?? $b->vehicle?->name ?? $b->selected_armada ?? 'Layanan Tour';
                $depDate = $b->travel_departure_date?->format('Y-m-d') ?? '-';

                fputcsv($out, [
                    $b->booking_code,
                    $b->created_at?->format('Y-m-d H:i:s') ?? '-',
                    $b->customer_name,
                    $b->customer_email,
                    $b->customer_phone,
                    $b->trip_type_label,
                    $serviceName,
                    $depDate,
                    $b->pax,
                    $b->total_price,
                    $paidAmount,
                    strtoupper((string) $b->payment_status),
                    strtoupper((string) $b->booking_status),
                    $b->isPrivateTrip() ? $b->private_schedule_status_label : '-',
                ]);
            }

            fclose($out);
        }, 200, $headers);
    }

    public function printSummary(Request $request): View
    {
        $period = (string) $request->query('period', '30');
        $searchQuery = $request->query('q');

        $data = $this->analytics->buildDashboardData($period, is_string($searchQuery) ? $searchQuery : null);

        return view('admin.dashboard.print-summary', $data);
    }

    public function realTimeFeed(): JsonResponse
    {
        $bookings = Booking::with(['package', 'trip', 'vehicle'])
            ->latest('id')
            ->limit(6)
            ->get();

        return response()->json([
            'status' => 'success',
            'count' => $bookings->count(),
            'data' => $bookings,
            'timestamp' => Carbon::now()->toIso8601String(),
        ]);
    }
}
