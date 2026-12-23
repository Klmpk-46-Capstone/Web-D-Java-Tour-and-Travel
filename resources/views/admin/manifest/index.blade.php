@extends('layouts.admin')

@section('title', 'Manifes Penumpang')

@section('content')
@php
    $inputCls = 'w-full text-xs sm:text-sm bg-white border border-slate-200 rounded-xl px-3 py-2.5 text-slate-800 focus:outline-none focus:border-teal-600 focus:ring-2 focus:ring-teal-600/15 transition';
    $labelCls = 'block text-[10px] font-extrabold uppercase tracking-wider text-slate-400 mb-1.5';
    $payTone = [
        'paid'    => ['Lunas', 'bg-emerald-50 text-emerald-700 ring-emerald-600/20'],
        'partial' => ['Bayar DP', 'bg-amber-50 text-amber-700 ring-amber-600/20'],
        'pending' => ['Menunggu Bayar', 'bg-slate-100 text-slate-600 ring-slate-500/20'],
        'unpaid'  => ['Menunggu Bayar', 'bg-slate-100 text-slate-600 ring-slate-500/20'],
    ];
    $filters = [
        'all' => 'Semua',
        'checked_in' => 'Sudah Hadir',
        'not_checked_in' => 'Belum Hadir',
        'dp' => 'Bayar DP',
        'unpaid' => 'Belum Bayar',
    ];
    $tripCode = $selectedTrip ? 'TRIP-' . $selectedTrip->departure_date->format('Ymd') . '-' . str_pad($selectedTrip->id, 2, '0', STR_PAD_LEFT) : null;
    $isSharing = $category === 'sharing';
    $hasContext = $isSharing ? (bool) $selectedTrip : (bool) $selectedBooking;
    $queryBase = array_filter([
        'category' => $isSharing ? null : $category,
        'trip_id' => $isSharing ? $selectedTrip?->id : null,
        'booking_id' => $isSharing ? null : $selectedBooking?->id,
        'period' => $isSharing || $period === 'all' ? null : $period,
        'q' => $search ?: null,
    ]);
    $categoryMeta = [
        'sharing' => ['Sharing Trip', 'Paket wisata berkelompok per jadwal'],
        'private' => ['Private Trip', 'Perjalanan eksklusif per pemesan'],
        'armada' => ['Sewa Armada', 'Rental kendaraan per order'],
    ];
    $dateOf = fn ($b) => $b->travel_departure_date?->translatedFormat('d M Y') ?? 'Tanggal belum diisi';
    $orderTitle = fn ($b) => $b->package?->name ?? $b->vehicle?->name ?? $b->selected_armada ?? 'Layanan';
@endphp

