<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ringkasan Dashboard Analitik - D'Java Tour &amp; Travel</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @media print {
            @page { size: A4; margin: 14mm; }
            body { background: #ffffff !important; }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 antialiased p-6 print:p-0 print:bg-white">
    <div class="max-w-4xl mx-auto mb-4 flex items-center justify-between gap-3 print:hidden">
        <a href="{{ route('admin.dashboard', array_filter(['period' => $period, 'q' => $searchQuery])) }}"
           class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50 no-underline">
            &larr; Kembali ke Dashboard
        </a>
        <button type="button" onclick="window.print()"
                class="inline-flex items-center gap-2 rounded-xl bg-teal-800 px-4 py-2 text-xs font-bold text-white hover:bg-teal-900 cursor-pointer">
            Cetak / Simpan sebagai PDF
        </button>
    </div>

    <main class="max-w-4xl mx-auto bg-white rounded-2xl border border-slate-200 p-8 shadow-sm print:shadow-none print:border-0 print:p-0 space-y-6">
        <header class="border-b border-slate-200 pb-4 flex items-start justify-between gap-4">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-widest text-teal-700">D'Java Tour &amp; Travel</p>
                <h1 class="text-2xl font-extrabold text-slate-900 mt-1">Ringkasan Eksekutif Dashboard Analitik</h1>
                <p class="text-xs text-slate-500 mt-1">
                    Periode Data: <strong>{{ $periodLabel }}</strong>
                    @if (filled($searchQuery)) · Filter Pencarian: <strong>"{{ $searchQuery }}"</strong> @endif
                </p>
            </div>
            <div class="text-right text-xs text-slate-500">
                <div>Dicetak pada:</div>
                <div class="font-bold text-slate-800">{{ now()->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i') }} WIB</div>
            </div>
        </header>

        <section class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div class="rounded-xl border border-slate-200 p-3.5">
                <div class="text-[10px] font-bold uppercase text-slate-400">Pendapatan Masuk</div>
                <div class="text-lg font-black text-slate-900 mt-1">Rp {{ number_format($revenueSummary['total'], 0, ',', '.') }}</div>
                <div class="text-[11px] text-slate-500 mt-1">DP: Rp {{ number_format($revenueSummary['dp_total'], 0, ',', '.') }}</div>
                <div class="text-[11px] text-slate-500">Lunas: Rp {{ number_format($revenueSummary['pelunasan_total'], 0, ',', '.') }}</div>
            </div>
            <div class="rounded-xl border border-slate-200 p-3.5">
                <div class="text-[10px] font-bold uppercase text-slate-400">Reservasi &amp; Pax</div>
                <div class="text-lg font-black text-slate-900 mt-1">{{ number_format($bookingSummary['total_pax']) }} Pax</div>
                <div class="text-[11px] text-slate-500 mt-1">{{ $bookingSummary['total_bookings'] }} Reservasi Aktif</div>
                <div class="text-[11px] text-slate-500">Sharing {{ $bookingSummary['sharing']['pax'] }} · Private {{ $bookingSummary['private']['pax'] }} · Armada {{ $bookingSummary['armada']['pax'] }}</div>
            </div>
            <div class="rounded-xl border border-slate-200 p-3.5">
                <div class="text-[10px] font-bold uppercase text-slate-400">Paket Terlaris</div>
                <div class="text-sm font-extrabold text-slate-900 mt-1">{{ $topPackage['name'] ?? 'Belum ada data' }}</div>
                <div class="text-[11px] text-slate-500 mt-1">{{ $topPackage ? $topPackage['total_pax'] . ' Pax (' . $topPackage['total_bookings'] . ' res)' : '0 Pax' }}</div>
            </div>
            <div class="rounded-xl border border-slate-200 p-3.5">
                <div class="text-[10px] font-bold uppercase text-slate-400">Tindak Lanjut Admin</div>
                <div class="text-lg font-black text-slate-900 mt-1">{{ $actionSummary['total_actions'] }} Item</div>
                <div class="text-[11px] text-slate-500 mt-1">ACC Private: {{ $actionSummary['private_pending_acc'] }} · Refund: {{ $actionSummary['pending_refunds_count'] }}</div>
            </div>
        </section>

        <section>
            <h2 class="text-sm font-extrabold text-slate-900 mb-2">Distribusi Pax Per Kategori Layanan</h2>
            <table class="w-full text-xs border border-slate-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="p-2 text-left border-b border-slate-200">Kategori</th>
                        <th class="p-2 text-right border-b border-slate-200">Jumlah Pax</th>
                        <th class="p-2 text-right border-b border-slate-200">Porsi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($categoryBreakdown as $cat)
                        <tr class="border-b border-slate-100">
                            <td class="p-2 font-medium">{{ $cat['label'] }}</td>
                            <td class="p-2 text-right font-bold">{{ number_format($cat['pax']) }}</td>
                            <td class="p-2 text-right">{{ $cat['percent'] }}%</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        <section>
            <h2 class="text-sm font-extrabold text-slate-900 mb-2">Reservasi Terbaru ({{ $periodLabel }})</h2>
            <table class="w-full text-xs border border-slate-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="p-2 text-left border-b border-slate-200">Kode</th>
                        <th class="p-2 text-left border-b border-slate-200">Customer</th>
                        <th class="p-2 text-left border-b border-slate-200">Layanan</th>
                        <th class="p-2 text-center border-b border-slate-200">Pax</th>
                        <th class="p-2 text-right border-b border-slate-200">Total Tagihan</th>
                        <th class="p-2 text-left border-b border-slate-200">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($latestBookings as $b)
                        <tr class="border-b border-slate-100">
                            <td class="p-2 font-bold">#{{ $b->booking_code }}</td>
                            <td class="p-2">{{ $b->customer_name }}</td>
                            <td class="p-2">{{ $b->package?->name ?? $b->vehicle?->name ?? $b->selected_armada ?? '-' }} ({{ $b->trip_type_label }})</td>
                            <td class="p-2 text-center">{{ $b->pax }}</td>
                            <td class="p-2 text-right">Rp {{ number_format($b->total_price, 0, ',', '.') }}</td>
                            <td class="p-2">{{ strtoupper($b->payment_status) }} / {{ strtoupper($b->booking_status) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-4 text-center text-slate-400">Tidak ada reservasi pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    </main>

    @if (request()->boolean('autoprint'))
        <script>
            window.addEventListener('load', function () {
                window.print();
            });
        </script>
    @endif
</body>
</html>
