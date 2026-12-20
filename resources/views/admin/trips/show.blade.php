@extends('layouts.admin')

@section('title', $selectedTrip ? 'Detail Trip' : 'Detail Private Trip')

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');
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
    $inputCls = 'w-full text-xs sm:text-sm bg-white border border-slate-200 rounded-xl px-3 py-2.5 text-slate-800 focus:outline-none focus:border-teal-600 focus:ring-2 focus:ring-teal-600/15 transition';
    $labelCls = 'block text-[10px] font-extrabold uppercase tracking-wider text-slate-400 mb-1.5';

    $isTrip = (bool) $selectedTrip;
    $depDate = $isTrip ? $selectedTrip->departure_date : $selectedPrivateBooking->private_departure_date;
    $retDate = $isTrip ? $selectedTrip->return_date : $selectedPrivateBooking->private_return_date;
    $backUrl = route('admin.trips.index', ['month' => $depDate?->format('Y-m')]);
    $pkgName = $isTrip ? ($selectedTrip->package->name ?? $selectedTrip->batch_name) : ($selectedPrivateBooking->package->name ?? 'Private Trip');
@endphp

<div class="space-y-5 sm:space-y-6">

    {{-- HEADER --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0">
            <nav class="mb-1 flex flex-wrap items-center gap-x-2 text-[11px] font-bold uppercase tracking-wider text-slate-400" aria-label="Breadcrumb">
                <a href="{{ route('admin.trips.index') }}" class="hover:text-teal-700">Jadwal &amp; Detail Trip</a>
                <span>/</span>
                <span class="text-teal-700">{{ $isTrip ? 'Detail Sharing Trip' : 'Detail Private Trip' }}</span>
            </nav>
            <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight text-slate-900 break-words">{{ $pkgName }}</h1>
            <p class="mt-0.5 text-xs text-slate-500">
                {{ $depDate?->translatedFormat('d F Y') }}@if ($retDate && $retDate->ne($depDate)) – {{ $retDate->translatedFormat('d F Y') }}@endif
                @if ($isTrip) · {{ $selectedTrip->batch_name }} @else · {{ $selectedPrivateBooking->customer_name }} @endif
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ $backUrl }}" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 shadow-2xs transition hover:border-teal-600/40 hover:text-teal-800">&larr; Kembali ke Kalender</a>
            @if ($isTrip)
                <a href="{{ route('admin.manifest.index', ['trip_id' => $selectedTrip->id]) }}" class="inline-flex items-center gap-1.5 rounded-xl bg-teal-700 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-teal-800">Buka Manifes</a>
            @else
                <a href="{{ route('admin.manifest.index', ['category' => 'private', 'booking_id' => $selectedPrivateBooking->id]) }}" class="inline-flex items-center gap-1.5 rounded-xl bg-teal-700 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-teal-800">Buka Manifes</a>
            @endif
        </div>
    </div>

    @if (session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-700">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700">
            @foreach ($errors->all() as $err)<p>{{ $err }}</p>@endforeach
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6 items-start">
        {{-- RINGKASAN (di atas pada mobile) --}}
        <aside class="lg:col-span-4 lg:order-2 space-y-4 min-w-0">
            @if ($isTrip)
                @php $t = $selectedTrip; @endphp
                <section class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-2xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="{{ $labelCls }} !mb-0">Kapasitas Kursi</span>
                        <span class="rounded-full px-2 py-0.5 text-[10px] font-extrabold ring-1 {{ $statusTone[$t->status] ?? $statusTone['available'] }}">{{ $t->status_label }}</span>
                    </div>
                    <div class="mt-2 flex items-end gap-1">
                        <span class="text-3xl font-black tracking-tight text-slate-900">{{ $t->booked_seats }}</span>
                        <span class="pb-1 text-sm font-bold text-slate-400">/ {{ $t->quota }} kursi</span>
                    </div>
                    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-teal-600" style="width: {{ $t->percentage_booked }}%"></div></div>
                    <p class="mt-1.5 text-[11px] text-slate-400">Sisa {{ $t->remaining_seats }} kursi · {{ $t->percentage_booked }}% terisi</p>
                    <dl class="mt-4 grid grid-cols-2 gap-3 border-t border-slate-100 pt-4 text-xs">
                        <div><dt class="{{ $labelCls }} !mb-0.5">Berangkat</dt><dd class="font-extrabold text-slate-800">{{ $t->departure_date->translatedFormat('d M Y') }}</dd><dd class="font-mono text-slate-500">{{ $t->departure_time ?: '--:--' }}</dd></div>
                        <div><dt class="{{ $labelCls }} !mb-0.5">Pendapatan</dt><dd class="font-extrabold text-teal-700">{{ $rp($selectedTotal) }}</dd><dd class="text-slate-500">{{ $rp($selectedPrice) }}/pax</dd></div>
                        <div class="col-span-2"><dt class="{{ $labelCls }} !mb-0.5">Armada &amp; Sopir</dt><dd class="font-bold text-slate-800">{{ $t->vehicle->name ?? 'Armada belum ditentukan' }} · <span class="font-mono">{{ $t->vehicleUnit?->plate_number ?? 'Plat belum dialokasikan' }}</span></dd><dd class="text-slate-500">{{ $t->driver_name ?: 'Sopir belum ditentukan' }}</dd></div>
                        <div class="col-span-2"><dt class="{{ $labelCls }} !mb-0.5">Titik Kumpul</dt><dd class="font-bold text-slate-800">{{ $t->meeting_point ?: 'Belum diinformasikan' }}</dd></div>
                    </dl>
                </section>

                <section class="rounded-2xl border border-slate-200/90 bg-white shadow-2xs">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3">
                        <h2 class="text-sm font-extrabold text-slate-900">Pemesan ({{ $tripBookings->count() }})</h2>
                        <span class="text-[11px] font-bold text-slate-400">{{ $tripBookings->sum('pax') }} pax</span>
                    </div>
                    <ul class="max-h-80 divide-y divide-slate-100 overflow-y-auto">
                        @forelse ($tripBookings as $b)
                            <li class="flex items-center justify-between gap-3 px-5 py-2.5 text-xs">
                                <div class="min-w-0">
                                    <p class="truncate font-extrabold text-slate-900">{{ $b->customer_name }}</p>
                                    <p class="font-mono text-[10px] font-bold text-teal-700">#{{ $b->booking_code }}</p>
                                </div>
                                <div class="shrink-0 text-right">
                                    <p class="font-bold text-slate-700">{{ $b->pax }} pax</p>
                                    <p class="text-[10px] font-semibold {{ $b->payment_status === 'paid' ? 'text-emerald-600' : 'text-amber-600' }}">{{ ['paid' => 'Lunas', 'partial' => 'Bayar DP'][$b->payment_status] ?? 'Belum bayar' }}</p>
                                </div>
                            </li>
                        @empty
                            <li class="px-5 py-8 text-center text-xs text-slate-400">Belum ada pemesan pada trip ini.</li>
                        @endforelse
                    </ul>
                </section>
            @else
                @php $pb = $selectedPrivateBooking; $pStatus = $pb->private_schedule_status ?: \App\Models\Booking::PRIVATE_SCHEDULE_PENDING; @endphp
                <section class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-2xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="{{ $labelCls }} !mb-0">Status Jadwal</span>
                        <span class="rounded-full px-2 py-0.5 text-[10px] font-extrabold ring-1 {{ $privateStatusTone[$pStatus] ?? $privateStatusTone[\App\Models\Booking::PRIVATE_SCHEDULE_PENDING] }}">{{ $pb->private_schedule_status_label }}</span>
                    </div>
                    <dl class="mt-4 grid grid-cols-2 gap-3 text-xs">
                        <div><dt class="{{ $labelCls }} !mb-0.5">Pemesan</dt><dd class="font-extrabold text-slate-800">{{ $pb->customer_name }}</dd><dd class="font-mono text-slate-500">{{ $pb->customer_phone }}</dd></div>
                        <div><dt class="{{ $labelCls }} !mb-0.5">Peserta</dt><dd class="font-extrabold text-slate-800">{{ $pb->pax }} pax</dd><dd class="font-mono text-teal-700">#{{ $pb->booking_code }}</dd></div>
                        <div class="col-span-2"><dt class="{{ $labelCls }} !mb-0.5">Total Tagihan</dt><dd class="font-extrabold text-teal-700">{{ $pb->formatted_total_price }}</dd></div>
                        <div class="col-span-2"><dt class="{{ $labelCls }} !mb-0.5">Penjemputan</dt><dd class="font-bold text-slate-800">{{ $pb->pickup_location ?: 'Belum diinformasikan' }}</dd></div>
                    </dl>
                </section>
            @endif
        </aside>

        {{-- FORM DETAIL & KELOLA --}}
        <section class="lg:col-span-8 lg:order-1 min-w-0 rounded-2xl border border-slate-200/90 bg-white p-4 sm:p-6 shadow-2xs" aria-label="Detail &amp; kelola trip">
            @include('admin.trips._detail')
        </section>
    </div>
</div>
@endsection

@push('scripts')
@include('admin.trips._scripts')
@endpush