<style>
    .print-only { display: none; }
    @media print {
        .print-only { display: block !important; margin-bottom: 12px; }
        header, aside, .no-print { display: none !important; }
        main { padding: 0 !important; overflow: visible !important; }
        body { background: #fff !important; }
    }
</style>

<div class="space-y-6" data-live-region>

    {{-- HEADER --}}
    <div class="flex flex-col xl:flex-row xl:items-end xl:justify-between gap-4">
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2 text-[11px] font-bold tracking-wider text-slate-400 uppercase mb-1">
                @if (auth()->user()->isSuperAdmin())
                    <a href="{{ route('admin.trips.index') }}" class="hover:text-teal-700">Jadwal Operasional</a>
                @else
                    <a href="{{ route('admin.dashboard') }}" class="hover:text-teal-700">Operasional</a>
                @endif
                <span>/</span>
                @if ($tripCode)<span>{{ $tripCode }}</span><span>/</span>@endif
                <span class="text-teal-700">Manifes Penumpang</span>
            </div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Manifes Penumpang &amp; Verifikasi Check-in</h1>
            <p class="text-xs text-slate-500 mt-1 max-w-2xl">Verifikasi kehadiran penumpang, status pembayaran, dan titik penjemputan sebelum armada berangkat.</p>
        </div>

        <div class="no-print flex flex-col sm:flex-row sm:items-center gap-2.5 shrink-0">
            @if ($isSharing)
            @php
                $todayStart = now()->startOfDay();
                $upcomingTrips = $trips->filter(fn ($t) => $t->departure_date->gte($todayStart));
                $pastTrips = $trips->filter(fn ($t) => $t->departure_date->lt($todayStart))->sortByDesc('departure_date');
            @endphp
            <form action="{{ route('admin.manifest.index') }}" method="GET" class="relative w-full sm:w-80">
                <label for="trip_select" class="sr-only">Pilih jadwal trip</label>
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-teal-700">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                </span>
                <select id="trip_select" name="trip_id" onchange="this.form.submit()" @disabled($trips->isEmpty()) class="w-full appearance-none truncate rounded-xl border border-slate-200 bg-white pl-9 pr-9 py-2.5 text-xs font-bold text-slate-800 shadow-2xs transition hover:border-slate-300 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/15 cursor-pointer disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-400">
                    @if ($trips->isEmpty())
                        <option value="">Belum ada jadwal trip aktif</option>
                    @endif
                    @if ($upcomingTrips->isNotEmpty())
                        <optgroup label="Akan Datang ({{ $upcomingTrips->count() }})">
                            @foreach ($upcomingTrips as $tr)
                                <option value="{{ $tr->id }}" @selected($selectedTrip && $selectedTrip->id === $tr->id)>{{ $tr->manifest_schedule_label }}</option>
                            @endforeach
                        </optgroup>
                    @endif
                    @if ($pastTrips->isNotEmpty())
                        <optgroup label="Sudah Lewat ({{ $pastTrips->count() }})">
                            @foreach ($pastTrips as $tr)
                                <option value="{{ $tr->id }}" @selected($selectedTrip && $selectedTrip->id === $tr->id)>{{ $tr->manifest_schedule_label }}</option>
                            @endforeach
                        </optgroup>
                    @endif
                </select>
                <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </span>
            </form>
            @else
            @php
                $todayStart = now()->startOfDay();
                $dateOfOpt = fn ($b) => $b->travel_departure_date;
                $upcomingOrders = $orderOptions->filter(fn ($b) => ! $dateOfOpt($b) || $dateOfOpt($b)->gte($todayStart));
                $pastOrders = $orderOptions->filter(fn ($b) => $dateOfOpt($b) && $dateOfOpt($b)->lt($todayStart))->sortByDesc(fn ($b) => $dateOfOpt($b));
                $optLabel = fn ($b) => ($dateOfOpt($b)?->translatedFormat('d M Y') ?? 'Tanpa tanggal') . ' · ' . \Illuminate\Support\Str::limit($b->customer_name . ' — ' . $orderTitle($b), 38) . ' (' . ($b->pax ?: 1) . ' pax)';
            @endphp
            <form action="{{ route('admin.manifest.index') }}" method="GET" class="relative w-full sm:w-96">
                <input type="hidden" name="category" value="{{ $category }}">
                <label for="order_select" class="sr-only">Pilih order {{ $categoryMeta[$category][0] }}</label>
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-teal-700">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                </span>
                <select id="order_select" name="booking_id" onchange="this.form.submit()" @disabled($orderOptions->isEmpty()) class="w-full appearance-none truncate rounded-xl border border-slate-200 bg-white pl-9 pr-9 py-2.5 text-xs font-bold text-slate-800 shadow-2xs transition hover:border-slate-300 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/15 cursor-pointer disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-400">
                    @if ($orderOptions->isEmpty())
                        <option value="">Belum ada order {{ $categoryMeta[$category][0] }}</option>
                    @endif
                    @if ($upcomingOrders->isNotEmpty())
                        <optgroup label="Akan Datang ({{ $upcomingOrders->count() }})">
                            @foreach ($upcomingOrders as $ob2)
                                <option value="{{ $ob2->id }}" @selected($selectedBooking && $selectedBooking->id === $ob2->id)>{{ $optLabel($ob2) }}</option>
                            @endforeach
                        </optgroup>
                    @endif
                    @if ($pastOrders->isNotEmpty())
                        <optgroup label="Sudah Lewat ({{ $pastOrders->count() }})">
                            @foreach ($pastOrders as $ob2)
                                <option value="{{ $ob2->id }}" @selected($selectedBooking && $selectedBooking->id === $ob2->id)>{{ $optLabel($ob2) }}</option>
                            @endforeach
                        </optgroup>
                    @endif
                </select>
                <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </span>
            </form>
            @endif
            @if ($hasContext)
                <a href="{{ route('admin.manifest.print-driver', array_filter([
                    'category' => $category,
                    'trip_id' => $isSharing ? $selectedTrip?->id : null,
                    'booking_id' => ! $isSharing ? $selectedBooking?->id : null,
                    'autoprint' => 1,
                ])) }}" target="_blank" rel="noopener"
                   class="inline-flex shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded-xl bg-teal-700 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-teal-800 no-underline">
                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4H7v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    Cetak Lembar Sopir
                </a>
            @else
                <button type="button" disabled class="disabled:cursor-not-allowed disabled:bg-slate-300 disabled:shadow-none inline-flex shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded-xl bg-teal-700 px-4 py-2.5 text-xs font-bold text-white shadow-sm">
                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4H7v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    Cetak Lembar Sopir
                </button>
            @endif
        </div>
    </div>

    {{-- TAB KATEGORI --}}
    <nav class="no-print grid grid-cols-1 sm:grid-cols-3 gap-2 rounded-2xl border border-slate-200/90 bg-white p-1.5 shadow-2xs" aria-label="Kategori manifes">
        @foreach ($categoryMeta as $key => [$catLabel, $catHint])
            <a href="{{ route('admin.manifest.index', $key === 'sharing' ? [] : ['category' => $key]) }}"
               @if ($category === $key) aria-current="page" @endif
               class="flex items-center justify-between gap-3 rounded-xl px-4 py-2.5 transition {{ $category === $key ? 'bg-teal-700 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-50' }}">
                <span class="min-w-0">
                    <span class="block truncate text-xs font-extrabold">{{ $catLabel }}</span>
                    <span class="block truncate text-[10px] {{ $category === $key ? 'text-teal-100' : 'text-slate-400' }}">{{ $catHint }}</span>
                </span>
                <span class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-extrabold {{ $category === $key ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $categoryCounts[$key] }}</span>
            </a>
        @endforeach
    </nav>

    @if (! $isSharing)
        {{-- DAFTAR ORDER (PRIVATE / SEWA ARMADA) --}}
        <section class="no-print rounded-2xl border border-slate-200/90 bg-white shadow-2xs">
            <div class="flex flex-col gap-3 border-b border-slate-100 p-4 xl:flex-row xl:items-center xl:justify-between">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900">Daftar Order {{ $categoryMeta[$category][0] }}</h2>
                    <p class="text-[11px] text-slate-400">{{ $orders->total() }} order · pilih satu order untuk melihat manifes &amp; check-in.</p>
                </div>
                <form action="{{ route('admin.manifest.index') }}" method="GET" class="flex flex-1 items-center gap-2 xl:max-w-xl">
                    <input type="hidden" name="category" value="{{ $category }}">
                    @if ($period !== 'all')<input type="hidden" name="period" value="{{ $period }}">@endif
                    <div class="relative flex-1">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </span>
                        <label for="order_q" class="sr-only">Cari order</label>
                        <input id="order_q" type="text" name="q" value="{{ $search }}" placeholder="Cari nama, kode booking, WhatsApp, paket / armada…" class="{{ $inputCls }} pl-9">
                    </div>
                    <button type="submit" class="rounded-xl bg-slate-800 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-slate-900 cursor-pointer">Cari</button>
                </form>
            </div>

            <div class="flex flex-wrap items-center gap-1.5 border-b border-slate-100 px-4 py-2.5">
                <span class="mr-1 text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Periode</span>
                @foreach (['all' => 'Semua', 'upcoming' => 'Akan Datang', 'past' => 'Sudah Lewat'] as $pKey => $pLabel)
                    <a href="{{ route('admin.manifest.index', array_filter(['category' => $category, 'period' => $pKey === 'all' ? null : $pKey, 'q' => $search ?: null])) }}"
                       class="rounded-full px-3 py-1 text-[11px] font-bold transition {{ $period === $pKey ? 'bg-teal-700 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">{{ $pLabel }}</a>
                @endforeach
            </div>

            @if ($orders->isEmpty())
                <div class="p-10 text-center text-sm text-slate-400">
                    @if ($search || $period !== 'all')
                        Tidak ada order yang cocok. <a href="{{ route('admin.manifest.index', ['category' => $category]) }}" class="font-bold text-teal-700 hover:underline">Reset pencarian</a>
                    @else
                        Belum ada order {{ $categoryMeta[$category][0] }} yang masuk.
                    @endif
                </div>
            @else
                <ul class="max-h-[340px] divide-y divide-slate-100 overflow-y-auto">
                    @foreach ($orders as $o)
                        @php
                            [$oPayLabel, $oPayCls] = $payTone[$o->payment_status] ?? ['Menunggu Bayar', 'bg-slate-100 text-slate-600 ring-slate-500/20'];
                            $isActive = $selectedBooking && $selectedBooking->id === $o->id;
                        @endphp
                        <li>
                            <a href="{{ route('admin.manifest.index', array_filter(['category' => $category, 'booking_id' => $o->id, 'period' => $period === 'all' ? null : $period, 'q' => $search ?: null, 'page' => $orders->currentPage() > 1 ? $orders->currentPage() : null])) }}"
                               @if ($isActive) aria-current="true" @endif
                               class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1.5 px-4 py-3 transition {{ $isActive ? 'bg-teal-50/70 ring-1 ring-inset ring-teal-600/25' : 'hover:bg-slate-50' }}">
                                <div class="min-w-0 flex-1 basis-56">
                                    <p class="truncate text-xs font-extrabold text-slate-900">{{ $o->customer_name }} <span class="font-mono text-[10px] font-bold text-teal-700">#{{ $o->booking_code }}</span></p>
                                    <p class="truncate text-[11px] text-slate-500">{{ $orderTitle($o) }} · {{ $o->pax ?: 1 }} pax</p>
                                </div>
                                <div class="w-32 shrink-0 text-[11px] font-bold text-slate-700">{{ $dateOf($o) }}</div>
                                <div class="flex shrink-0 flex-wrap items-center gap-1.5">
                                    @if ($o->isPrivateTrip())
                                        <span class="rounded-full px-2 py-0.5 text-[10px] font-extrabold ring-1 {{ $o->isPrivateScheduleApproved() ? 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' : 'bg-amber-50 text-amber-700 ring-amber-600/20' }}">{{ $o->isPrivateScheduleApproved() ? 'ACC' : 'Belum ACC' }}</span>
                                    @endif
                                    <span class="rounded-full px-2 py-0.5 text-[10px] font-extrabold ring-1 {{ $oPayCls }}">{{ $oPayLabel }}</span>
                                    @if ($o->is_checked_in)
                                        <span class="rounded-full bg-teal-700 px-2 py-0.5 text-[10px] font-extrabold text-white">✓ Hadir</span>
                                    @endif
                                </div>
                            </a>
                        </li>
                    @endforeach
                </ul>
                @if ($orders->hasPages())
                    <div class="border-t border-slate-100 px-4 py-2.5">{{ $orders->onEachSide(1)->links() }}</div>
                @endif
            @endif
        </section>
    @endif

    @if ($hasContext)
        @php
            $pBooking = $selectedBooking;
            $pTitle = $isSharing ? ($selectedTrip->package->name ?? $selectedTrip->batch_name) : $orderTitle($pBooking);
            $pDate = $isSharing ? $selectedTrip->departure_date->translatedFormat('d F Y') : ($pBooking->travel_departure_date?->translatedFormat('d F Y') ?? '-');
            $pVehicle = $isSharing ? ($selectedTrip->vehicle->name ?? '-') : ($pBooking->vehicle?->name ?? $pBooking->selected_armada ?? '-');
            $pPlate = $isSharing ? ($selectedTrip->vehicleUnit?->plate_number ?? '-') : ($pBooking->assigned_vehicle_unit?->plate_number ?? '-');
            $pDriver = $isSharing ? ($selectedTrip->driver_name ?: '-') : ($pBooking->driver_name ?: '-');
            $pPoint = $isSharing ? ($selectedTrip->meeting_point ?: '-') : ($pBooking->pickup_location ?: '-');
        @endphp
        <div class="print-only border-b-2 border-slate-800 pb-3 text-xs text-slate-800">
            <p class="text-base font-extrabold">Lembar Sopir — {{ $categoryMeta[$category][0] }}</p>
            <p class="font-bold">{{ $pTitle }}@unless ($isSharing) · #{{ $pBooking->booking_code }} · {{ $pBooking->customer_name }}@endunless</p>
            <p>Tanggal: {{ $pDate }} · Armada: {{ $pVehicle }} ({{ $pPlate }}) · Sopir: {{ $pDriver }} · Titik kumpul: {{ $pPoint }}</p>
            <p class="text-[10px] text-slate-500">Dicetak {{ now()->translatedFormat('d F Y H:i') }} WIB</p>
        </div>
    @endif

    @if (! $hasContext)
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center text-sm text-slate-400">
            @if ($isSharing)
                Belum ada jadwal trip aktif. {{ auth()->user()->isSuperAdmin() ? 'Buat jadwal trip terlebih dahulu pada menu Jadwal & Detail Trip.' : 'Hubungi Super Admin untuk membuat jadwal trip.' }}
            @else
                Pilih salah satu order pada daftar di atas untuk menampilkan manifes.
            @endif
        </div>
    @elseif ($isSharing)
        {{-- RINGKASAN TRIP --}}
        <section class="grid grid-cols-1 xl:grid-cols-12 gap-4">
            <div class="xl:col-span-8 rounded-2xl border border-slate-200/90 bg-white p-5 shadow-2xs">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-full bg-teal-50 px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-wider text-teal-700 ring-1 ring-teal-600/20">{{ \Illuminate\Support\Str::limit($selectedTrip->package->category ?? 'Paket Wisata', 36) }}</span>
                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-wider text-slate-600">Keberangkatan: {{ $selectedTrip->departure_date->translatedFormat('d M Y') }}</span>
                    <span class="rounded-full px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-wider ring-1 {{ $selectedTrip->status === 'full' ? 'bg-rose-50 text-rose-700 ring-rose-600/20' : 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' }}">{{ $selectedTrip->status_label }}</span>
                </div>
                <h2 class="mt-3 text-xl font-extrabold tracking-tight text-slate-900">{{ $selectedTrip->package->name ?? $selectedTrip->batch_name }}</h2>
                <p class="text-xs text-slate-500">{{ $selectedTrip->batch_name }}</p>

                <dl class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                    <div>
                        <dt class="{{ $labelCls }} !mb-1">Jadwal Operasional</dt>
                        <dd class="font-extrabold text-slate-800">
                            {{ $selectedTrip->departure_date->translatedFormat('d M') }}
                            @if ($selectedTrip->return_date) – {{ $selectedTrip->return_date->translatedFormat('d M Y') }} @else {{ $selectedTrip->departure_date->translatedFormat('Y') }} @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="{{ $labelCls }} !mb-1">Armada / Pengemudi</dt>
                        <dd class="font-extrabold text-slate-800">{{ $selectedTrip->vehicle->name ?? 'Armada belum ditentukan' }}</dd>
                        <dd class="text-slate-500">
                            Plat:
                            <span class="font-mono font-extrabold text-slate-700">{{ $selectedTrip->vehicleUnit?->plate_number ?? 'Belum dialokasikan' }}</span>
                        </dd>
                        <dd class="text-slate-400">{{ $selectedTrip->driver_name ?: 'Driver belum ditentukan' }}</dd>
                    </div>
                    <div>
                        <dt class="{{ $labelCls }} !mb-1">Titik Kumpul Utama</dt>
                        <dd class="font-extrabold text-slate-800">{{ $selectedTrip->meeting_point ?: 'Belum diinformasikan' }}</dd>
                        <dd class="text-slate-400">{{ $selectedTrip->departure_time ? 'Pukul ' . $selectedTrip->departure_time . ' tepat' : 'Jam belum ditentukan' }}</dd>
                    </div>
                </dl>
            </div>

            <div class="xl:col-span-4 grid grid-cols-2 gap-4">
                <div class="col-span-2 rounded-2xl border border-slate-200/90 bg-white p-5 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="{{ $labelCls }} !mb-0">Kapasitas Kursi Terisi</span>
                        <span class="rounded-full bg-teal-50 px-2 py-0.5 text-[10px] font-extrabold text-teal-700">{{ $summary['occupancy'] }}% Penuh</span>
                    </div>
                    <div class="mt-2 flex items-end gap-1">
                        <span class="text-3xl font-black tracking-tight text-slate-900">{{ $summary['occupied'] }}</span>
                        <span class="pb-1 text-sm font-bold text-slate-400">/ {{ $summary['quota'] }} Kursi</span>
                    </div>
                    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full bg-teal-600 transition-all" style="width: {{ $summary['occupancy'] }}%"></div>
                    </div>
                    <p class="mt-1.5 text-[11px] text-slate-400">Sisa {{ $summary['remaining'] }} kursi tersedia</p>
                </div>
                <div class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-2xs">
                    <span class="{{ $labelCls }} !mb-1">Check-in</span>
                    <div class="text-2xl font-black text-teal-700">{{ $summary['checked_in_pax'] }}</div>
                    <p class="text-[11px] text-slate-400">dari {{ $summary['total_pax'] }} pax</p>
                </div>
                <div class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-2xs">
                    <span class="{{ $labelCls }} !mb-1">Belum Hadir</span>
                    <div class="text-2xl font-black text-amber-600">{{ $summary['waiting_pax'] }}</div>
                    <p class="text-[11px] text-slate-400">{{ $summary['waiting_bookings'] }} pemesan</p>
                </div>
            </div>
        </section>
        @else
        {{-- RINGKASAN ORDER (PRIVATE / SEWA ARMADA) --}}
        @php
            $ob = $selectedBooking;
            $unit = $ob->assigned_vehicle_unit;
            $retDate = $ob->travel_return_date;
            $rentalOptionLabel = match ($ob->rental_option) {
                'with_driver' => 'Dengan Sopir',
                'lepas_kunci', 'without_driver' => 'Lepas Kunci',
                default => $ob->rental_option ? \Illuminate\Support\Str::headline($ob->rental_option) : null,
            };
        @endphp
        <section class="grid grid-cols-1 xl:grid-cols-12 gap-4">
            <div class="xl:col-span-8 rounded-2xl border border-slate-200/90 bg-white p-5 shadow-2xs">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-full bg-teal-50 px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-wider text-teal-700 ring-1 ring-teal-600/20">{{ $ob->trip_type_label }}</span>
                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-wider text-slate-600">{{ $isSharing ? '' : ($category === 'private' ? 'Berangkat' : 'Mulai sewa') }}: {{ $dateOf($ob) }}</span>
                    @if ($ob->isPrivateTrip())
                        <span class="rounded-full px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-wider ring-1 {{ $ob->isPrivateScheduleApproved() ? 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' : 'bg-amber-50 text-amber-700 ring-amber-600/20' }}">{{ $ob->private_schedule_status_label }}</span>
                    @endif
                </div>
                <h2 class="mt-3 text-xl font-extrabold tracking-tight text-slate-900">{{ $orderTitle($ob) }}</h2>
                <p class="text-xs text-slate-500">Pemesan: <strong class="text-slate-700">{{ $ob->customer_name }}</strong> · <span class="font-mono font-bold text-teal-700">#{{ $ob->booking_code }}</span></p>

                <dl class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                    <div>
                        <dt class="{{ $labelCls }} !mb-1">Jadwal</dt>
                        <dd class="font-extrabold text-slate-800">
                            {{ $ob->travel_departure_date?->translatedFormat('d M Y') ?? 'Belum diisi' }}@if ($retDate && $retDate->ne($ob->travel_departure_date)) – {{ $retDate->translatedFormat('d M Y') }}@endif
                        </dd>
                        @if ($ob->duration)<dd class="text-slate-500">Durasi {{ $ob->duration }} hari</dd>@endif
                    </div>
                    <div>
                        <dt class="{{ $labelCls }} !mb-1">Armada / Pengemudi</dt>
                        <dd class="font-extrabold text-slate-800">{{ $ob->vehicle?->name ?? $ob->selected_armada ?? 'Armada belum ditentukan' }}</dd>
                        <dd class="text-slate-500">Plat: <span class="font-mono font-extrabold text-slate-700">{{ $unit?->plate_number ?? 'Belum dialokasikan' }}</span></dd>
                        <dd class="text-slate-400">{{ $ob->driver_name ?: ($rentalOptionLabel ?? 'Driver belum ditentukan') }}</dd>
                    </div>
                    <div>
                        <dt class="{{ $labelCls }} !mb-1">Penjemputan</dt>
                        <dd class="font-extrabold text-slate-800">{{ $ob->pickup_location ?: 'Belum diinformasikan' }}</dd>
                        @if ($ob->pickup_details)<dd class="line-clamp-2 text-slate-400">{{ $ob->pickup_details }}</dd>@endif
                        @if ($ob->delivery_method)<dd class="text-slate-400">{{ \Illuminate\Support\Str::headline($ob->delivery_method) }}</dd>@endif
                    </div>
                </dl>
            </div>

            <div class="xl:col-span-4 grid grid-cols-2 gap-4">
                <div class="col-span-2 rounded-2xl border border-slate-200/90 bg-white p-5 shadow-2xs">
                    <span class="{{ $labelCls }} !mb-1">Total Tagihan</span>
                    <div class="text-2xl font-black tracking-tight text-slate-900">{{ $ob->formatted_total_price }}</div>
                    @php [$obPayLabel, $obPayCls] = $payTone[$ob->payment_status] ?? ['Menunggu Bayar', 'bg-slate-100 text-slate-600 ring-slate-500/20']; @endphp
                    <p class="mt-1.5 flex items-center gap-2 text-[11px] text-slate-400"><span class="rounded-full px-2 py-0.5 text-[10px] font-extrabold ring-1 {{ $obPayCls }}">{{ $obPayLabel }}</span> {{ $ob->pax ?: 1 }} pax</p>
                </div>
                <div class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-2xs">
                    <span class="{{ $labelCls }} !mb-1">Check-in</span>
                    <div class="text-2xl font-black text-teal-700">{{ $summary['checked_in_pax'] }}</div>
                    <p class="text-[11px] text-slate-400">dari {{ $summary['total_pax'] }} pax</p>
                </div>
                <div class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-2xs">
                    <span class="{{ $labelCls }} !mb-1">Belum Hadir</span>
                    <div class="text-2xl font-black text-amber-600">{{ $summary['waiting_pax'] }}</div>
                    <p class="text-[11px] text-slate-400">{{ $summary['waiting_bookings'] }} pemesan</p>
                </div>
            </div>
        </section>
        @endif

        @if ($hasContext)

        {{-- TOOLBAR --}}
        <section class="no-print rounded-2xl border border-slate-200/90 bg-white p-4 shadow-2xs">
            <div class="flex flex-col xl:flex-row xl:items-center gap-3">
                @if ($isSharing)
                <form action="{{ route('admin.manifest.index') }}" method="GET" class="flex flex-1 items-center gap-2">
                    <input type="hidden" name="trip_id" value="{{ $selectedTrip->id }}">
                    @if ($filter !== 'all')<input type="hidden" name="filter" value="{{ $filter }}">@endif
                    <div class="relative flex-1">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </span>
                        <label for="manifest_q" class="sr-only">Cari penumpang</label>
                        <input id="manifest_q" type="text" name="q" value="{{ $search }}" placeholder="Cari nama, kode booking, atau WhatsApp…" class="{{ $inputCls }} pl-9">
                    </div>
                    <button type="submit" class="rounded-xl bg-slate-800 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-slate-900 cursor-pointer">Cari</button>
                </form>
                @else
                <p class="flex-1 text-xs font-semibold text-slate-500">Penumpang pada order <span class="font-mono font-bold text-teal-700">#{{ $selectedBooking->booking_code }}</span></p>
                @endif

                <div class="flex flex-wrap items-center gap-2">
                    @if ($isSharing)
                    <button type="button" data-open="modalPassenger" class="inline-flex items-center gap-1.5 rounded-xl bg-teal-700 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-teal-800 cursor-pointer">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                        Tambah Penumpang
                    </button>
                    @endif
                    @php $exportQuery = $isSharing ? ['trip_id' => $selectedTrip->id] : ['booking_id' => $selectedBooking->id]; @endphp
                    <div class="relative" data-menu>
                        <button type="button" data-menu-toggle aria-haspopup="menu" aria-expanded="false" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 transition hover:border-teal-600/40 hover:text-teal-800 cursor-pointer">
                            <svg class="h-4 w-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            Ekspor Manifes
                            <svg class="h-3.5 w-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div data-menu-panel role="menu" class="hidden absolute left-0 z-30 mt-1.5 w-56 overflow-hidden rounded-xl border border-slate-200 bg-white p-1 shadow-lg">
                            <a role="menuitem" href="{{ route('admin.manifest.export', $exportQuery + ['format' => 'xlsx']) }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-xs font-bold text-slate-700 transition hover:bg-emerald-50 hover:text-emerald-800">
                                <span class="grid h-7 w-7 place-items-center rounded-md bg-emerald-100 text-[10px] font-black text-emerald-700">XLS</span>
                                <span>Excel (.xlsx)<span class="block text-[10px] font-medium text-slate-400">Rapi, siap cetak</span></span>
                            </a>
                            <a role="menuitem" href="{{ route('admin.manifest.export', $exportQuery + ['format' => 'csv']) }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-xs font-bold text-slate-700 transition hover:bg-slate-50">
                                <span class="grid h-7 w-7 place-items-center rounded-md bg-slate-100 text-[10px] font-black text-slate-600">CSV</span>
                                <span>CSV (.csv)<span class="block text-[10px] font-medium text-slate-400">Data mentah</span></span>
                            </a>
                        </div>
                    </div>
                    <button type="button" data-open="modalReminder" class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-emerald-700 cursor-pointer">
                        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12.031 2c-5.516 0-9.969 4.453-9.969 9.969 0 1.766.469 3.484 1.344 5l-1.406 5.156 5.281-1.391c1.484.813 3.141 1.234 4.75 1.234 5.516 0 9.969-4.453 9.969-9.969s-4.453-9.969-9.969-9.969zm5.813 14.125c-.25.703-1.453 1.344-2 1.422-.531.078-1.203.109-1.938-.125-.453-.141-1.031-.328-1.766-.656-3.094-1.344-5.109-4.469-5.266-4.672-.156-.203-1.25-1.672-1.25-3.188 0-1.516.797-2.266 1.078-2.578.281-.313.609-.391.813-.391.203 0 .406.016.578.016.188 0 .438-.078.688.516.25.609.859 2.094.938 2.25.078.156.125.344.016.547-.109.203-.156.344-.313.531-.156.188-.328.422-.469.563-.156.156-.313.328-.141.641.172.313.781 1.297 1.672 2.094 1.156 1.031 2.125 1.344 2.438 1.5.313.156.484.125.672-.078.188-.203.781-.906.984-1.219.203-.313.422-.266.703-.156.281.109 1.797.844 2.109 1 .313.156.516.234.594.359.078.125.078.734-.172 1.438z"/></svg>
                        Pengingat WA ({{ $reminders->count() }})
                    </button>
                </div>
            </div>

            <div class="mt-3 flex flex-wrap gap-1.5">
                @foreach ($filters as $key => $label)
                    @php
                        $count = match ($key) {
                            'all' => $summary['total_bookings'],
                            'checked_in' => $summary['checked_in_bookings'],
                            'not_checked_in' => $summary['waiting_bookings'],
                            'dp' => $summary['dp_count'],
                            'unpaid' => $summary['unpaid_count'],
                        };
                    @endphp
                    <a href="{{ route('admin.manifest.index', array_merge($queryBase, $key === 'all' ? [] : ['filter' => $key])) }}"
                       class="rounded-full px-3 py-1 text-[11px] font-bold transition {{ $filter === $key ? 'bg-teal-700 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        {{ $label }} ({{ $count }})
                    </a>
                @endforeach
            </div>
        </section>

        {{-- TABEL MANIFES --}}
        <section class="rounded-2xl border border-slate-200/90 bg-white shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[780px] text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-[10px] font-extrabold uppercase tracking-wider text-slate-400 border-b border-slate-100">
                            <th class="py-3 px-3 w-10 text-center">No</th>
                            <th class="py-3 px-3 min-w-[200px]">Data Pemesan &amp; Dokumen</th>
                            <th class="py-3 px-3">WhatsApp &amp; Kontak</th>
                            <th class="py-3 px-3">Penjemputan &amp; Destinasi</th>
                            <th class="py-3 px-3 whitespace-nowrap">Status Bayar</th>
                            <th class="py-3 px-3 whitespace-nowrap">Check-in</th>
                            <th class="py-3 px-3 text-center no-print whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse ($passengers as $i => $p)
                            @php
                                [$payLabel, $payCls] = $payTone[$p->payment_status] ?? ['Menunggu Bayar', 'bg-slate-100 text-slate-600 ring-slate-500/20'];
                                $initial = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($p->name, 0, 2));
                                $rawPhone = $p->phone ?: ($p->booking?->customer_phone ?? '');
                                $wa = preg_replace('/\D+/', '', (string) $rawPhone);
                                if (\Illuminate\Support\Str::startsWith($wa, '0')) { $wa = '62' . substr($wa, 1); }
                            @endphp
                            <tr class="transition hover:bg-slate-50/70 {{ $p->booking_status === 'refund_requested' ? 'bg-rose-50/40' : '' }}">
                                <td class="py-3.5 px-3 text-center font-extrabold text-slate-400 whitespace-nowrap">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</td>
                                <td class="py-3.5 px-3">
                                    <div class="flex items-center gap-2.5">
                                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-teal-50 text-[11px] font-extrabold text-teal-700 ring-1 ring-teal-600/15">{{ $initial }}</span>
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <p class="truncate font-extrabold text-slate-900">{{ $p->name }}</p>
                                                @if ($p->is_lead)
                                                    <span class="shrink-0 whitespace-nowrap rounded-full bg-teal-50 px-2 py-0.5 text-[10px] font-extrabold text-teal-700 ring-1 ring-teal-600/20">PJ / Pemesan</span>
                                                @else
                                                    <span class="shrink-0 whitespace-nowrap rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600">Anggota</span>
                                                @endif
                                            </div>
                                            <p class="font-mono text-[10px] font-bold text-teal-700">#{{ $p->booking_code }}</p>
                                            <p class="text-[10px] {{ $p->identity_file_path ? 'text-emerald-600 font-semibold' : 'text-slate-400' }}">
                                                @if ($p->identity_file_path)
                                                    ✓ Berkas identitas terunggah
                                                @elseif ($p->identity_number)
                                                    ID: {{ $p->identity_number }} ({{ $p->identity_type }})
                                                @else
                                                    Dokumen identitas belum diunggah
                                                @endif
                                            </p>
                                            @if ($p->booking_status === 'refund_requested')
                                                <p class="text-[10px] font-extrabold text-rose-600">Pengajuan refund diproses</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3.5 px-3">
                                    <p class="font-mono font-bold text-slate-800 whitespace-nowrap">{{ $p->phone ?: '-' }}</p>
                                    <p class="truncate text-[11px] text-slate-400 max-w-[165px]">{{ $p->email ?: ($p->is_lead ? '-' : 'Via Kontak PJ') }}</p>
                                </td>
                                <td class="py-3.5 px-3 max-w-[185px]">
                                    <p class="font-extrabold text-slate-800">{{ $p->pickup_location ?: 'Titik kumpul resmi' }}</p>
                                    @if ($p->pickup_details)<p class="line-clamp-2 text-[11px] text-slate-400">{{ $p->pickup_details }}</p>@endif
                                    @if ($p->notes)<p class="line-clamp-1 text-[11px] italic text-slate-400">“{{ $p->notes }}”</p>@endif
                                </td>
                                <td class="py-3.5 px-3 whitespace-nowrap">
                                    <span class="inline-block whitespace-nowrap rounded-full px-2.5 py-1 text-[10px] font-extrabold ring-1 {{ $payCls }}">{{ $payLabel }}</span>
                                    <p class="mt-1 text-[10px] font-semibold text-slate-600">{{ $p->booking?->formatted_total_price ?? ('Rp ' . number_format($p->booking?->total_price ?? 0, 0, ',', '.')) }}</p>
                                    <p class="text-[10px] text-slate-400">Total {{ $p->booking?->pax ?? 1 }} pax</p>
                                </td>
                                <td class="py-3.5 px-3 whitespace-nowrap">
                                    @if ($p->is_checked_in)
                                        <span class="inline-flex whitespace-nowrap items-center gap-1 rounded-full bg-teal-700 px-2.5 py-1 text-[10px] font-extrabold text-white">✓ Hadir</span>
                                        <p class="mt-1 text-[10px] text-slate-400">{{ $p->checked_in_at->format('d M, H:i') }} WIB</p>
                                    @else
                                        <span class="inline-block whitespace-nowrap rounded-full bg-amber-50 px-2.5 py-1 text-[10px] font-extrabold text-amber-700 ring-1 ring-amber-600/20">Belum Hadir</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3 no-print whitespace-nowrap">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <a href="{{ route('admin.manifest.passengers.show', ['booking' => $p->booking_id, 'index' => $p->passenger_index]) }}" title="Lihat detail penumpang & kelola identitas" class="shrink-0 whitespace-nowrap rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-bold text-slate-700 shadow-2xs transition hover:bg-slate-50 hover:border-teal-500 hover:text-teal-700">
                                            Detail
                                        </a>

                                        @if ($category === 'armada')
                                            {{-- Sewa Armada: tanpa check-in --}}
                                        @elseif ($category === 'private' && ! $p->is_lead)
                                            <span class="whitespace-nowrap text-[10px] font-bold text-slate-400" title="Check-in mengikuti PJ / pemesan">Ikut PJ</span>
                                        @else
                                        <form action="{{ route('admin.manifest.check-in', $p->booking) }}" method="POST" class="shrink-0">
                                            @csrf
                                            <input type="hidden" name="action" value="{{ $p->is_checked_in ? 'out' : 'in' }}">
                                            @if ($isSharing)<input type="hidden" name="passenger_index" value="{{ $p->passenger_index }}">@endif
                                            @unless ($isSharing)<input type="hidden" name="category" value="{{ $category }}">@endunless
                                            @if ($period !== 'all')<input type="hidden" name="period" value="{{ $period }}">@endif
                                            @if ($filter !== 'all')<input type="hidden" name="filter" value="{{ $filter }}">@endif
                                            @if ($search)<input type="hidden" name="q" value="{{ $search }}">@endif
                                            @if ($p->is_checked_in)
                                                <button type="submit" title="Batalkan check-in" class="whitespace-nowrap rounded-lg border border-slate-200 px-2.5 py-1.5 text-[11px] font-bold text-slate-500 transition hover:border-rose-300 hover:text-rose-600 cursor-pointer">Batal</button>
                                            @elseif ($p->booking?->isBlockedByPrivateScheduleApproval())
                                                <button type="button" disabled title="Jadwal Private Trip belum di-ACC" class="whitespace-nowrap rounded-lg bg-slate-100 px-3 py-1.5 text-[11px] font-bold text-slate-400 cursor-not-allowed">Belum ACC</button>
                                            @elseif ($p->booking?->can_check_in)
                                                <button type="submit" title="Check-in penumpang" class="whitespace-nowrap rounded-lg bg-teal-700 px-3 py-1.5 text-[11px] font-bold text-white transition hover:bg-teal-800 cursor-pointer">Check-in</button>
                                            @else
                                                <button type="button" disabled title="Penumpang belum membayar / booking belum terkonfirmasi" class="whitespace-nowrap rounded-lg bg-slate-100 px-3 py-1.5 text-[11px] font-bold text-slate-400 cursor-not-allowed">Check-in</button>
                                            @endif
                                        </form>
                                        @endif
                                        @if ($wa)
                                            <a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener" title="Chat WhatsApp" class="grid h-8 w-8 shrink-0 place-items-center rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-600 transition hover:bg-emerald-100">
                                                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12.031 2c-5.516 0-9.969 4.453-9.969 9.969 0 1.766.469 3.484 1.344 5l-1.406 5.156 5.281-1.391c1.484.813 3.141 1.234 4.75 1.234 5.516 0 9.969-4.453 9.969-9.969s-4.453-9.969-9.969-9.969zm5.813 14.125c-.25.703-1.453 1.344-2 1.422-.531.078-1.203.109-1.938-.125-.453-.141-1.031-.328-1.766-.656-3.094-1.344-5.109-4.469-5.266-4.672-.156-.203-1.25-1.672-1.25-3.188 0-1.516.797-2.266 1.078-2.578.281-.313.609-.391.813-.391.203 0 .406.016.578.016.188 0 .438-.078.688.516.25.609.859 2.094.938 2.25.078.156.125.344.016.547-.109.203-.156.344-.313.531-.156.188-.328.422-.469.563-.156.156-.313.328-.141.641.172.313.781 1.297 1.672 2.094 1.156 1.031 2.125 1.344 2.438 1.5.313.156.484.125.672-.078.188-.203.781-.906.984-1.219.203-.313.422-.266.703-.156.281.109 1.797.844 2.109 1 .313.156.516.234.594.359.078.125.078.734-.172 1.438z"/></svg>
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-14 text-center text-sm text-slate-400">
                                    @if ($search || $filter !== 'all')
                                        Tidak ada penumpang yang cocok dengan filter. <a href="{{ route('admin.manifest.index', array_diff_key($queryBase, ['q' => 1])) }}" class="font-bold text-teal-700 hover:underline">Reset filter</a>
                                    @else
                                        @if ($isSharing)
                                            Belum ada penumpang pada trip ini. Gunakan tombol <strong>Tambah Penumpang</strong> untuk pendaftaran loket offline.
                                        @else
                                            Belum ada data penumpang pada order ini.
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 bg-slate-50/60 px-4 py-3 text-[11px] font-semibold text-slate-500">
                <span>Menampilkan {{ $passengers->count() }} penumpang mandiri dari {{ $summary['total_bookings'] }} pemesanan</span>
                @if ($isSharing)
                    <span>Kapasitas kursi: {{ $summary['occupied'] }} / {{ $summary['quota'] }} · Sisa {{ $summary['remaining'] }}</span>
                @else
                    <span>{{ $selectedBooking->trip_type_label }} · {{ $selectedBooking->pax ?: 1 }} pax</span>
                @endif
            </div>
        </section>
    @endif
