@extends('layouts.admin')

@section('title', 'Jadwal & Detail Trip')

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');

    // Warna chip kalender berdasarkan tipe rute paket.
    $routeTone = [
        'bahari'   => 'bg-teal-100 text-teal-800 hover:bg-teal-200',
        'gunung'   => 'bg-amber-100 text-amber-800 hover:bg-amber-200',
        'heritage' => 'bg-sky-100 text-sky-800 hover:bg-sky-200',
    ];
    $routeDot = [
        'bahari'   => 'bg-teal-500',
        'gunung'   => 'bg-amber-500',
        'heritage' => 'bg-sky-500',
    ];
    $statusTone = [
        'available'   => 'bg-teal-50 text-teal-800 ring-teal-600/20',
        'almost_full' => 'bg-amber-50 text-amber-800 ring-amber-600/20',
        'full'        => 'bg-rose-50 text-rose-800 ring-rose-600/20',
        'completed'   => 'bg-slate-100 text-slate-700 ring-slate-500/20',
        'cancelled'   => 'bg-slate-100 text-slate-500 ring-slate-400/20',
    ];
    $privateStatusTone = [
        \App\Models\Booking::PRIVATE_SCHEDULE_PENDING => 'bg-amber-50 text-amber-800 ring-amber-600/25',
        \App\Models\Booking::PRIVATE_SCHEDULE_APPROVED => 'bg-emerald-50 text-emerald-800 ring-emerald-600/25',
    ];
    $privateStatusShort = [
        \App\Models\Booking::PRIVATE_SCHEDULE_PENDING => 'Perlu Diskusi',
        \App\Models\Booking::PRIVATE_SCHEDULE_APPROVED => 'ACC',
    ];
    $q = fn (array $extra = []) => array_filter(array_merge([
        'month' => $month->format('Y-m'),
        'package_id' => $packageId,
        'trip_id' => $selectedTrip?->id,
        'private_booking_id' => $selectedPrivateBooking?->id,
    ], $extra), fn ($v) => $v !== null && $v !== '');
    $inputCls = 'w-full text-xs sm:text-sm bg-white border border-slate-200 rounded-xl px-3 py-2.5 text-slate-800 focus:outline-none focus:border-teal-600 focus:ring-2 focus:ring-teal-600/15 transition';
    $labelCls = 'block text-[10px] font-extrabold uppercase tracking-wider text-slate-400 mb-1.5';
    $dayNames = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
@endphp

