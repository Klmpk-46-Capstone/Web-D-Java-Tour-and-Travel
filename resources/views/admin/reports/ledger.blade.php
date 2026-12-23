@extends('layouts.admin')

@section('title', 'Buku Besar Keuangan')

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');
    $q = fn (array $x = []) => array_merge(['view' => $view, 'year' => $year, 'month' => $month], $x);
    $selCls = 'rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-700 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/15 cursor-pointer';
    $labelCls = 'text-[10px] font-extrabold uppercase tracking-wider text-slate-400';
    $totals = $scopeTotals;
@endphp

<div class="space-y-5 sm:space-y-6">
    {{-- HEADER --}}
    <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
        <div class="min-w-0">
            <nav class="mb-1 flex flex-wrap items-center gap-x-2 text-[11px] font-bold uppercase tracking-wider text-slate-400" aria-label="Breadcrumb">
                <a href="{{ route('admin.reports.index') }}" class="hover:text-teal-700">Laporan Transaksi</a><span>/</span>
                <span class="text-teal-700">Buku Besar</span>
            </nav>
            <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight text-slate-900">Buku Besar Keuangan</h1>
            <p class="mt-1 max-w-2xl text-xs text-slate-500">Catatan debit-kredit transparan langsung dari sistem, lengkap dengan statistik tahunan, bulanan, dan mingguan. Periode: <strong class="text-slate-700">{{ $scopeLabel }}</strong>.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.reports.index') }}" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-bold text-slate-700 shadow-2xs transition hover:bg-slate-50">&larr; Kembali</a>
            @include('admin.partials.export-menu', [
                'label' => 'Ekspor Buku Besar',
                'align' => 'right',
                'xlsxUrl' => route('admin.reports.ledger.export', $q(['format' => 'xlsx'])),
                'csvUrl' => route('admin.reports.ledger.export', $q(['format' => 'csv'])),
            ])
            <a href="{{ route('admin.reports.ledger.print', $q()) }}" target="_blank" rel="noopener" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-bold text-slate-700 shadow-2xs transition hover:bg-slate-50 cursor-pointer no-print">Cetak</a>
        </div>
    </div>

    {{-- FILTER PERIODE --}}
    <form method="GET" action="{{ route('admin.reports.ledger') }}" class="no-print flex flex-wrap items-center gap-2 rounded-2xl border border-slate-200/90 bg-white p-3 shadow-2xs">
        <div class="inline-flex rounded-xl bg-slate-100 p-1" role="tablist" aria-label="Tampilan statistik">
            @foreach (['bulanan' => 'Per Bulan', 'mingguan' => 'Per Minggu'] as $k => $l)
                <a href="{{ route('admin.reports.ledger', $q(['view' => $k])) }}" role="tab" aria-selected="{{ $view === $k ? 'true' : 'false' }}" class="rounded-lg px-3.5 py-1.5 text-xs font-bold transition {{ $view === $k ? 'bg-white text-teal-700 shadow-2xs' : 'text-slate-500 hover:text-slate-800' }}">{{ $l }}</a>
            @endforeach
        </div>
        <input type="hidden" name="view" value="{{ $view }}">
        <label class="sr-only" for="l_year">Tahun</label>
        <select id="l_year" name="year" onchange="this.form.submit()" class="{{ $selCls }}">
            @foreach ($years as $y)<option value="{{ $y }}" @selected($y === $year)>{{ $y }}</option>@endforeach
        </select>
        @if ($view === 'mingguan')
            <label class="sr-only" for="l_month">Bulan</label>
            <select id="l_month" name="month" onchange="this.form.submit()" class="{{ $selCls }}">
                @foreach (range(1, 12) as $m)<option value="{{ $m }}" @selected($m === $month)>{{ \Carbon\Carbon::create($year, $m, 1)->translatedFormat('F') }}</option>@endforeach
            </select>
        @endif
        <span class="ml-auto hidden text-[11px] font-semibold text-slate-400 sm:inline">Data realtime dari database transaksi</span>
    </form>

    {{-- KARTU RINGKASAN PERIODE --}}
    <div class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4">
        @foreach ([
            ['Total Pemasukan (Debit)', $rp($totals['omzet']), $totals['trx'] . ' transaksi sukses', 'text-slate-900'],
            ['Refund (Kredit)', $rp($totals['refund']), 'Refund disetujui', 'text-rose-600'],
            ['Saldo Bersih', $rp($totals['net']), 'Pemasukan − refund', 'text-teal-700'],
            ['Rata-rata Transaksi', $rp($totals['avg']), $totals['bookings'] . ' booking · ' . $totals['pax'] . ' pax', 'text-slate-900'],
        ] as [$t, $v, $sub, $tone])
            <div class="min-w-0 rounded-2xl border border-slate-200/90 bg-white p-4 sm:p-5 shadow-2xs">
                <p class="{{ $labelCls }}">{{ $t }}</p>
                <p class="mt-1.5 text-lg sm:text-2xl font-black tracking-tight break-words {{ $tone }}">{{ $v }}</p>
                <p class="mt-1 text-[11px] text-slate-400">{{ $sub }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 sm:gap-6 items-start">
        {{-- GRAFIK + TABEL STATISTIK --}}
        <section class="xl:col-span-7 min-w-0 rounded-2xl border border-slate-200/90 bg-white shadow-2xs">
            <div class="border-b border-slate-100 px-4 sm:px-5 py-3">
                <h2 class="text-sm font-extrabold text-slate-900">Statistik {{ $view === 'mingguan' ? 'Mingguan — ' . $monthName : 'Bulanan — ' . $year }}</h2>
                <p class="text-[11px] text-slate-400">Pemasukan, refund, penumpang, booking, dan okupansi kursi trip.</p>
            </div>

            {{-- Grafik batang --}}
            <div class="px-4 sm:px-5 pt-5">
                <div class="flex h-44 items-end gap-1 sm:gap-2" role="img" aria-label="Grafik pemasukan per periode">
                    @foreach ($series as $row)
                        @php $h = $row['omzet'] > 0 ? max(4, (int) round($row['omzet'] / $maxOmzet * 100)) : 2; @endphp
                        <div class="group flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-1" title="{{ $row['label'] }}: {{ $rp($row['omzet']) }}">
                            <span class="hidden text-[9px] font-bold text-slate-500 sm:block">{{ $row['omzet'] > 0 ? number_format($row['omzet'] / 1000000, 1, ',', '.') . 'jt' : '' }}</span>
                            <div class="w-full rounded-t-md {{ $row['omzet'] > 0 ? 'bg-teal-600 group-hover:bg-teal-700' : 'bg-slate-200' }} transition" style="height: {{ $h }}%"></div>
                        </div>
                    @endforeach
                </div>
                <div class="mt-1.5 flex gap-1 sm:gap-2 border-t border-slate-100 pt-1.5">
                    @foreach ($series as $row)
                        <span class="min-w-0 flex-1 truncate text-center text-[9px] sm:text-[10px] font-bold text-slate-400">{{ $row['short'] }}</span>
                    @endforeach
                </div>
            </div>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[640px] text-left text-xs">
                    <thead>
                        <tr class="bg-slate-50 text-[10px] font-extrabold uppercase tracking-wider text-slate-400">
                            <th class="px-4 sm:px-5 py-2.5">Periode</th>
                            <th class="px-3 py-2.5 text-right">Pemasukan</th>
                            <th class="px-3 py-2.5 text-right">Refund</th>
                            <th class="px-3 py-2.5 text-right">Bersih</th>
                            <th class="px-3 py-2.5 text-right">Booking</th>
                            <th class="px-3 py-2.5 text-right">Pax</th>
                            <th class="px-3 py-2.5 text-right">Okupansi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($series as $row)
                            <tr class="hover:bg-slate-50/70 {{ $row['omzet'] === 0 && $row['refund'] === 0 ? 'text-slate-400' : '' }}">
                                <td class="px-4 sm:px-5 py-2.5 font-bold text-slate-800">
                                    @if ($view === 'bulanan')
                                        <a href="{{ route('admin.reports.ledger', ['view' => 'mingguan', 'year' => $year, 'month' => $row['month']]) }}" class="hover:text-teal-700 hover:underline" title="Lihat rincian mingguan">{{ $row['label'] }}</a>
                                    @else
                                        {{ $row['label'] }} <span class="block text-[10px] font-medium text-slate-400">{{ $row['range'] }}</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 text-right font-semibold tabular-nums">{{ $rp($row['omzet']) }}</td>
                                <td class="px-3 py-2.5 text-right tabular-nums text-rose-600">{{ $row['refund'] ? $rp($row['refund']) : '-' }}</td>
                                <td class="px-3 py-2.5 text-right font-extrabold tabular-nums text-teal-700">{{ $rp($row['net']) }}</td>
                                <td class="px-3 py-2.5 text-right tabular-nums">{{ $row['bookings'] }}</td>
                                <td class="px-3 py-2.5 text-right tabular-nums">{{ $row['pax'] }}</td>
                                <td class="px-3 py-2.5 text-right tabular-nums">{{ $row['trips'] ? $row['occupancy'] . '%' : '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="bg-slate-50 text-xs font-extrabold text-slate-900">
                            <td class="px-4 sm:px-5 py-3">Total</td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ $rp($totals['omzet']) }}</td>
                            <td class="px-3 py-3 text-right tabular-nums text-rose-600">{{ $rp($totals['refund']) }}</td>
                            <td class="px-3 py-3 text-right tabular-nums text-teal-700">{{ $rp($totals['net']) }}</td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ $totals['bookings'] }}</td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ $totals['pax'] }}</td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ $totals['trips'] ? $totals['occupancy'] . '%' : '-' }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>

        {{-- PERBANDINGAN TAHUNAN --}}
        <section class="xl:col-span-5 min-w-0 rounded-2xl border border-slate-200/90 bg-white shadow-2xs">
            <div class="border-b border-slate-100 px-4 sm:px-5 py-3">
                <h2 class="text-sm font-extrabold text-slate-900">Perbandingan Tahun ke Tahun</h2>
                <p class="text-[11px] text-slate-400">Klik tahun untuk membuka rinciannya.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[420px] text-left text-xs">
                    <thead>
                        <tr class="bg-slate-50 text-[10px] font-extrabold uppercase tracking-wider text-slate-400">
                            <th class="px-4 sm:px-5 py-2.5">Tahun</th>
                            <th class="px-3 py-2.5 text-right">Pemasukan</th>
                            <th class="px-3 py-2.5 text-right">Pax</th>
                            <th class="px-3 py-2.5 text-right">Tumbuh</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($yearly as $row)
                            <tr class="{{ $row['year'] === $year ? 'bg-teal-50/60' : 'hover:bg-slate-50/70' }}">
                                <td class="px-4 sm:px-5 py-2.5 font-extrabold"><a href="{{ route('admin.reports.ledger', ['view' => $view, 'year' => $row['year']]) }}" class="text-slate-800 hover:text-teal-700 hover:underline">{{ $row['label'] }}</a></td>
                                <td class="px-3 py-2.5 text-right font-semibold tabular-nums">{{ $rp($row['omzet']) }}</td>
                                <td class="px-3 py-2.5 text-right tabular-nums">{{ $row['pax'] }}</td>
                                <td class="px-3 py-2.5 text-right font-bold tabular-nums {{ is_null($row['growth']) ? 'text-slate-300' : ($row['growth'] >= 0 ? 'text-emerald-600' : 'text-rose-600') }}">
                                    {{ is_null($row['growth']) ? '—' : ($row['growth'] >= 0 ? '▲ ' : '▼ ') . abs($row['growth']) . '%' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @php $yr = $yearly->firstWhere('year', $year); @endphp
            @if ($yr)
                <dl class="grid grid-cols-2 gap-3 border-t border-slate-100 p-4 sm:p-5 text-xs">
                    <div><dt class="{{ $labelCls }}">Paket Wisata {{ $year }}</dt><dd class="mt-0.5 font-extrabold text-slate-900">{{ $rp($yr['tour']) }}</dd></div>
                    <div><dt class="{{ $labelCls }}">Sewa Armada {{ $year }}</dt><dd class="mt-0.5 font-extrabold text-slate-900">{{ $rp($yr['armada']) }}</dd></div>
                    <div><dt class="{{ $labelCls }}">DP Diterima</dt><dd class="mt-0.5 font-extrabold text-slate-900">{{ $rp($yr['dp']) }}</dd></div>
                    <div><dt class="{{ $labelCls }}">Pelunasan</dt><dd class="mt-0.5 font-extrabold text-slate-900">{{ $rp($yr['pelunasan']) }}</dd></div>
                    <div><dt class="{{ $labelCls }}">Trip Berangkat</dt><dd class="mt-0.5 font-extrabold text-slate-900">{{ $yr['trips'] }} trip</dd></div>
                    <div><dt class="{{ $labelCls }}">Okupansi Rata-rata</dt><dd class="mt-0.5 font-extrabold text-slate-900">{{ $yr['trips'] ? $yr['occupancy'] . '%' : '-' }}</dd></div>
                </dl>
            @endif
        </section>
    </div>

    {{-- BUKU BESAR --}}
    <section class="rounded-2xl border border-slate-200/90 bg-white shadow-2xs">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-4 sm:px-5 py-3">
            <div>
                <h2 class="text-sm font-extrabold text-slate-900">Rincian Buku Besar — {{ $scopeLabel }}</h2>
                <p class="text-[11px] text-slate-400">{{ $paged->total() }} entri · saldo berjalan dihitung dari pemasukan dikurangi refund.</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[860px] text-left text-xs">
                <thead>
                    <tr class="bg-slate-50 text-[10px] font-extrabold uppercase tracking-wider text-slate-400">
                        <th class="px-4 sm:px-5 py-2.5">Tanggal</th>
                        <th class="px-3 py-2.5">Ref / Invoice</th>
                        <th class="px-3 py-2.5">Tamu &amp; Layanan</th>
                        <th class="px-3 py-2.5">Keterangan</th>
                        <th class="px-3 py-2.5 text-right">Debit</th>
                        <th class="px-3 py-2.5 text-right">Kredit</th>
                        <th class="px-4 sm:px-5 py-2.5 text-right">Saldo</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($paged as $e)
                        <tr class="hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-4 sm:px-5 py-2.5 font-semibold text-slate-700">{{ $e->date->translatedFormat('d M Y') }}<span class="block text-[10px] font-medium text-slate-400">{{ $e->date->format('H:i') }} WIB</span></td>
                            <td class="px-3 py-2.5"><span class="font-mono font-bold text-teal-700">{{ $e->code }}</span><span class="block font-mono text-[10px] text-slate-400">#{{ $e->booking_code }}</span></td>
                            <td class="px-3 py-2.5"><span class="font-bold text-slate-800">{{ $e->customer }}</span><span class="block text-[11px] text-slate-400">{{ \Illuminate\Support\Str::limit($e->service, 36) }}</span></td>
                            <td class="px-3 py-2.5"><span class="rounded-full px-2 py-0.5 text-[10px] font-extrabold {{ $e->credit ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700' }}">{{ $e->type }}</span><span class="block text-[10px] text-slate-400 mt-0.5">{{ $e->method }}</span></td>
                            <td class="px-3 py-2.5 text-right font-semibold tabular-nums text-emerald-700">{{ $e->debit ? $rp($e->debit) : '-' }}</td>
                            <td class="px-3 py-2.5 text-right font-semibold tabular-nums text-rose-600">{{ $e->credit ? $rp($e->credit) : '-' }}</td>
                            <td class="px-4 sm:px-5 py-2.5 text-right font-extrabold tabular-nums text-slate-900">{{ $rp($e->balance) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-12 text-center text-sm text-slate-400">Belum ada transaksi pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($paged->hasPages())
            <div class="no-print border-t border-slate-100 px-4 py-3">{{ $paged->onEachSide(1)->links() }}</div>
        @endif
    </section>
</div>
@endsection

@push('scripts')
@include('admin.partials.menu-js')
@endpush
