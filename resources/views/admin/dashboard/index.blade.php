@extends('layouts.admin')

@section('title', 'Dashboard Analitik & Ringkasan Operasional')

@section('content')
<div class="space-y-6">

    {{-- HEADER & FILTER PERIODE --}}
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-[11px] font-bold tracking-wider text-slate-400 uppercase mb-1">
                <span>OPERASIONAL PUSAT</span>
                <span>/</span>
                <span class="text-teal-700">REAL-TIME ANALYTICS</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                Dashboard Analitik &amp; Ringkasan Operasional
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1 max-w-2xl leading-relaxed">
                Ringkasan pendapatan aktual, reservasi wisata &amp; armada, serta antrean tindakan admin secara real-time dari database (<strong class="text-slate-700">{{ $periodLabel }}</strong>).
            </p>
        </div>

        <div class="flex items-center gap-2.5 flex-wrap">
            <form method="GET" action="{{ route('admin.dashboard') }}" class="flex items-center gap-2">
                @if (filled($searchQuery))
                    <input type="hidden" name="q" value="{{ $searchQuery }}">
                @endif
                <label for="periodFilter" class="sr-only">Filter Periode</label>
                <select
                    id="periodFilter"
                    name="period"
                    onchange="this.form.submit()"
                    class="bg-white border border-slate-200 text-xs font-semibold text-slate-700 rounded-xl px-3.5 py-2.5 shadow-2xs hover:border-slate-300 focus:outline-none focus:border-teal-600 cursor-pointer"
                >
                    @foreach ($periodOptions as $optKey => $optLabel)
                        <option value="{{ $optKey }}" @selected($period === $optKey)>{{ $optLabel }}</option>
                    @endforeach
                </select>
            </form>

            <a
                href="{{ route('admin.dashboard.export-csv', array_filter(['period' => $period, 'q' => $searchQuery])) }}"
                class="inline-flex items-center gap-1.5 bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs font-bold px-3.5 py-2.5 rounded-xl shadow-2xs transition no-underline"
            >
                <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Export CSV
            </a>

            <a
                href="{{ route('admin.dashboard.summary-pdf', array_filter(['period' => $period, 'q' => $searchQuery, 'autoprint' => 1])) }}"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-1.5 bg-teal-800 hover:bg-teal-900 text-white text-xs font-bold px-4 py-2.5 rounded-xl shadow-xs transition no-underline"
            >
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Download Ringkasan PDF
            </a>
        </div>
    </div>

    {{-- 4 KARTU KPI UTAMA (100% REAL-TIME) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 sm:gap-5">
        {{-- CARD 1: Ringkasan Pendapatan Aktual --}}
        <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="text-[11px] font-extrabold text-slate-400 tracking-wider uppercase">Pendapatan Aktual</span>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-teal-50 text-teal-700">
                        {{ $revenueSummary['transaction_count'] }} Tx Sukses
                    </span>
                </div>
                <div class="text-2xl sm:text-[26px] font-black text-slate-900 tracking-tight my-1.5">
                    Rp {{ number_format($revenueSummary['total'], 0, ',', '.') }}
                </div>
            </div>
            <div class="pt-3 mt-3 border-t border-slate-100 space-y-1.5 text-[11px]">
                <div class="flex items-center justify-between text-slate-600">
                    <span>DP Masuk ({{ $revenueSummary['dp_count'] }})</span>
                    <span class="font-bold text-slate-900">Rp {{ number_format($revenueSummary['dp_total'], 0, ',', '.') }}</span>
                </div>
                <div class="flex items-center justify-between text-slate-600">
                    <span>Pelunasan / Lunas ({{ $revenueSummary['pelunasan_count'] }})</span>
                    <span class="font-bold text-slate-900">Rp {{ number_format($revenueSummary['pelunasan_total'], 0, ',', '.') }}</span>
                </div>
                <div class="flex items-center justify-between text-slate-500 pt-1 border-t border-slate-100/80">
                    <span>Paket: <strong class="text-teal-700">Rp {{ number_format($revenueSummary['paket_total'], 0, ',', '.') }}</strong></span>
                    <span>Armada: <strong class="text-slate-800">Rp {{ number_format($revenueSummary['armada_total'], 0, ',', '.') }}</strong></span>
                </div>
            </div>
        </div>

        {{-- CARD 2: Ringkasan Reservasi & Peserta (Pax) --}}
        <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="text-[11px] font-extrabold text-slate-400 tracking-wider uppercase">Reservasi &amp; Peserta</span>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">
                        {{ number_format($bookingSummary['total_bookings'], 0, ',', '.') }} Reservasi
                    </span>
                </div>
                <div class="text-2xl sm:text-[26px] font-black text-slate-900 tracking-tight my-1.5">
                    {{ number_format($bookingSummary['total_pax'], 0, ',', '.') }} <span class="text-sm font-semibold text-slate-500">Pax Aktif</span>
                </div>
            </div>
            <div class="pt-3 mt-3 border-t border-slate-100 space-y-1.5 text-[11px]">
                <div class="flex items-center justify-between text-slate-600">
                    <span>Sharing Trip</span>
                    <span class="font-bold text-slate-900">{{ $bookingSummary['sharing']['bookings'] }} res · {{ $bookingSummary['sharing']['pax'] }} pax</span>
                </div>
                <div class="flex items-center justify-between text-slate-600">
                    <span>Private Trip</span>
                    <span class="font-bold text-indigo-700">{{ $bookingSummary['private']['bookings'] }} res · {{ $bookingSummary['private']['pax'] }} pax</span>
                </div>
                <div class="flex items-center justify-between text-slate-600">
                    <span>Sewa Armada</span>
                    <span class="font-bold text-slate-900">{{ $bookingSummary['armada']['bookings'] }} res · {{ $bookingSummary['armada']['pax'] }} pax</span>
                </div>
            </div>
        </div>

        {{-- CARD 3: Paket Wisata Terlaris --}}
        <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="text-[11px] font-extrabold text-slate-400 tracking-wider uppercase">Paket Wisata Terlaris</span>
                    @if ($topPackage)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-teal-800 text-white">
                            TOP 1
                        </span>
                    @else
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500">
                            Kosong
                        </span>
                    @endif
                </div>

                @if ($topPackage)
                    <div class="text-base font-extrabold text-slate-900 truncate my-1" title="{{ $topPackage['name'] }}">
                        {{ $topPackage['name'] }}
                    </div>
                    <div class="text-xs text-slate-600">
                        <strong class="text-slate-900 font-bold">{{ number_format($topPackage['total_pax'], 0, ',', '.') }} Pax</strong>
                        ({{ $topPackage['total_bookings'] }} Reservasi)
                    </div>
                    <div class="text-[11px] text-slate-500 mt-0.5">
                        Transaksi Masuk: <strong class="text-teal-700">Rp {{ number_format($topPackage['paid_revenue'], 0, ',', '.') }}</strong>
                    </div>
                @else
                    <div class="text-sm font-bold text-slate-500 my-1">Belum ada pemesanan paket</div>
                    <div class="text-xs text-slate-400">0 Pax · Rp 0 pada periode ini</div>
                @endif
            </div>

            <div class="flex items-center justify-between gap-2 text-[11px] pt-3 mt-3 border-t border-slate-100">
                @if ($topPackage && $topPackage['reviews_count'] > 0)
                    <div class="flex items-center gap-1 font-bold text-slate-800">
                        <span class="text-amber-500">★</span>
                        <span>{{ number_format($topPackage['avg_rating'], 1) }}</span>
                        <span class="text-slate-400 font-normal">({{ $topPackage['reviews_count'] }} Ulasan)</span>
                    </div>
                @else
                    <span class="text-slate-400 font-medium">Belum ada ulasan</span>
                @endif
                <span class="px-2 py-0.5 rounded text-[10px] font-extrabold bg-teal-50 text-teal-800 truncate max-w-[130px]" title="{{ $topPackage['category'] ?? 'Semua Kategori' }}">
                    {{ $topPackage['category'] ?? 'Belum ada data' }}
                </span>
            </div>
        </div>

        {{-- CARD 4: Tinjauan Tindakan & Isu Operasional --}}
        <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="text-[11px] font-extrabold text-slate-400 tracking-wider uppercase">Tindak Lanjut Admin</span>
                    @if ($actionSummary['total_actions'] > 0)
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-100 text-amber-900">
                            {{ $actionSummary['total_actions'] }} Perlu Aksi
                        </span>
                    @else
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-50 text-emerald-700">
                            Semua Aman
                        </span>
                    @endif
                </div>
            </div>

            <div class="space-y-2 text-[11px] mt-1">
                <a href="{{ route('admin.trips.index') }}" class="flex items-center justify-between rounded-lg px-2 py-1.5 bg-slate-50 hover:bg-indigo-50/70 transition no-underline">
                    <span class="text-slate-700 font-medium">Private Trip Tunggu ACC</span>
                    <span class="font-extrabold {{ $actionSummary['private_pending_acc'] > 0 ? 'text-amber-700' : 'text-slate-500' }}">
                        {{ $actionSummary['private_pending_acc'] }}
                    </span>
                </a>
                <a href="{{ route('admin.reports.index') }}" class="flex items-center justify-between rounded-lg px-2 py-1.5 bg-slate-50 hover:bg-teal-50/70 transition no-underline">
                    <span class="text-slate-700 font-medium">Menunggu Bayar (DP/Lunas)</span>
                    <span class="font-extrabold {{ $actionSummary['awaiting_payment'] > 0 ? 'text-teal-700' : 'text-slate-500' }}">
                        {{ $actionSummary['awaiting_payment'] }}
                    </span>
                </a>
                <a href="{{ route('admin.refunds.index') }}" class="flex items-center justify-between rounded-lg px-2 py-1.5 bg-slate-50 hover:bg-rose-50/70 transition no-underline">
                    <span class="text-slate-700 font-medium">Refund &amp; Batal Aktif</span>
                    <span class="font-extrabold {{ $actionSummary['pending_refunds_count'] > 0 ? 'text-rose-600' : 'text-slate-500' }}">
                        {{ $actionSummary['pending_refunds_count'] }} (Rp {{ number_format($actionSummary['pending_refunds_nominal'], 0, ',', '.') }})
                    </span>
                </a>
            </div>
        </div>
    </div>

    {{-- MONITOR KEBERANGKATAN & OPERASIONAL HARIAN (HARI INI & BESOK / H-1) --}}
    @php
        $dm = $departureMonitor;
        $todayStr = $dm['today_date'];
        $tomorrowStr = $dm['tomorrow_date'];
    @endphp
    @if ($dm['total_items'] > 0)
        <div class="rounded-2xl border border-slate-200 bg-white shadow-2xs overflow-hidden">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-5 py-4 border-b border-slate-200 bg-white">
                <div class="flex items-center gap-3">
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-teal-700 text-white">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-900">
                            Monitor Keberangkatan Harian (Hari Ini &amp; Besok H-1)
                        </h2>
                        <p class="text-xs text-slate-600 mt-0.5">
                            Hari Ini ({{ \Carbon\Carbon::parse($todayStr)->translatedFormat('d M Y') }}): <strong>{{ $dm['today_count'] }} jadwal ({{ $dm['today_pax'] }} pax)</strong>
                            · Besok H-1 ({{ \Carbon\Carbon::parse($tomorrowStr)->translatedFormat('d M Y') }}): <strong>{{ $dm['tomorrow_count'] }} jadwal ({{ $dm['tomorrow_pax'] }} pax)</strong>
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <a href="{{ route('admin.manifest.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-teal-700 text-white hover:bg-teal-800 transition no-underline">
                        Cek Manifes
                    </a>
                    <a href="{{ route('admin.trips.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold border border-slate-300 text-slate-700 bg-white hover:bg-slate-50 transition no-underline">
                        Jadwal Trip
                    </a>
                </div>
            </div>

            <div class="p-5 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 bg-slate-50/70">
                {{-- Sharing Trips (Hari Ini & Besok) --}}
                @foreach ($dm['trips'] as $ht)
                    @php
                        $isToday = $ht->departure_date?->toDateString() === $todayStr;
                        $htPax = $ht->bookings->whereNotIn('booking_status', ['cancelled', 'canceled', 'refunded'])->sum('pax') ?: $ht->booked_seats;
                        $hasDriver = !empty($ht->driver_name);
                        $hasVehicle = $ht->vehicleUnit !== null;
                        $depTime = $ht->departure_time ? substr((string) $ht->departure_time, 0, 5) . ' WIB' : 'Waktu fleksibel';
                    @endphp
                    <div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-col gap-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5 mb-1">
                                    <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold uppercase {{ $isToday ? 'bg-teal-700 text-white' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $isToday ? 'Hari Ini' : 'Besok (H-1)' }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold uppercase bg-teal-50 text-teal-800">Sharing Trip</span>
                                </div>
                                <div class="font-extrabold text-sm text-slate-900 truncate">{{ $ht->package->name ?? $ht->batch_name }}</div>
                                <div class="text-[11px] text-slate-500">{{ $ht->batch_name }} · {{ $depTime }}</div>
                            </div>
                            <div class="text-right shrink-0">
                                <div class="font-black text-base text-slate-900">{{ $htPax }}</div>
                                <div class="text-[10px] font-semibold text-slate-500">Pax</div>
                            </div>
                        </div>
                        <div class="text-[11px] space-y-1 text-slate-600 border-t border-slate-100 pt-2">
                            <div>Driver: <strong class="{{ $hasDriver ? 'text-slate-800' : 'text-rose-600' }}">{{ $hasDriver ? $ht->driver_name : 'Belum ditugaskan' }}</strong></div>
                            <div>Armada: <strong class="{{ $hasVehicle ? 'text-slate-800' : 'text-rose-600' }}">{{ $hasVehicle ? $ht->vehicleUnit->plate_number : 'Belum ditentukan' }}</strong></div>
                        </div>
                        <a href="{{ route('admin.trips.index', ['trip_id' => $ht->id, 'month' => $ht->departure_date?->format('Y-m')]) }}"
                           class="mt-auto text-center text-xs font-bold py-2 px-3 rounded-lg border border-teal-700 text-teal-700 hover:bg-teal-700 hover:text-white transition no-underline">
                            Detail Sharing Trip &rarr;
                        </a>
                    </div>
                @endforeach

                {{-- Private Trips (ACC) Hari Ini & Besok --}}
                @foreach ($dm['private_bookings'] as $pb)
                    @php $isToday = $pb->private_departure_date?->toDateString() === $todayStr; @endphp
                    <div class="bg-white rounded-xl border border-indigo-200/80 p-4 flex flex-col gap-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5 mb-1">
                                    <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold uppercase {{ $isToday ? 'bg-teal-700 text-white' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $isToday ? 'Hari Ini' : 'Besok (H-1)' }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold uppercase bg-indigo-100 text-indigo-800">Private Trip (ACC)</span>
                                </div>
                                <div class="font-extrabold text-sm text-slate-900 truncate">{{ $pb->package->name ?? 'Private Trip' }}</div>
                                <div class="text-[11px] text-slate-500">#{{ $pb->booking_code }} · {{ $pb->customer_name }}</div>
                            </div>
                            <div class="text-right shrink-0">
                                <div class="font-black text-base text-slate-900">{{ $pb->pax }}</div>
                                <div class="text-[10px] font-semibold text-slate-500">Pax</div>
                            </div>
                        </div>
                        <div class="text-[11px] space-y-1 text-slate-600 border-t border-slate-100 pt-2">
                            <div>Jemput: <strong class="text-slate-800">{{ $pb->pickup_location ?: '-' }}</strong></div>
                            <div>Layanan: <strong class="text-slate-800">{{ $pb->include_tour_guide ? 'Driver + Tour Guide' : 'Include Driver' }}</strong></div>
                        </div>
                        <a href="{{ route('admin.trips.index', ['private_booking_id' => $pb->id, 'month' => $pb->private_departure_date?->format('Y-m'), 'tab' => 'detail']) }}"
                           class="mt-auto text-center text-xs font-bold py-2 px-3 rounded-lg border border-indigo-600 text-indigo-700 hover:bg-indigo-700 hover:text-white transition no-underline">
                            Detail Private Trip &rarr;
                        </a>
                    </div>
                @endforeach

                {{-- Sewa Armada Hari Ini & Besok --}}
                @foreach ($dm['rental_bookings'] as $rb)
                    @php $isToday = $rb->rental_date?->toDateString() === $todayStr; @endphp
                    <div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-col gap-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5 mb-1">
                                    <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold uppercase {{ $isToday ? 'bg-teal-700 text-white' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $isToday ? 'Hari Ini' : 'Besok (H-1)' }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold uppercase bg-slate-800 text-white">Sewa Armada</span>
                                </div>
                                <div class="font-extrabold text-sm text-slate-900 truncate">{{ $rb->vehicle?->name ?? $rb->selected_armada ?? 'Sewa Armada' }}</div>
                                <div class="text-[11px] text-slate-500">#{{ $rb->booking_code }} · {{ $rb->customer_name }}</div>
                            </div>
                            <div class="text-right shrink-0">
                                <div class="font-black text-base text-slate-900">{{ $rb->pax }}</div>
                                <div class="text-[10px] font-semibold text-slate-500">Pax</div>
                            </div>
                        </div>
                        <div class="text-[11px] space-y-1 text-slate-600 border-t border-slate-100 pt-2">
                            <div>Plat Unit: <strong class="{{ $rb->vehicleUnit ? 'text-slate-800' : 'text-rose-600' }}">{{ $rb->vehicleUnit?->plate_number ?? 'Belum ditentukan' }}</strong></div>
                            <div>Jemput: <strong class="text-slate-800">{{ $rb->pickup_location ?: '-' }}</strong></div>
                        </div>
                        <a href="{{ route('admin.bookings.show', $rb) }}"
                           class="mt-auto text-center text-xs font-bold py-2 px-3 rounded-lg border border-slate-700 text-slate-700 hover:bg-slate-800 hover:text-white transition no-underline">
                            Lihat Detail Booking &rarr;
                        </a>
                    </div>
                @endforeach
            </div>

            @if ($dm['h1_bookings']->count() > 0)
                <div class="px-5 py-3.5 bg-white border-t border-slate-200">
                    <details class="group">
                        <summary class="cursor-pointer text-xs font-bold text-teal-700 hover:text-teal-800 flex items-center gap-1.5 select-none">
                            <svg class="w-3.5 h-3.5 transition-transform group-open:rotate-90" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                            Lihat {{ $dm['h1_bookings']->count() }} pemesan keberangkatan besok (H-1) &amp; kirim pengingat WA
                        </summary>
                        <div class="mt-3 overflow-x-auto rounded-xl border border-slate-200 bg-white">
                            <table class="w-full text-xs">
                                <thead>
                                    <tr class="bg-slate-100 text-[10px] font-extrabold text-slate-700 uppercase tracking-wider border-b border-slate-200">
                                        <th class="py-2.5 px-4 text-left">Customer</th>
                                        <th class="py-2.5 px-4 text-left">Layanan</th>
                                        <th class="py-2.5 px-4 text-center">Pax</th>
                                        <th class="py-2.5 px-4 text-left">Status Bayar</th>
                                        <th class="py-2.5 px-4 text-center">Pengingat WA</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200">
                                    @foreach ($dm['h1_bookings'] as $hb)
                                        @php
                                            $rawPhone = preg_replace('/\D+/', '', (string) ($hb->customer_phone ?? ''));
                                            $waPhone = str_starts_with($rawPhone, '0') ? '62' . substr($rawPhone, 1) : $rawPhone;
                                            $serviceLabel = $hb->package?->name ?? $hb->trip?->package?->name ?? $hb->vehicle?->name ?? $hb->selected_armada ?? 'Layanan Tour';
                                            $waText = "Halo Kak {$hb->customer_name}, pengingat perjalanan dari D'Java Tour & Travel untuk {$serviceLabel} (Booking #{$hb->booking_code}) yang dijadwalkan berangkat BESOK. Sampai jumpa!";
                                            $waUrl = $waPhone !== '' ? 'https://wa.me/' . $waPhone . '?text=' . rawurlencode($waText) : null;
                                        @endphp
                                        <tr class="hover:bg-slate-50">
                                            <td class="py-2.5 px-4">
                                                <div class="font-bold text-slate-900">{{ $hb->customer_name }}</div>
                                                <div class="text-[10px] text-slate-500">#{{ $hb->booking_code }} · {{ $hb->customer_phone ?: '-' }}</div>
                                            </td>
                                            <td class="py-2.5 px-4 text-slate-700">
                                                <span class="font-semibold">{{ $serviceLabel }}</span>
                                                <span class="block text-[10px] text-slate-400">{{ $hb->trip_type_label }}</span>
                                            </td>
                                            <td class="py-2.5 px-4 text-center font-bold text-slate-900">{{ $hb->pax }}</td>
                                            <td class="py-2.5 px-4">
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $hb->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                                    {{ $hb->payment_status }}
                                                </span>
                                            </td>
                                            <td class="py-2.5 px-4 text-center">
                                                @if ($waUrl)
                                                    <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-bold bg-green-600 text-white hover:bg-green-700 transition no-underline">
                                                        WA Pengingat
                                                    </a>
                                                @else
                                                    <span class="text-slate-400">-</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </details>
                </div>
            @endif
        </div>
    @else
        <div class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-teal-50 text-teal-700">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
                <div>
                    <h3 class="text-xs font-bold text-slate-900 flex items-center gap-2">
                        <span>Monitor Keberangkatan H-1</span>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800">Operasional Terkendali</span>
                    </h3>
                    <p class="text-[11px] text-slate-500 mt-0.5">
                        Tidak ada keberangkatan Sharing Trip, Private Trip (ACC), maupun Sewa Armada untuk Hari Ini ({{ \Carbon\Carbon::parse($todayStr)->translatedFormat('d M Y') }}) dan Besok ({{ \Carbon\Carbon::parse($tomorrowStr)->translatedFormat('d M Y') }}).
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('admin.trips.index') }}" class="text-xs font-bold text-teal-700 hover:text-teal-900 px-3.5 py-2 rounded-xl border border-teal-200 bg-teal-50/50 hover:bg-teal-100 transition no-underline">
                    Lihat Jadwal Trip &rarr;
                </a>
            </div>
        </div>
    @endif

    {{-- MIDDLE ROW: TREN BULANAN & PERFORMA KATEGORI + RINGKASAN EKOSISTEM --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        {{-- LEFT: Tren Penjualan & Reservasi Bulanan --}}
        <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200/90 p-6 shadow-2xs flex flex-col justify-between">
            <div>
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3 mb-4">
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900 tracking-tight">
                            Tren Penjualan &amp; Reservasi Bulanan
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Akumulasi peserta (Pax) &amp; omzet 6 bulan terakhir berdasarkan kategori layanan aktif di database.
                        </p>
                    </div>

                    @if ($peakMonth && $peakMonth['pax'] > 0)
                        <div class="shrink-0 rounded-xl border border-teal-200 bg-teal-50/70 px-3 py-1.5 text-right">
                            <div class="text-[10px] font-extrabold uppercase tracking-wider text-teal-800">Puncak Semester: {{ $peakMonth['label'] }}</div>
                            <div class="text-xs font-black text-slate-900">Rp {{ number_format($peakMonth['revenue'], 0, ',', '.') }} · {{ $peakMonth['pax'] }} Pax</div>
                        </div>
                    @endif
                </div>

                {{-- Dynamic Legend --}}
                <div class="flex items-center gap-x-4 gap-y-1.5 text-[11px] flex-wrap mb-4">
                    @foreach ($trendSeries as $s)
                        <span class="inline-flex items-center gap-1.5 font-semibold text-slate-700">
                            <span class="w-2.5 h-2.5 rounded-sm {{ $s['dot_class'] }}"></span>
                            {{ $s['label'] }}
                        </span>
                    @endforeach
                </div>

                {{-- Bar Chart Real-Time --}}
                @php
                    $maxMonthlyPax = max(1, (int) $monthlyTrends->max('pax'));
                    $hasAnyTrendData = $monthlyTrends->sum('pax') > 0;
                @endphp
                <div class="relative w-full h-56 bg-gradient-to-b from-slate-50/60 to-white rounded-xl border border-slate-100 px-4 pt-8 pb-4 flex items-end justify-between gap-3 sm:gap-5">
                    @foreach ($monthlyTrends as $item)
                        @php
                            $isPeak = ($peakMonth && $peakMonth['label'] === $item['label'] && $item['pax'] > 0);
                        @endphp
                        <div class="flex-1 flex flex-col items-center gap-2 relative h-full justify-end">
                            <div class="text-[10px] font-bold text-slate-500">
                                {{ $item['pax'] > 0 ? $item['pax'] . ' Pax' : '0' }}
                            </div>
                            <div class="w-full max-w-[44px] flex items-end gap-1 h-32" title="{{ $item['label'] }}: {{ $item['pax'] }} Pax, Omzet Masuk Rp {{ number_format($item['revenue'], 0, ',', '.') }}">
                                @foreach ($trendSeries as $s)
                                    @php
                                        $val = (int) ($item['series_pax'][$s['key']] ?? 0);
                                        $heightPct = $val > 0 ? max(10, (int) round(($val / $maxMonthlyPax) * 100)) : 4;
                                    @endphp
                                    <div class="flex-1 {{ $val > 0 ? $s['bar_class'] : 'bg-slate-200' }} rounded-t transition-all" style="height: {{ $heightPct }}%"></div>
                                @endforeach
                            </div>
                            <span class="text-[11px] font-bold {{ $item['is_current'] ? 'text-teal-800 font-extrabold' : 'text-slate-500' }}">
                                {{ $item['label'] }}
                            </span>
                            @if ($isPeak)
                                <span class="text-[9px] font-extrabold uppercase tracking-wider text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded">Peak</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="mt-4 pt-3 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between text-xs text-slate-500 gap-2">
                <div>
                    @if ($hasAnyTrendData)
                        Total 6 bulan terakhir: <strong class="text-slate-800">{{ number_format($monthlyTrends->sum('pax'), 0, ',', '.') }} Pax</strong> · Pendapatan Masuk <strong class="text-slate-800">Rp {{ number_format($monthlyTrends->sum('revenue'), 0, ',', '.') }}</strong>.
                    @else
                        Belum ada data reservasi dalam 6 bulan terakhir.
                    @endif
                </div>
                <a href="{{ route('admin.reports.index') }}" class="font-bold text-teal-700 hover:text-teal-900 whitespace-nowrap no-underline">
                    Laporan Keuangan &rarr;
                </a>
            </div>
        </div>

        {{-- RIGHT: Performa Kategori Wisata & Ringkasan Ekosistem --}}
        <div class="lg:col-span-4 flex flex-col gap-4">
            <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs">
                <div class="flex items-center justify-between mb-1">
                    <h3 class="text-sm font-extrabold text-slate-900">Performa Kategori Layanan</h3>
                    <span class="text-[10px] font-bold text-teal-700 bg-teal-50 px-2 py-0.5 rounded-full">{{ $periodLabel }}</span>
                </div>
                <p class="text-[11px] text-slate-500 mb-3">Distribusi jumlah peserta (Pax) berdasarkan kategori paket &amp; sewa armada.</p>

                <div class="h-3 w-full bg-slate-100 rounded-full flex overflow-hidden mb-4 shadow-inner">
                    @if ($totalCategoryPax > 0)
                        @foreach ($categoryBreakdown as $cat)
                            @if ($cat['percent'] > 0)
                                <div class="{{ $cat['bar_class'] }} h-full" style="width: {{ $cat['percent'] }}%" title="{{ $cat['label'] }} ({{ $cat['percent'] }}%)"></div>
                            @endif
                        @endforeach
                    @endif
                </div>

                <div class="space-y-2 text-xs">
                    @foreach ($categoryBreakdown as $cat)
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-2.5 h-2.5 rounded-full shrink-0 {{ $cat['dot_class'] }}"></span>
                                <span class="font-medium text-slate-700 truncate">{{ $cat['label'] }}</span>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <strong class="text-slate-900">{{ number_format($cat['pax'], 0, ',', '.') }} Pax</strong>
                                <span class="text-slate-400 font-bold w-8 text-right">{{ $cat['percent'] }}%</span>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                    <span class="text-slate-500">Ulasan Pelanggan:</span>
                    @if ($reviewSummary['count'] > 0)
                        <span class="flex items-center gap-1 font-extrabold text-slate-800">
                            <span class="text-amber-500">★</span> {{ number_format($reviewSummary['average'], 1) }} / 5.0
                            <span class="font-normal text-slate-400">({{ $reviewSummary['count'] }})</span>
                        </span>
                    @else
                        <span class="text-slate-400 font-semibold">Belum ada ulasan</span>
                    @endif
                </div>
            </div>

            {{-- Ringkasan Ekosistem Modul Terhubung --}}
            <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs">
                <h4 class="text-xs font-extrabold text-slate-900 uppercase tracking-wider mb-3">Ringkasan Modul Terhubung</h4>
                <div class="grid grid-cols-2 gap-2.5 text-xs">
                    <a href="{{ route('admin.customers.index') }}" class="rounded-xl bg-slate-50 p-3 hover:bg-teal-50/60 transition no-underline">
                        <div class="text-[10px] font-bold uppercase text-slate-400">Akun Customer</div>
                        <div class="text-sm font-extrabold text-slate-900 mt-0.5">{{ $ecosystemSummary['customers_active'] }} / {{ $ecosystemSummary['customers_total'] }}</div>
                        <div class="text-[10px] text-slate-500">{{ $ecosystemSummary['customers_blacklisted'] }} blacklist</div>
                    </a>
                    <a href="{{ route('admin.units.index') }}" class="rounded-xl bg-slate-50 p-3 hover:bg-teal-50/60 transition no-underline">
                        <div class="text-[10px] font-bold uppercase text-slate-400">Unit Armada</div>
                        <div class="text-sm font-extrabold text-slate-900 mt-0.5">{{ $ecosystemSummary['units_on_duty'] }} Bertugas</div>
                        <div class="text-[10px] text-slate-500">{{ $ecosystemSummary['units_standby'] }} unit standby</div>
                    </a>
                    <a href="{{ route('admin.manifest.index') }}" class="rounded-xl bg-slate-50 p-3 hover:bg-teal-50/60 transition no-underline">
                        <div class="text-[10px] font-bold uppercase text-slate-400">Manifes Check-In</div>
                        <div class="text-sm font-extrabold text-slate-900 mt-0.5">{{ $ecosystemSummary['checked_in_count'] }} Reservasi</div>
                        <div class="text-[10px] text-slate-500">Sudah check-in</div>
                    </a>
                    <a href="{{ route('admin.reviews.index') }}" class="rounded-xl bg-slate-50 p-3 hover:bg-teal-50/60 transition no-underline">
                        <div class="text-[10px] font-bold uppercase text-slate-400">Moderasi Ulasan</div>
                        <div class="text-sm font-extrabold text-slate-900 mt-0.5">{{ $ecosystemSummary['published_reviews'] }} Tayang</div>
                        <div class="text-[10px] text-slate-500">{{ $ecosystemSummary['pending_reviews'] }} menunggu review</div>
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- BOTTOM ROW: FEED BOOKING TERBARU & PERINGATAN KUOTA --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden flex flex-col justify-between">
            <div>
                <div class="p-5 border-b border-slate-100 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                        <h3 class="text-sm font-extrabold text-slate-900">Reservasi Terbaru</h3>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-slate-100 text-slate-700">
                            {{ $totalFilteredBookings }} Data ({{ $periodLabel }})
                        </span>
                    </div>
                    <a href="{{ route('admin.bookings.index') }}" class="text-xs font-bold text-teal-700 hover:text-teal-900 no-underline">
                        Semua Transaksi &rarr;
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 text-[10px] font-extrabold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                                <th class="py-3 px-4">Kode</th>
                                <th class="py-3 px-4">Customer</th>
                                <th class="py-3 px-4">Layanan</th>
                                <th class="py-3 px-4">Jadwal</th>
                                <th class="py-3 px-4 text-center">Pax</th>
                                <th class="py-3 px-4 text-right">Total</th>
                                <th class="py-3 px-4">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            @forelse ($latestBookings as $b)
                                @php
                                    $serviceTitle = $b->package?->name ?? $b->vehicle?->name ?? $b->selected_armada ?? 'Layanan Tour';
                                    $depDate = $b->travel_departure_date?->translatedFormat('d M Y') ?? 'Fleksibel';
                                @endphp
                                <tr class="hover:bg-slate-50/80 transition">
                                    <td class="py-3 px-4 font-extrabold text-teal-700 whitespace-nowrap">
                                        <a href="{{ route('admin.bookings.show', $b) }}" class="hover:underline no-underline text-teal-700">#{{ $b->booking_code }}</a>
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="font-bold text-slate-900">{{ $b->customer_name }}</div>
                                        <div class="text-[11px] text-slate-400">{{ $b->customer_phone ?: $b->customer_email }}</div>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="font-semibold text-slate-800 line-clamp-1">{{ $serviceTitle }}</span>
                                        <span class="text-[10px] font-bold text-slate-500">{{ $b->trip_type_label }}</span>
                                    </td>
                                    <td class="py-3 px-4 text-slate-600 whitespace-nowrap">{{ $depDate }}</td>
                                    <td class="py-3 px-4 text-center font-bold text-slate-700">{{ $b->pax }}</td>
                                    <td class="py-3 px-4 text-right font-extrabold text-slate-900 whitespace-nowrap">
                                        Rp {{ number_format($b->total_price, 0, ',', '.') }}
                                    </td>
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        <div class="text-[10px] font-bold uppercase text-slate-500">Bayar: {{ $b->payment_status }}</div>
                                        @if ($b->isPrivateTrip() && ! in_array($b->booking_status, ['cancelled', 'canceled', 'refunded'], true))
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold {{ $b->isPrivateScheduleApproved() ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800' }}">
                                                {{ $b->isPrivateScheduleApproved() ? 'Jadwal ACC' : 'Tunggu ACC' }}
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700">
                                                {{ ucfirst($b->booking_status) }}
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-8 text-center text-slate-400">Belum ada reservasi pada periode {{ strtolower($periodLabel) }}.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="p-4 border-t border-slate-100 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center justify-between text-xs text-slate-500 gap-2">
                <div>Menampilkan {{ $latestBookings->count() }} dari {{ $totalFilteredBookings }} reservasi ({{ $periodLabel }})</div>
                <a href="{{ route('admin.reports.index') }}" class="font-extrabold text-teal-700 hover:text-teal-900 no-underline">
                    Laporan Transaksi Lengkap &rarr;
                </a>
            </div>
        </div>

        {{-- RIGHT: Peringatan Kuota Trip Mendatang --}}
        <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-1">
                    <h3 class="text-sm font-extrabold text-slate-900">Okupansi Jadwal Mendatang</h3>
                    <span class="text-[10px] font-bold text-slate-400">Sharing Trip</span>
                </div>
                <p class="text-[11px] text-slate-500 mb-4">Kapasitas kursi batch trip aktif yang akan berangkat</p>

                <div class="space-y-3.5">
                    @forelse ($warningTrips as $wt)
                        @php
                            $percentage = $wt->percentage_booked;
                            $isUrgent = $percentage >= 85;
                        @endphp
                        <div class="p-3.5 rounded-xl border border-slate-100 bg-slate-50/70">
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <span class="font-bold text-xs text-slate-900 truncate">{{ $wt->package->name ?? $wt->batch_name }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $isUrgent ? 'bg-rose-100 text-rose-700' : 'bg-teal-100 text-teal-800' }}">
                                    {{ $percentage }}%
                                </span>
                            </div>

                            <div class="text-[11px] text-slate-500 mb-2 flex items-center justify-between">
                                <span>{{ $wt->departure_date->translatedFormat('d M Y') }}</span>
                                <span class="font-bold text-slate-700">{{ $wt->booked_seats }} / {{ $wt->quota }} Pax</span>
                            </div>

                            <div class="h-2 w-full bg-slate-200 rounded-full overflow-hidden mb-2">
                                <div class="h-full {{ $isUrgent ? 'bg-rose-500' : 'bg-teal-600' }} rounded-full" style="width: {{ $percentage }}%"></div>
                            </div>

                            <div class="flex items-center justify-between text-[11px]">
                                <span class="{{ $isUrgent ? 'text-rose-600 font-bold' : 'text-slate-600' }}">
                                    Sisa {{ $wt->remaining_seats }} kursi
                                </span>
                                <form action="{{ route('admin.trips.quick-add-batch') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="trip_id" value="{{ $wt->id }}">
                                    <button type="submit" class="font-extrabold text-teal-700 hover:text-teal-900 hover:underline cursor-pointer">
                                        + Buka Batch Baru
                                    </button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="text-xs text-slate-400 py-6 text-center">Belum ada jadwal Sharing Trip mendatang.</div>
                    @endforelse
                </div>
            </div>

            <a
                href="{{ route('admin.trips.index') }}"
                class="mt-4 w-full py-2.5 px-3 rounded-xl border border-dashed border-teal-600/50 bg-teal-50/50 text-teal-800 text-xs font-bold text-center hover:bg-teal-100/60 transition block no-underline"
            >
                Kelola Jadwal &amp; Detail Trip &rarr;
            </a>
        </div>
    </div>

</div>
@endsection