<div class="space-y-6" data-live-region>

    {{-- HEADER --}}
    <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-[11px] font-bold tracking-wider text-slate-400 uppercase mb-1">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-teal-700">Operasional Trip &amp; Wisata</a>
                <span>/</span>
                <span class="text-teal-700">Jadwal &amp; Detail Trip</span>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Manajemen Jadwal &amp; Operasional Trip</h1>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-teal-50 px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-wider text-teal-700 ring-1 ring-teal-600/20">
                    <span class="h-1.5 w-1.5 rounded-full bg-teal-500 animate-pulse"></span> Live Sync
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-1 max-w-2xl">
                Pantau jadwal keberangkatan, kapasitas armada, dan ketersediaan driver di seluruh koridor wisata. Kuota yang diubah di sini langsung berlaku di form booking customer.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <form action="{{ route('admin.trips.sync') }}" method="POST">
                @csrf
                <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">
                @if ($selectedTrip)<input type="hidden" name="trip_id" value="{{ $selectedTrip->id }}">@endif
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 shadow-2xs transition hover:border-teal-600/40 hover:text-teal-800 cursor-pointer">
                    <svg class="h-4 w-4 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    Sinkronisasi Otomatis
                </button>
            </form>
            <button type="button" onclick="document.getElementById('modalQuickTrip').classList.remove('hidden')" class="inline-flex items-center gap-2 rounded-xl bg-teal-700 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-teal-800 cursor-pointer">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                Tambah Jadwal Trip Baru
            </button>
        </div>
    </div>

    {{-- STATISTIK --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-2xs">
            <div class="flex items-start justify-between">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Total Trip Bulan Ini</span>
                <span class="grid h-8 w-8 place-items-center rounded-lg bg-teal-50 text-teal-700">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                </span>
            </div>
            <div class="mt-3 flex items-end gap-2">
                <span class="text-3xl font-black text-slate-900 tracking-tight">{{ $stats['total'] }}</span>
                <span class="pb-1 text-sm font-bold text-slate-500">Trip</span>
                @if (! is_null($stats['growth']))
                    <span class="mb-1 ml-auto rounded-full px-2 py-0.5 text-[10px] font-extrabold {{ $stats['growth'] >= 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                        {{ $stats['growth'] >= 0 ? '↗ +' : '↘ ' }}{{ $stats['growth'] }}%
                    </span>
                @endif
            </div>
            <p class="mt-1 text-[11px] text-slate-400">
                Dibanding {{ $month->subMonth()->translatedFormat('F Y') }}
                <span class="block mt-0.5 text-slate-500 font-semibold">
                    {{ $stats['sharing_count'] ?? 0 }} Sharing · {{ $stats['private_count'] ?? 0 }} Private
                    @if (($stats['private_pending_count'] ?? 0) > 0)
                        <span class="text-amber-600">({{ $stats['private_pending_count'] }} Perlu ACC)</span>
                    @endif
                </span>
            </p>
        </div>

        <div class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-2xs">
            <div class="flex items-start justify-between">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Trip Sedang Berjalan</span>
                <span class="grid h-8 w-8 place-items-center rounded-lg bg-sky-50 text-sky-700">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M3 11l18-8-8 18-2-8-8-2z"/></svg>
                </span>
            </div>
            <div class="mt-3 flex items-end gap-2">
                <span class="text-3xl font-black text-slate-900 tracking-tight">{{ $stats['running'] }}</span>
                <span class="pb-1 text-sm font-bold text-slate-500">Trip</span>
                @if ($stats['running'] > 0)
                    <span class="mb-1 ml-auto rounded-full bg-teal-50 px-2 py-0.5 text-[10px] font-extrabold text-teal-700">● Hari Ini</span>
                @endif
            </div>
            <p class="mt-1 truncate text-[11px] text-slate-400">{{ $stats['running_names'] ?: 'Tidak ada trip yang sedang berjalan' }}</p>
        </div>

        <div class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-2xs">
            <div class="flex items-start justify-between">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Kapasitas Terisi</span>
                <span class="grid h-8 w-8 place-items-center rounded-lg bg-amber-50 text-amber-700">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
                </span>
            </div>
            <div class="mt-3 flex items-end gap-2">
                <span class="text-3xl font-black text-slate-900 tracking-tight">{{ $stats['occupancy'] }}%</span>
                <span class="mb-1 ml-auto rounded-full px-2 py-0.5 text-[10px] font-extrabold {{ $stats['occupancy'] >= 80 ? 'bg-amber-50 text-amber-700' : 'bg-teal-50 text-teal-700' }}">
                    {{ $stats['occupancy'] >= 80 ? 'Okupansi Tinggi' : 'Okupansi Normal' }}
                </span>
            </div>
            <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                <div class="h-full rounded-full {{ $stats['occupancy'] >= 80 ? 'bg-amber-500' : 'bg-teal-600' }} transition-all" style="width: {{ $stats['occupancy'] }}%"></div>
            </div>
            <p class="mt-1 text-[11px] text-slate-400">{{ $stats['booked'] }} dari {{ $stats['quota'] }} kursi</p>
        </div>

        <div class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-2xs">
            <div class="flex items-start justify-between">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Total Pendapatan Trip</span>
                <span class="grid h-8 w-8 place-items-center rounded-lg bg-emerald-50 text-emerald-700">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/></svg>
                </span>
            </div>
            <div class="mt-3">
                <span class="text-2xl font-black text-teal-800 tracking-tight">{{ $rp($stats['revenue']) }}</span>
            </div>
            <p class="mt-1 text-[11px] text-slate-400">Pembayaran sukses pada trip bulan ini</p>
        </div>
    </div>

    {{-- KALENDER + DETAIL --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">

        {{-- KALENDER --}}
        <section class="xl:col-span-7 min-w-0 rounded-2xl border border-slate-200/90 bg-white p-3.5 sm:p-5 shadow-2xs" aria-label="Kalender jadwal trip">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="grid h-10 w-10 place-items-center rounded-xl bg-teal-50 text-teal-700">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                    </span>
                    <div>
                        <h2 class="text-lg font-extrabold text-slate-900 leading-tight">{{ $month->translatedFormat('F Y') }}</h2>
                        <p class="text-[11px] text-slate-400">Penjadwalan Armada &amp; Ekspedisi</p>
                    </div>
                </div>
                <div class="flex items-center gap-1.5">
                    <a href="{{ route('admin.trips.index', $q(['month' => $prevMonth, 'trip_id' => null])) }}" class="grid h-8 w-8 place-items-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-teal-600/40 hover:text-teal-700" aria-label="Bulan sebelumnya">‹</a>
                    <a href="{{ route('admin.trips.index', $q(['month' => $currentMonth, 'trip_id' => null])) }}" class="rounded-lg border border-slate-200 px-3 py-1.5 text-[11px] font-bold text-slate-600 transition hover:border-teal-600/40 hover:text-teal-700">Hari Ini</a>
                    <a href="{{ route('admin.trips.index', $q(['month' => $nextMonth, 'trip_id' => null])) }}" class="grid h-8 w-8 place-items-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-teal-600/40 hover:text-teal-700" aria-label="Bulan berikutnya">›</a>
                </div>
            </div>

            {{-- Filter paket --}}
            <div class="mt-4 flex flex-wrap gap-1.5">
                <a href="{{ route('admin.trips.index', $q(['package_id' => null, 'trip_id' => null])) }}"
                   class="rounded-full px-3 py-1 text-[11px] font-bold transition {{ ! $packageId ? 'bg-teal-700 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    Semua ({{ $packageChips->sum('count') }})
                </a>
                @foreach ($packageChips as $chip)
                    <a href="{{ route('admin.trips.index', $q(['package_id' => $chip['id'], 'trip_id' => null])) }}"
                       class="rounded-full px-3 py-1 text-[11px] font-bold transition {{ (int) $packageId === (int) $chip['id'] ? 'bg-teal-700 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        {{ \Illuminate\Support\Str::limit($chip['name'], 22) }} ({{ $chip['count'] }})
                    </a>
                @endforeach
            </div>

            {{-- Grid kalender --}}
            <div class="mt-4">
                <div class="w-full">
                    <div class="grid grid-cols-7 gap-1 sm:gap-1.5 text-center">
                        @foreach ($dayNames as $i => $dn)
                            <div class="py-1 text-[10px] sm:text-[11px] font-extrabold {{ $i === 6 ? 'text-rose-500' : 'text-slate-500' }}">{{ $dn }}</div>
                        @endforeach
                    </div>
                    <div class="mt-1 grid grid-cols-7 gap-1 sm:gap-1.5">
                        @foreach ($calendar as $week)
                            @foreach ($week as $day)
                                @php
                                    $isSelectedSharingDay = $selectedTrip && $day['date']->betweenIncluded($selectedTrip->departure_date, $selectedTrip->return_date ?? $selectedTrip->departure_date);
                                    $isSelectedPrivateDay = $selectedPrivateBooking && $day['date']->betweenIncluded($selectedPrivateBooking->private_departure_date, $selectedPrivateBooking->private_return_date ?? $selectedPrivateBooking->private_departure_date);
                                    $isSelectedDay = $isSelectedSharingDay || $isSelectedPrivateDay;

                                    $dayItems = $day['trips']->map(fn ($t) => ['kind' => 'sharing', 'item' => $t])
                                        ->concat(
                                            ($day['privateBookings'] ?? collect())->map(fn ($pb) => ['kind' => 'private', 'item' => $pb])
                                        );
                                    $shown = $dayItems->take(2);
                                    $more = $dayItems->count() - $shown->count();
                                @endphp
                                <div class="min-w-0 min-h-14 sm:min-h-20 rounded-lg sm:rounded-xl border p-1 sm:p-1.5 transition
                                    {{ $day['in_month'] ? 'bg-slate-50/70 border-slate-100' : 'bg-white border-transparent opacity-50' }}
                                    {{ $isSelectedSharingDay ? 'ring-2 ring-teal-600 bg-teal-50/50 border-teal-200' : ($isSelectedPrivateDay ? 'ring-2 ring-purple-600 bg-purple-50/50 border-purple-200' : '') }}">
                                    <div class="mb-1 flex items-center justify-between">
                                        <span class="text-[10px] sm:text-[11px] font-extrabold {{ $day['is_today'] ? 'grid h-4 w-4 sm:h-5 sm:w-5 place-items-center rounded-full bg-teal-700 text-white' : ($day['is_sunday'] ? 'text-rose-500' : 'text-slate-700') }}">{{ $day['date']->day }}</span>
                                    </div>
                                    <div class="space-y-0.5 sm:space-y-1">
                                        @foreach ($shown as $entry)
                                            @if ($entry['kind'] === 'sharing')
                                                @php
                                                    $t = $entry['item'];
                                                    $tone = $t->status === 'cancelled' ? 'bg-slate-200 text-slate-500 line-through' : ($routeTone[$t->package->route_type ?? ''] ?? 'bg-teal-100 text-teal-800 hover:bg-teal-200');
                                                @endphp
                                                <a href="{{ route('admin.trips.index', $q(['trip_id' => $t->id, 'private_booking_id' => null, 'month' => $month->format('Y-m')])) }}"
                                                   title="[Sharing Trip] {{ $t->package->name ?? $t->batch_name }} · {{ $t->booked_seats }}/{{ $t->quota }} pax"
                                                   class="block truncate rounded sm:rounded-md px-1 sm:px-1.5 py-0.5 text-[8px] sm:text-[9px] font-bold leading-tight transition {{ $tone }}">
                                                    [S] {{ \Illuminate\Support\Str::limit($t->package->name ?? $t->batch_name, 10, '') }}
                                                </a>
                                            @else
                                                @php
                                                    $pb = $entry['item'];
                                                    $isAcc = $pb->isPrivateScheduleApproved();
                                                    $pTone = $isAcc
                                                        ? 'bg-purple-100 text-purple-800 hover:bg-purple-200'
                                                        : 'bg-amber-100 text-amber-900 hover:bg-amber-200 ring-1 ring-amber-400/50';
                                                @endphp
                                                <a href="{{ route('admin.trips.index', $q(['private_booking_id' => $pb->id, 'trip_id' => null, 'month' => $month->format('Y-m'), 'tab' => 'detail'])) }}"
                                                   title="[Private Trip · {{ $pb->private_schedule_status_label }}] {{ $pb->package->name ?? 'Private' }} - {{ $pb->customer_name }} ({{ $pb->pax }} pax)"
                                                   class="block truncate rounded sm:rounded-md px-1 sm:px-1.5 py-0.5 text-[8px] sm:text-[9px] font-bold leading-tight transition {{ $pTone }}">
                                                    [P] {{ \Illuminate\Support\Str::limit($pb->customer_name, 10, '') }}
                                                </a>
                                            @endif
                                        @endforeach
                                        @if ($more > 0)
                                            <span class="block px-0.5 sm:px-1 text-[8px] sm:text-[9px] font-bold text-slate-400">+{{ $more }}</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Legenda --}}
            <div class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-1.5 text-[11px] font-semibold text-slate-500">
                <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full {{ $routeDot['bahari'] }}"></span> Sharing: Bahari</span>
                <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full {{ $routeDot['gunung'] }}"></span> Sharing: Gunung</span>
                <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full {{ $routeDot['heritage'] }}"></span> Sharing: Heritage</span>
                <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-purple-600"></span> Private Trip (ACC)</span>
                <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-amber-500"></span> Private Trip (Perlu Diskusi)</span>
                <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-slate-300"></span> Dibatalkan</span>
            </div>
        </section>

        {{-- PANEL DETAIL --}}
        @php
            $unifiedList = $monthTrips->map(fn ($t) => [
                'kind' => 'sharing',
                'date' => $t->departure_date,
                'item' => $t,
            ])->concat(
                $monthPrivateBookings->map(fn ($pb) => [
                    'kind' => 'private',
                    'date' => $pb->private_departure_date,
                    'item' => $pb,
                ])
            )->sortBy(fn ($entry) => $entry['date']?->timestamp ?? 0)->values();
        @endphp
        <section class="xl:col-span-5 rounded-2xl border border-slate-200/90 bg-white shadow-2xs" aria-label="Detail trip">
            <div class="flex border-b border-slate-100 p-1.5 gap-1.5">
                <button type="button" data-tab="list" class="trip-tab flex-1 rounded-xl px-3 py-2 text-xs font-bold transition cursor-pointer">Trip Terjadwal ({{ $unifiedList->count() }})</button>
                <button type="button" data-tab="detail" class="trip-tab flex-1 rounded-xl px-3 py-2 text-xs font-bold transition cursor-pointer">Detail &amp; Kelola Trip</button>
            </div>

            {{-- TAB: daftar trip --}}
            <div id="tab-list" class="hidden p-4 space-y-2 max-h-[640px] overflow-y-auto">
                @forelse ($unifiedList as $entry)
                    @if ($entry['kind'] === 'sharing')
                        @php
                            $t = $entry['item'];
                            $isSel = $selectedTrip && $selectedTrip->id === $t->id;
                        @endphp
                        <a href="{{ route('admin.trips.index', $q(['trip_id' => $t->id, 'private_booking_id' => null, 'month' => $month->format('Y-m'), 'tab' => 'detail'])) }}"
                           class="flex items-center gap-3 rounded-xl border p-3 transition {{ $isSel ? 'border-teal-600/40 bg-teal-50/60' : 'border-slate-100 hover:border-teal-600/30 hover:bg-slate-50' }}">
                            <div class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-slate-100 text-center leading-none">
                                <div>
                                    <div class="text-sm font-black text-slate-800">{{ $t->departure_date->format('d') }}</div>
                                    <div class="text-[9px] font-bold uppercase text-slate-400">{{ $t->departure_date->translatedFormat('M') }}</div>
                                </div>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1.5 mb-0.5">
                                    <span class="inline-flex items-center rounded-md bg-teal-100 px-1.5 py-0.5 text-[9px] font-extrabold uppercase tracking-wider text-teal-800">Sharing Trip</span>
                                </div>
                                <p class="truncate text-xs font-extrabold text-slate-900">{{ $t->package->name ?? 'Trip Khusus' }}</p>
                                <p class="truncate text-[11px] text-slate-400">{{ $t->batch_name }}</p>
                            </div>
                            <div class="text-right shrink-0">
                                <p class="text-xs font-extrabold text-slate-800">{{ $t->booked_seats }}/{{ $t->quota }}</p>
                                <span class="mt-0.5 inline-block rounded-full px-2 py-0.5 text-[9px] font-extrabold ring-1 {{ $statusTone[$t->status] ?? $statusTone['available'] }}">{{ $t->status_label }}</span>
                            </div>
                        </a>
                    @else
                        @php
                            $pb = $entry['item'];
                            $isSel = $selectedPrivateBooking && $selectedPrivateBooking->id === $pb->id;
                            $pStatus = $pb->private_schedule_status ?: \App\Models\Booking::PRIVATE_SCHEDULE_PENDING;
                        @endphp
                        <a href="{{ route('admin.trips.index', $q(['private_booking_id' => $pb->id, 'trip_id' => null, 'month' => $month->format('Y-m'), 'tab' => 'detail'])) }}"
                           class="flex items-center gap-3 rounded-xl border p-3 transition {{ $isSel ? 'border-purple-600/40 bg-purple-50/60' : 'border-slate-100 hover:border-purple-600/30 hover:bg-slate-50' }}">
                            <div class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-purple-50 text-center leading-none border border-purple-100">
                                <div>
                                    <div class="text-sm font-black text-purple-800">{{ $pb->private_departure_date->format('d') }}</div>
                                    <div class="text-[9px] font-bold uppercase text-purple-600">{{ $pb->private_departure_date->translatedFormat('M') }}</div>
                                </div>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1.5 mb-0.5">
                                    <span class="inline-flex items-center rounded-md bg-purple-100 px-1.5 py-0.5 text-[9px] font-extrabold uppercase tracking-wider text-purple-800">Private Trip</span>
                                    <span class="text-[10px] font-bold text-slate-400">{{ $pb->booking_code }}</span>
                                </div>
                                <p class="truncate text-xs font-extrabold text-slate-900">{{ $pb->package->name ?? 'Private Trip' }}</p>
                                <p class="truncate text-[11px] text-slate-500">{{ $pb->customer_name }} · {{ $pb->pax }} pax</p>
                            </div>
                            <div class="text-right shrink-0">
                                <p class="text-[10px] font-bold text-slate-500">
                                    {{ $pb->private_departure_date->format('d/m') }} - {{ ($pb->private_return_date ?? $pb->private_departure_date)->format('d/m') }}
                                </p>
                                <span class="mt-0.5 inline-block rounded-full px-2 py-0.5 text-[9px] font-extrabold ring-1 {{ $privateStatusTone[$pStatus] ?? $privateStatusTone[\App\Models\Booking::PRIVATE_SCHEDULE_PENDING] }}">
                                    {{ $privateStatusShort[$pStatus] ?? 'Perlu Diskusi' }}
                                </span>
                            </div>
                        </a>
                    @endif
                @empty
                    <div class="rounded-xl border border-dashed border-slate-300 p-8 text-center text-xs text-slate-400">
                        Belum ada jadwal Sharing maupun pengajuan Private Trip pada bulan ini.
                    </div>
                @endforelse
            </div>

            {{-- TAB: detail & form --}}
            <div id="tab-detail" class="hidden p-5">
                @if ($selectedPrivateBooking)
                    @php
                        $pb = $selectedPrivateBooking;
                        $pStatus = $pb->private_schedule_status ?: \App\Models\Booking::PRIVATE_SCHEDULE_PENDING;
                        $waUrl = $pb->whatsappDiscussionUrl();
                    @endphp

                    <div class="flex items-start gap-3 rounded-2xl border border-teal-600/20 bg-teal-50/60 p-4">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-teal-700 text-white">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-1.5">
                                    <span class="rounded-md bg-teal-700 px-1.5 py-0.5 text-[9px] font-extrabold uppercase tracking-wider text-white">Private Trip</span>
                                    <span class="text-[10px] font-extrabold tracking-wider text-teal-800">{{ $pb->booking_code }}</span>
                                </div>
                                <span class="rounded-full px-2.5 py-0.5 text-[10px] font-extrabold ring-1 {{ $privateStatusTone[$pStatus] ?? $privateStatusTone[\App\Models\Booking::PRIVATE_SCHEDULE_PENDING] }}">
                                    {{ $pb->private_schedule_status_label }}
                                </span>
                            </div>
                            <h3 class="mt-1.5 text-sm font-extrabold leading-snug text-slate-900">{{ $pb->package->name ?? 'Private Trip' }}</h3>
                            <p class="mt-0.5 text-[11px] font-semibold text-slate-600">
                                Pemesan: {{ $pb->customer_name }} · {{ $pb->pax }} Peserta
                                @if ($pb->include_tour_guide)
                                    <span class="ml-1 inline-flex items-center rounded bg-amber-100 px-1.5 py-0.5 text-[9px] font-bold text-amber-800">+ Tour Guide</span>
                                @else
                                    <span class="ml-1 inline-flex items-center rounded bg-slate-100 px-1.5 py-0.5 text-[9px] font-bold text-slate-600">Include Driver</span>
                                @endif
                            </p>
                        </div>
                    </div>

                    {{-- Ringkasan Info Customer & Komunikasi WhatsApp --}}
                    <div class="mt-4 rounded-2xl border border-slate-200/80 bg-slate-50/70 p-3.5 space-y-2.5">
                        <div class="grid grid-cols-2 gap-3 text-xs">
                            <div>
                                <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Kontak Customer</p>
                                <p class="mt-0.5 font-bold text-slate-800">{{ $pb->customer_phone ?: '-' }}</p>
                                <p class="truncate text-[11px] text-slate-500">{{ $pb->customer_email }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Pembayaran &amp; Total</p>
                                <p class="mt-0.5 font-extrabold text-slate-900">{{ $pb->formatted_total_price }}</p>
                                <p class="text-[11px] font-semibold text-slate-500 uppercase">Status: {{ $pb->payment_status }}</p>
                            </div>
                        </div>

                        @if ($pb->pickup_location)
                            <div class="border-t border-slate-200/80 pt-2 text-[11px] text-slate-600">
                                <span class="font-bold text-slate-700">Penjemputan:</span> {{ $pb->pickup_location }}
                            </div>
                        @endif

                        @if ($waUrl)
                            <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer"
                               class="flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-bold text-white shadow-2xs transition hover:bg-emerald-700">
                                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12.031 2c-5.516 0-9.969 4.453-9.969 9.969 0 1.766.469 3.484 1.344 5l-1.406 5.156 5.281-1.391c1.484.813 3.141 1.234 4.75 1.234 5.516 0 9.969-4.453 9.969-9.969s-4.453-9.969-9.969-9.969zm5.813 14.125c-.25.703-1.453 1.344-2 1.422-.531.078-1.203.109-1.938-.125-.453-.141-1.031-.328-1.766-.656-3.094-1.344-5.109-4.469-5.266-4.672-.156-.203-1.25-1.672-1.25-3.188 0-1.516.797-2.266 1.078-2.578.281-.313.609-.391.813-.391.203 0 .406.016.578.016.188 0 .438-.078.688.516.25.609.859 2.094.938 2.25.078.156.125.344.016.547-.109.203-.156.344-.313.531-.156.188-.328.422-.469.563-.156.156-.313.328-.141.641.172.313.781 1.297 1.672 2.094 1.156 1.031 2.125 1.344 2.438 1.5.313.156.484.125.672-.078.188-.203.781-.906.984-1.219.203-.313.422-.266.703-.156.281.109 1.797.844 2.109 1 .313.156.516.234.594.359.078.125.078.734-.172 1.438z"/></svg>
                                Diskusi Jadwal via WhatsApp ({{ $pb->customer_phone }})
                            </a>
                        @endif
                    </div>

                    <form action="{{ route('admin.trips.private.update', $pb) }}" method="POST" class="mt-4 space-y-4">
                        @csrf
                        @method('PUT')

                        <div>
                            <label class="{{ $labelCls }}">Status Persetujuan Jadwal (ACC / Diskusi)</label>
                            <div class="grid grid-cols-1 gap-2">
                                <label class="flex items-start gap-2.5 rounded-xl border p-3 cursor-pointer transition {{ old('private_schedule_status', $pStatus) === \App\Models\Booking::PRIVATE_SCHEDULE_APPROVED ? 'border-emerald-500 bg-emerald-50/70' : 'border-slate-200 hover:bg-slate-50' }}">
                                    <input type="radio" name="private_schedule_status" value="{{ \App\Models\Booking::PRIVATE_SCHEDULE_APPROVED }}"
                                           @checked(old('private_schedule_status', $pStatus) === \App\Models\Booking::PRIVATE_SCHEDULE_APPROVED)
                                           class="mt-0.5 h-4 w-4 text-emerald-600 focus:ring-emerald-600">
                                    <div>
                                        <p class="text-xs font-extrabold text-slate-900">ACC (Jadwal Disetujui)</p>
                                        <p class="text-[11px] text-slate-500">Jadwal keberangkatan &amp; kepulangan customer disetujui dan siap dijalankan.</p>
                                    </div>
                                </label>

                                <label class="flex items-start gap-2.5 rounded-xl border p-3 cursor-pointer transition {{ old('private_schedule_status', $pStatus) === \App\Models\Booking::PRIVATE_SCHEDULE_PENDING ? 'border-amber-500 bg-amber-50/70' : 'border-slate-200 hover:bg-slate-50' }}">
                                    <input type="radio" name="private_schedule_status" value="{{ \App\Models\Booking::PRIVATE_SCHEDULE_PENDING }}"
                                           @checked(old('private_schedule_status', $pStatus) === \App\Models\Booking::PRIVATE_SCHEDULE_PENDING)
                                           class="mt-0.5 h-4 w-4 text-amber-600 focus:ring-amber-600">
                                    <div>
                                        <p class="text-xs font-extrabold text-slate-900">Belum ACC / Perlu Diskusi Jadwal</p>
                                        <p class="text-[11px] text-slate-500">Bukan penolakan pesanan. Tandai jika waktu trip perlu didiskusikan atau dijadwalkan ulang bersama customer.</p>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="{{ $labelCls }}">Tanggal Berangkat</label>
                                <input type="date" name="private_departure_date"
                                       value="{{ old('private_departure_date', $pb->private_departure_date?->format('Y-m-d')) }}"
                                       required class="{{ $inputCls }}">
                            </div>
                            <div>
                                <label class="{{ $labelCls }}">Tanggal Kembali</label>
                                <input type="date" name="private_return_date"
                                       value="{{ old('private_return_date', ($pb->private_return_date ?? $pb->private_departure_date)?->format('Y-m-d')) }}"
                                       required class="{{ $inputCls }}">
                            </div>
                        </div>
                        <p class="-mt-2 text-[10px] text-slate-400">
                            Sesuaikan tanggal keberangkatan &amp; kepulangan di atas apabila sudah ada kesepakatan waktu baru dengan customer sebelum klik ACC.
                        </p>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="p_vehicle" class="{{ $labelCls }}">Armada Terjadwal</label>
                                <select id="p_vehicle" name="vehicle_id" class="{{ $inputCls }}">
                                    <option value="">Belum ditentukan</option>
                                    @foreach ($vehicles as $v)
                                        <option value="{{ $v->id }}" @selected((int) old('vehicle_id', $pb->vehicle_id) === $v->id)>{{ $v->name }} ({{ $v->seats }} kursi)</option>
                                    @endforeach
                                </select>
                                @error('vehicle_id')
                                    <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="p_driver" class="{{ $labelCls }}">Driver / Tour Leader</label>
                                <input id="p_driver" type="text" name="driver_name" maxlength="120" placeholder="Nama driver" value="{{ old('driver_name', $pb->driver_name ?? '') }}" class="{{ $inputCls }}">
                                @error('driver_name')
                                    <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div>
                            <label for="p_vehicle_unit" class="{{ $labelCls }}">Plat Unit <span class="font-normal text-slate-400">(opsional)</span></label>
                            <select id="p_vehicle_unit" name="vehicle_unit_id" class="{{ $inputCls }}">
                                <option value="">Otomatis pilih unit bebas</option>
                                @foreach ($vehicleUnits as $unit)
                                    <option
                                        value="{{ $unit->id }}"
                                        data-vehicle-id="{{ $unit->vehicle_id }}"
                                        @selected((int) old('vehicle_unit_id', $pb->vehicle_unit_id) === $unit->id)
                                    >{{ $unit->plate_number }} &middot; {{ $unit->vehicle?->name }}</option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-[10px] text-slate-400">
                                Kosongkan agar sistem memilih unit bebas secara otomatis. Pilih plat hanya jika ingin override.
                            </p>
                            @error('vehicle_unit_id')
                                <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="{{ $labelCls }}">Catatan / Pesan Diskusi Jadwal untuk Customer</label>
                            <textarea name="private_schedule_notes" rows="3"
                                      placeholder="Tulis alasan penyesuaian waktu, usulan tanggal alternatif, atau konfirmasi kesiapan jadwal..."
                                      class="{{ $inputCls }}">{{ old('private_schedule_notes', $pb->private_schedule_notes) }}</textarea>
                        </div>

                        @if ($pb->private_schedule_reviewed_at)
                            <p class="text-[11px] text-slate-400">
                                Terakhir ditinjau oleh <span class="font-bold text-slate-600">{{ $pb->scheduleReviewer?->name ?? 'Admin' }}</span>
                                pada {{ $pb->private_schedule_reviewed_at->translatedFormat('d M Y, H:i') }} WIB.
                            </p>
                        @endif

                        <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-teal-700 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-teal-800 cursor-pointer">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            Simpan Status &amp; Jadwal Private Trip
                        </button>
                    </form>
                @elseif ($selectedTrip)
                    @php
                        $t = $selectedTrip;
                        $tripCode = 'TRIP-' . $t->departure_date->format('Ymd') . '-' . str_pad($t->id, 2, '0', STR_PAD_LEFT);
                    @endphp

                    <div class="flex items-start gap-3 rounded-2xl border border-teal-600/15 bg-teal-50/60 p-4">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-teal-700 text-white">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M4 22V4a1 1 0 011-1h14l-3 5 3 5H5"/></svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-1.5">
                                    <span class="rounded-md bg-teal-700 px-1.5 py-0.5 text-[9px] font-extrabold uppercase tracking-wider text-white">Sharing Trip</span>
                                    <span class="text-[10px] font-extrabold tracking-wider text-teal-700">{{ $tripCode }}</span>
                                </div>
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-extrabold ring-1 {{ $statusTone[$t->status] ?? $statusTone['available'] }}">{{ $t->status_label }}</span>
                            </div>
                            <h3 class="mt-1 text-sm font-extrabold leading-snug text-slate-900">{{ $t->package->name ?? 'Trip Khusus' }}</h3>
                            <p class="text-[11px] text-slate-500">{{ $t->batch_name }}</p>
                        </div>
                    </div>

                    <form action="{{ route('admin.trips.update', $t) }}" method="POST" class="mt-5 space-y-4">
                        @csrf
                        @method('PUT')

                        <div>
                            <label for="f_package" class="{{ $labelCls }}">Rute Ekspedisi (Paket)</label>
                            <select id="f_package" name="package_id" required class="{{ $inputCls }}">
                                @foreach ($packages as $p)
                                    <option value="{{ $p->id }}" data-days="{{ $p->durationInDays() }}" data-duration="{{ $p->duration }}" @selected((int) old('package_id', $t->package_id) === $p->id)>{{ $p->name }} ({{ $p->duration }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="f_batch" class="{{ $labelCls }}">Nama Batch</label>
                            <input id="f_batch" type="text" name="batch_name" required maxlength="150" value="{{ old('batch_name', $t->batch_name) }}" class="{{ $inputCls }}">
                        </div>

                        <div class="space-y-1">
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label for="f_dep" class="{{ $labelCls }}">Tanggal Berangkat</label>
                                    <input id="f_dep" type="date" name="departure_date" required value="{{ old('departure_date', $t->departure_date->format('Y-m-d')) }}" class="{{ $inputCls }}">
                                </div>
                                <div>
                                    <label for="f_ret" class="{{ $labelCls }}">Tanggal Kembali (Otomatis)</label>
                                    <input id="f_ret" type="date" name="return_date" value="{{ old('return_date', $t->return_date?->format('Y-m-d')) }}" class="{{ $inputCls }}">
                                </div>
                            </div>
                            <p id="edit_duration_hint" class="text-[11px] font-semibold text-teal-700 pt-0.5"></p>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="f_time" class="{{ $labelCls }}">Jam Berangkat</label>
                                <input id="f_time" type="time" name="departure_time" value="{{ old('departure_time', $t->departure_time) }}" class="{{ $inputCls }}">
                            </div>
                            <div>
                                <label for="f_quota" class="{{ $labelCls }}">Kuota Kursi (Pax)</label>
                                <input id="f_quota" type="number" name="quota" required min="1" max="500" value="{{ old('quota', $t->quota) }}" class="{{ $inputCls }}">
                            </div>
                        </div>

                        <div>
                            <label for="f_meeting" class="{{ $labelCls }}">Titik Kumpul</label>
                            <input id="f_meeting" type="text" name="meeting_point" maxlength="200" placeholder="Cth: Terminal 1 Bandara Juanda (Gate 2B)" value="{{ old('meeting_point', $t->meeting_point) }}" class="{{ $inputCls }}">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="f_vehicle" class="{{ $labelCls }}">Armada Terjadwal</label>
                                <select id="f_vehicle" name="vehicle_id" class="{{ $inputCls }}">
                                    <option value="">Belum ditentukan</option>
                                    @foreach ($vehicles as $v)
                                        <option value="{{ $v->id }}" @selected((int) old('vehicle_id', $t->vehicle_id) === $v->id)>{{ $v->name }} ({{ $v->seats }} kursi)</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="f_driver" class="{{ $labelCls }}">Driver / Tour Leader</label>
                                <input id="f_driver" type="text" name="driver_name" maxlength="120" placeholder="Nama driver" value="{{ old('driver_name', $t->driver_name) }}" class="{{ $inputCls }}">
                            </div>
                        </div>

                        <div>
                            <label for="f_vehicle_unit" class="{{ $labelCls }}">Plat Unit <span class="font-normal text-slate-400">(opsional)</span></label>
                            <select id="f_vehicle_unit" name="vehicle_unit_id" class="{{ $inputCls }}">
                                <option value="">Otomatis pilih unit bebas</option>
                                @foreach ($vehicleUnits as $unit)
                                    <option
                                        value="{{ $unit->id }}"
                                        data-vehicle-id="{{ $unit->vehicle_id }}"
                                        @selected((int) old('vehicle_unit_id', $t->vehicle_unit_id) === $unit->id)
                                    >{{ $unit->plate_number }} &middot; {{ $unit->vehicle?->name }}</option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-[10px] text-slate-400">
                                Kosongkan agar sistem memilih unit bebas secara otomatis. Pilih plat hanya jika ingin override.
                            </p>
                            @error('vehicle_unit_id')
                                <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div class="rounded-xl border border-slate-100 bg-slate-50 p-3">
                                <span class="{{ $labelCls }} !mb-1">Harga Per Pax</span>
                                <span class="text-sm font-black text-slate-800">{{ $rp($selectedPrice) }}</span>
                            </div>
                            <div class="rounded-xl border border-slate-100 bg-slate-50 p-3">
                                <span class="{{ $labelCls }} !mb-1">Total Nilai Paket</span>
                                <span class="text-sm font-black text-teal-800">{{ $rp($selectedTotal) }}</span>
                                <span class="block text-[10px] text-slate-400">{{ $t->booked_seats }} pax terpesan</span>
                            </div>
                        </div>

                        <div>
                            <label for="f_status" class="{{ $labelCls }}">Status Operasional Trip</label>
                            <select id="f_status" name="status" class="{{ $inputCls }} font-bold">
                                @foreach ($statusLabels as $val => $label)
                                    <option value="{{ $val }}" @selected(old('status', $t->status) === $val)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-[10px] text-slate-400">Status Tersedia / Hampir Penuh / Penuh dihitung otomatis dari okupansi kursi.</p>
                        </div>

                        <div class="grid grid-cols-2 gap-3 pt-1">
                            <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-teal-700 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-teal-800 cursor-pointer">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                Simpan Perubahan
                            </button>
                            <a href="{{ route('admin.manifest.index', ['trip_id' => $t->id]) }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 transition hover:border-teal-600/40 hover:text-teal-800">
                                Buka Manifes
                            </a>
                        </div>
                    </form>

                    <div class="mt-4 flex items-center justify-between gap-3 border-t border-slate-100 pt-4">
                        <form action="{{ route('admin.trips.quick-add-batch') }}" method="POST">
                            @csrf
                            <input type="hidden" name="trip_id" value="{{ $t->id }}">
                            <button type="submit" class="text-[11px] font-extrabold text-teal-700 hover:text-teal-900 hover:underline cursor-pointer">+ Duplikat ke Pekan Depan</button>
                        </form>
                        <form action="{{ route('admin.trips.destroy', $t) }}" method="POST" onsubmit="return confirm('Hapus jadwal trip ini? Tindakan ini tidak dapat dibatalkan.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-[11px] font-bold text-slate-400 hover:text-rose-600 transition cursor-pointer">Hapus Trip</button>
                        </form>
                    </div>
                @else
                    <div class="rounded-xl border border-dashed border-slate-300 p-10 text-center text-xs text-slate-400">
                        Pilih trip pada kalender untuk melihat detail dan mengedit jadwalnya.
                    </div>
                @endif
            </div>
        </section>
    </div>

    {{-- LOG ARMADA --}}
    <section class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-2xs" aria-label="Log armada aktif">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-teal-50 text-teal-700">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M3 13l2-6a2 2 0 012-1.4h10A2 2 0 0119 7l2 6v5h-2M3 13v5h2m0-5h14M7 18a2 2 0 104 0m4 0a2 2 0 104 0"/></svg>
                </span>
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Log Armada Aktif Hari Ini &amp; Cadangan Garasi</h2>
                    <p class="text-[11px] text-slate-400">Berdasarkan unit fisik yang dipakai trip atau booking sewa hari ini</p>
                </div>
            </div>
            <div class="flex items-center gap-2 text-[11px] font-bold">
                <span class="rounded-full bg-teal-50 px-2.5 py-1 text-teal-700 ring-1 ring-teal-600/20">{{ $onDuty->count() }} Unit On Duty</span>
                <span class="rounded-full bg-sky-50 px-2.5 py-1 text-sky-700 ring-1 ring-sky-600/20">{{ $standby->count() }} Standby</span>
            </div>
        </div>

        <div class="mt-4 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
            @foreach ($onDuty as $i => $unit)
                @php
                    $usage = $usageByUnit[$unit->id] ?? null;
                    $usageLabel = $usage instanceof \App\Models\Trip
                        ? ($usage->package?->name ?? $usage->batch_name)
                        : ($usage instanceof \App\Models\Booking
                            ? 'Booking ' . $usage->booking_code
                            : 'Sedang bertugas');
                @endphp
                <div class="flex items-center gap-3 rounded-xl border border-slate-100 bg-slate-50/60 p-3">
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-white text-xs font-black text-slate-700 ring-1 ring-slate-200">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-xs font-extrabold text-slate-900">{{ $unit->plate_number }} <span class="font-semibold text-slate-500">· {{ $unit->vehicle?->name }}</span></p>
                        <p class="truncate text-[11px] text-slate-400">{{ $usageLabel }}</p>
                    </div>
                    <span class="rounded-full bg-teal-100 px-2 py-0.5 text-[9px] font-extrabold text-teal-800">On Duty</span>
                </div>
            @endforeach
            @foreach ($standby as $unit)
                <div class="flex items-center gap-3 rounded-xl border border-slate-100 bg-white p-3">
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-slate-50 text-xs font-black text-slate-400 ring-1 ring-slate-200">R{{ $loop->iteration }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-xs font-extrabold text-slate-900">{{ $unit->plate_number }} <span class="font-semibold text-slate-500">· {{ $unit->vehicle?->name }}</span></p>
                        <p class="truncate text-[11px] text-slate-400">{{ $unit->vehicle?->seats ?? '-' }} kursi · siap ditugaskan</p>
                    </div>
                    <span class="rounded-full bg-sky-100 px-2 py-0.5 text-[9px] font-extrabold text-sky-800">Standby</span>
                </div>
            @endforeach
            @if ($onDuty->isEmpty() && $standby->isEmpty())
                <div class="col-span-full rounded-xl border border-dashed border-slate-300 p-6 text-center text-xs text-slate-400">Belum ada data armada aktif.</div>
            @endif
        </div>
    </section>
</div>

{{-- MODAL: TAMBAH JADWAL TRIP BARU --}}
@php $quickOpen = $errors->any() && old('_from') === 'quick'; @endphp
<div id="modalQuickTrip" class="{{ $quickOpen ? '' : 'hidden' }} fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs p-3 sm:p-4" role="dialog" aria-modal="true" aria-labelledby="quickTripTitle">
    <div class="mx-auto my-4 w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-4 sm:p-6 shadow-2xl">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h3 id="quickTripTitle" class="text-lg font-extrabold text-slate-900">Tambah Jadwal Trip Baru</h3>
                <p class="mt-1 text-xs text-slate-500">Jadwal langsung tampil di booking customer. Tanggal pulang mengikuti durasi paket.</p>
            </div>
            <button type="button" data-quick-close class="text-2xl font-bold leading-none text-slate-400 hover:text-slate-600" aria-label="Tutup">&times;</button>
        </div>

        @if ($quickOpen)
            <div class="mt-3 rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs font-semibold text-rose-700">
                @foreach ($errors->all() as $err)<p>{{ $err }}</p>@endforeach
            </div>
        @endif

        <form action="{{ route('admin.trips.store') }}" method="POST" class="mt-4 space-y-4">
            @csrf
            <input type="hidden" name="_from" value="quick">
            <div>
                <label for="q_package" class="{{ $labelCls }}">Rute Ekspedisi (Paket)</label>
                <select id="q_package" name="package_id" required class="{{ $inputCls }}">
                    @foreach ($packages as $p)
                        <option value="{{ $p->id }}" @selected((int) old('package_id') === $p->id)>{{ $p->name }} ({{ $p->duration }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="q_batch" class="{{ $labelCls }}">Nama Batch</label>
                <input id="q_batch" type="text" name="batch_name" required maxlength="150" value="{{ old('batch_name') }}" placeholder="Cth: Batch Januari 2027" class="{{ $inputCls }}">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label for="q_dep" class="{{ $labelCls }}">Tanggal Berangkat</label>
                    <input id="q_dep" type="date" name="departure_date" required min="{{ now()->toDateString() }}" value="{{ old('departure_date') }}" class="{{ $inputCls }}">
                </div>
                <div>
                    <label for="q_time" class="{{ $labelCls }}">Jam</label>
                    <input id="q_time" type="time" name="departure_time" value="{{ old('departure_time') }}" class="{{ $inputCls }}">
                </div>
                <div>
                    <label for="q_quota" class="{{ $labelCls }}">Kuota</label>
                    <input id="q_quota" type="number" name="quota" required min="1" max="500" value="{{ old('quota', 15) }}" class="{{ $inputCls }}">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="q_vehicle" class="{{ $labelCls }}">Armada (opsional)</label>
                    <select id="q_vehicle" name="vehicle_id" class="{{ $inputCls }}">
                        <option value="">Belum ditentukan</option>
                        @foreach ($vehicles as $v)
                            <option value="{{ $v->id }}" @selected((int) old('vehicle_id') === $v->id)>{{ $v->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="q_vehicle_unit" class="{{ $labelCls }}">Plat (opsional)</label>
                    <select id="q_vehicle_unit" name="vehicle_unit_id" class="{{ $inputCls }}">
                        <option value="">Belum dialokasikan</option>
                        @foreach ($vehicleUnits as $u)
                            <option value="{{ $u->id }}" data-vehicle-id="{{ $u->vehicle_id }}" @selected((int) old('vehicle_unit_id') === $u->id)>{{ $u->plate_number }} · {{ $u->vehicle?->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="q_driver" class="{{ $labelCls }}">Sopir / Tour Leader</label>
                    <input id="q_driver" type="text" name="driver_name" maxlength="120" value="{{ old('driver_name') }}" class="{{ $inputCls }}">
                </div>
                <div>
                    <label for="q_meeting" class="{{ $labelCls }}">Titik Kumpul</label>
                    <input id="q_meeting" type="text" name="meeting_point" maxlength="200" value="{{ old('meeting_point') }}" class="{{ $inputCls }}">
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" data-quick-close class="rounded-xl px-4 py-2 text-xs font-bold text-slate-500 transition hover:bg-slate-100 cursor-pointer">Batal</button>
                <button type="submit" class="rounded-xl bg-teal-700 px-5 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-teal-800 cursor-pointer">Simpan Jadwal</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const params = new URLSearchParams(window.location.search);
        const hasErrors = {{ $errors->any() ? 'true' : 'false' }};
        const initial = (params.get('tab') === 'list') ? 'list' : 'detail';
        const tabs = document.querySelectorAll('.trip-tab');
        const panels = { list: document.getElementById('tab-list'), detail: document.getElementById('tab-detail') };

        function show(name) {
            const u = new URL(window.location.href);
            u.searchParams.set('tab', name);
            history.replaceState(null, '', u);
            Object.entries(panels).forEach(([key, el]) => el.classList.toggle('hidden', key !== name));
            tabs.forEach((btn) => {
                const active = btn.dataset.tab === name;
                btn.classList.toggle('bg-teal-700', active);
                btn.classList.toggle('text-white', active);
                btn.classList.toggle('text-slate-500', !active);
                btn.classList.toggle('hover:bg-slate-100', !active);
            });
        }

        tabs.forEach((btn) => btn.addEventListener('click', () => show(btn.dataset.tab)));
        show(hasErrors ? 'detail' : initial);

        // Auto-sync return_date to package duration
        const fPkg = document.getElementById('f_package');
        const fDep = document.getElementById('f_dep');
        const fRet = document.getElementById('f_ret');
        const editHint = document.getElementById('edit_duration_hint');

        function syncEditTripDates() {
            if (!fPkg || !fDep || !fRet) return;
            const opt = fPkg.options[fPkg.selectedIndex];
            if (!opt) return;

            const days = parseInt(opt.dataset.days, 10) || 1;
            const durationLabel = opt.dataset.duration || (days + ' Hari');

            if (fDep.value) {
                const depDate = new Date(fDep.value + 'T00:00:00');
                if (!isNaN(depDate.getTime())) {
                    const retDate = new Date(depDate);
                    retDate.setDate(retDate.getDate() + (days - 1));
                    const yyyy = retDate.getFullYear();
                    const mm = String(retDate.getMonth() + 1).padStart(2, '0');
                    const dd = String(retDate.getDate()).padStart(2, '0');
                    fRet.value = `${yyyy}-${mm}-${dd}`;
                    if (editHint) {
                        editHint.textContent = `✓ Terikat Durasi Paket: ${durationLabel} (Rentang ${days} Hari: ${fDep.value} s/d ${fRet.value})`;
                    }
                }
            } else if (editHint) {
                editHint.textContent = `Durasi paket terpilih: ${durationLabel} (${days} Hari)`;
            }
        }

        if (fPkg && fDep) {
            fPkg.addEventListener('change', syncEditTripDates);
            fDep.addEventListener('change', syncEditTripDates);
            syncEditTripDates();
        }

        // Tampilkan hanya plat milik tipe armada yang dipilih.
        function bindVehicleUnitFilter(vehicleIdInput, unitIdInput) {
            const vehicleEl = document.getElementById(vehicleIdInput);
            const unitEl = document.getElementById(unitIdInput);
            if (!vehicleEl || !unitEl) return;

            function sync() {
                const vehicleId = vehicleEl.value;
                let selectedWasHidden = false;

                Array.from(unitEl.options).forEach((option, index) => {
                    if (index === 0) return;

                    const matches = !vehicleId || option.dataset.vehicleId === vehicleId;
                    option.hidden = !matches;
                    option.disabled = !matches;

                    if (!matches && option.selected) {
                        selectedWasHidden = true;
                    }
                });

                if (selectedWasHidden) {
                    unitEl.value = '';
                }
            }

            vehicleEl.addEventListener('change', sync);
            sync();
        }

        bindVehicleUnitFilter('f_vehicle', 'f_vehicle_unit');
        bindVehicleUnitFilter('p_vehicle', 'p_vehicle_unit');
        bindVehicleUnitFilter('q_vehicle', 'q_vehicle_unit');

        const quickModal = document.getElementById('modalQuickTrip');
        document.querySelectorAll('[data-quick-close]').forEach((b) => b.addEventListener('click', () => quickModal.classList.add('hidden')));
        quickModal?.addEventListener('click', (e) => { if (e.target === quickModal) quickModal.classList.add('hidden'); });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') quickModal?.classList.add('hidden'); });
    })();
</script>
@include('admin.partials.live-refresh', ['mode' => 'reload', 'guardSelector' => '#modalQuickTrip:not(.hidden)'])
@endpush