</div>

@if ($hasContext)
    @if ($isSharing)
    {{-- MODAL: TAMBAH PENUMPANG --}}
    <div id="modalPassenger" class="no-print hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs items-center justify-center p-4">
        <div class="relative w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">
            <button type="button" data-close class="absolute right-4 top-4 text-2xl font-bold text-slate-400 hover:text-slate-600" aria-label="Tutup">&times;</button>
            <h3 class="text-lg font-extrabold text-slate-900">Tambah Penumpang Offline</h3>
            <p class="mb-4 mt-1 text-xs text-slate-500">Pendaftaran loket untuk trip <strong>{{ $selectedTrip->batch_name }}</strong>. Sisa kursi: <strong>{{ $summary['remaining'] }}</strong>. Pembayaran tercatat sebagai transaksi tunai.</p>

            <form action="{{ route('admin.manifest.passengers.store') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="trip_id" value="{{ $selectedTrip->id }}">
                <div>
                    <label for="p_name" class="{{ $labelCls }}">Nama Pemesan</label>
                    <input id="p_name" type="text" name="customer_name" required maxlength="150" class="{{ $inputCls }}">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="p_phone" class="{{ $labelCls }}">WhatsApp / HP</label>
                        <input id="p_phone" type="text" name="customer_phone" required maxlength="50" placeholder="08xxxxxxxxxx" class="{{ $inputCls }}">
                    </div>
                    <div>
                        <label for="p_pax" class="{{ $labelCls }}">Jumlah Pax</label>
                        <input id="p_pax" type="number" name="pax" required min="1" max="{{ max(1, $summary['remaining']) }}" value="1" class="{{ $inputCls }}">
                    </div>
                </div>
                <div>
                    <label for="p_email" class="{{ $labelCls }}">Email (opsional)</label>
                    <input id="p_email" type="email" name="customer_email" maxlength="150" class="{{ $inputCls }}">
                </div>
                <div>
                    <label for="p_pickup" class="{{ $labelCls }}">Lokasi Penjemputan</label>
                    <input id="p_pickup" type="text" name="pickup_location" maxlength="200" placeholder="Cth: Hotel JW Marriott Surabaya" class="{{ $inputCls }}">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="p_pay" class="{{ $labelCls }}">Pembayaran Diterima</label>
                        <select id="p_pay" name="payment_status" class="{{ $inputCls }}">
                            <option value="paid">Lunas (100%)</option>
                            <option value="partial">DP 30%</option>
                        </select>
                    </div>
                    <div>
                        <label for="p_notes" class="{{ $labelCls }}">Catatan</label>
                        <input id="p_notes" type="text" name="notes" maxlength="500" class="{{ $inputCls }}">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" data-close class="rounded-xl px-4 py-2 text-xs font-bold text-slate-500 transition hover:bg-slate-100 cursor-pointer">Batal</button>
                    <button type="submit" class="rounded-xl bg-teal-700 px-5 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-teal-800 cursor-pointer">Simpan Penumpang</button>
                </div>
            </form>
        </div>
    </div>

    @endif

    {{-- MODAL: PENGINGAT WA --}}
    <div id="modalReminder" class="no-print hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs items-center justify-center p-4">
        <div class="relative w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">
            <button type="button" data-close class="absolute right-4 top-4 text-2xl font-bold text-slate-400 hover:text-slate-600" aria-label="Tutup">&times;</button>
            <h3 class="text-lg font-extrabold text-slate-900">Pengingat WhatsApp</h3>
            <p class="mb-4 mt-1 text-xs text-slate-500">Penumpang yang sudah bayar tetapi belum check-in. Klik “Kirim” untuk membuka WhatsApp dengan pesan pengingat otomatis.</p>

            <div class="max-h-80 space-y-2 overflow-y-auto">
                @forelse ($reminders as $r)
                    <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-100 p-3">
                        <div class="min-w-0">
                            <p class="truncate text-xs font-extrabold text-slate-900">{{ $r['name'] }}</p>
                            <p class="font-mono text-[10px] text-slate-400">#{{ $r['code'] }}</p>
                        </div>
                        <a href="{{ $r['url'] }}" target="_blank" rel="noopener" class="shrink-0 rounded-lg bg-emerald-600 px-3 py-1.5 text-[11px] font-bold text-white transition hover:bg-emerald-700">Kirim</a>
                    </div>
                @empty
                    <div class="rounded-xl border border-dashed border-slate-300 p-6 text-center text-xs text-slate-400">Semua penumpang yang sudah membayar telah check-in. 🎉</div>
                @endforelse
            </div>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
    (function () {
        const modalIds = ['modalPassenger', 'modalReminder'];
        const closeModal = (el) => { el.classList.add('hidden'); el.classList.remove('flex'); };

        document.addEventListener('click', (e) => {
            const opener = e.target.closest('[data-open]');
            if (opener) {
                const el = document.getElementById(opener.dataset.open);
                if (el) { el.classList.remove('hidden'); el.classList.add('flex'); }
                return;
            }
            if (e.target.closest('[data-close]')) {
                const el = e.target.closest('.fixed');
                if (el) closeModal(el);
                return;
            }
            if (modalIds.includes(e.target.id)) closeModal(e.target);
        });
        document.addEventListener('click', (e) => {
            const toggle = e.target.closest('[data-menu-toggle]');
            document.querySelectorAll('[data-menu]').forEach((m) => {
                const panel = m.querySelector('[data-menu-panel]');
                const btn = m.querySelector('[data-menu-toggle]');
                const open = toggle && m.contains(toggle) && panel.classList.contains('hidden');
                panel.classList.toggle('hidden', !open);
                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                modalIds.forEach((id) => { const m = document.getElementById(id); if (m) closeModal(m); });
            }
        });
        @if ($errors->any() && $isSharing && $selectedTrip)
            const modal = document.getElementById('modalPassenger');
            if (modal) { modal.classList.remove('hidden'); modal.classList.add('flex'); }
        @endif
    })();
</script>
@include('admin.partials.live-refresh', ['guardSelector' => '#modalPassenger:not(.hidden), #modalReminder:not(.hidden)'])
@endpush
