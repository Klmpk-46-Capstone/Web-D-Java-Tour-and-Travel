@extends('layouts.admin')

@section('title', 'Detail Jadwal Armada - #' . $booking->booking_code)

@section('content')
@php
    $isPrivate = $booking->isPrivateTrip();
    $typeLabel = $isPrivate ? 'Private Trip' : 'Sewa Armada';

    $start = \Illuminate\Support\Carbon::parse($booking->travel_departure_date)->startOfDay();
    $end = \Illuminate\Support\Carbon::parse($booking->travel_return_date ?? $booking->travel_departure_date)->startOfDay();
    $duration = max(1, $start->diffInDays($end) + 1);
    $today = \Illuminate\Support\Carbon::today();

    $vehicleName = $booking->vehicleUnit?->vehicle?->name ?? $booking->vehicle?->name ?? $booking->selected_armada ?? '-';
    $plateNumber = $booking->vehicleUnit?->plate_number ?? '-';
    $driverName = $booking->driver_name ?: 'Belum ditentukan';
    $serviceName = $isPrivate ? ($booking->package?->name ?? 'Private Trip') : $vehicleName;
    $timeLabel = ! $isPrivate && $booking->pickup_details ? $booking->pickup_details . ' WIB' : null;

    $statusLabel = $end->lt($today) ? 'Selesai' : ($start->lte($today) ? 'Berlangsung' : 'Terjadwal');
    $statusBadgeClass = $end->lt($today) ? 'bg-slate-600 text-white' : ($start->lte($today) ? 'bg-amber-600 text-white' : 'bg-teal-700 text-white');

    $paidAmount = (int) $booking->transactions
        ->filter(fn ($t) => in_array(strtolower((string) $t->status), ['success', 'paid', 'settled', 'settlement', 'completed', 'capture'], true))
        ->sum('amount');
    $totalPrice = (int) $booking->total_price;
    $remainingAmount = max(0, $totalPrice - $paidAmount);

    $paymentLabel = [
        'paid' => 'Lunas',
        'partial' => 'DP Dibayar',
        'refunded' => 'Refunded',
        'pending' => 'Belum Bayar',
        'unpaid' => 'Belum Bayar',
    ][strtolower((string) $booking->payment_status)] ?? ucfirst((string) $booking->payment_status);
@endphp

<div class="space-y-6">
    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-[11px] font-bold tracking-wider text-slate-400 uppercase mb-1">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-teal-700 no-underline">OPERASIONAL PUSAT</a>
                <span>/</span>
                <a href="{{ route('admin.fleet-schedules.index') }}" class="hover:text-teal-700 no-underline">JADWAL ARMADA</a>
                <span>/</span>
                <span class="text-teal-700">{{ $plateNumber }}</span>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">
                    Detail Jadwal #{{ $booking->booking_code }}
                </h1>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $isPrivate ? 'bg-sky-700' : 'bg-slate-800' }} text-white">
                    {{ $typeLabel }}
                </span>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $statusBadgeClass }}">
                    {{ $statusLabel }}
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-1">
                {{ $serviceName }} &middot; {{ $booking->customer_name }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.fleet-schedules.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 transition no-underline">
                ← Jadwal Armada
            </a>
            @if ($isPrivate)
                <a href="{{ route('admin.trips.index', ['month' => $start->format('Y-m'), 'private_booking_id' => $booking->id, 'tab' => 'detail']) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-teal-700 text-white hover:bg-teal-800 transition no-underline">
                    Kelola Jadwal Trip
                </a>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- KOLOM KIRI: INFORMASI LAYANAN & PEMESAN --}}
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs">
                <h2 class="text-sm font-extrabold text-slate-900 mb-4">Informasi Layanan &amp; Jadwal</h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div class="rounded-xl bg-slate-50 p-3.5 border border-slate-200">
                        <div class="text-slate-500 font-semibold">Layanan</div>
                        <div class="text-sm font-extrabold text-slate-900 mt-1">{{ $serviceName }}</div>
                        <div class="mt-1 flex flex-wrap items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold border {{ $isPrivate ? 'bg-sky-50 text-sky-800 border-sky-200' : 'bg-slate-100 text-slate-800 border-slate-300' }}">
                                {{ $typeLabel }}
                            </span>
                            @if ($isPrivate)
                                <span class="text-slate-500 font-semibold">{{ $booking->include_tour_guide ? '+ Tour Guide' : 'Tanpa Tour Guide' }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="rounded-xl bg-slate-50 p-3.5 border border-slate-200">
                        <div class="text-slate-500 font-semibold">{{ $isPrivate ? 'Tanggal Keberangkatan' : 'Tanggal Sewa' }}</div>
                        <div class="text-sm font-extrabold text-slate-900 mt-1">
                            {{ $start->translatedFormat('d M Y') }}
                            @if ($end->gt($start))
                                – {{ $end->translatedFormat('d M Y') }}
                            @endif
                        </div>
                        <div class="text-slate-600 mt-0.5">
                            Durasi: <span class="font-bold text-slate-800">{{ $duration }} hari</span>
                            @if ($timeLabel)
                                &middot; Jam: <span class="font-bold text-slate-800">{{ $timeLabel }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="rounded-xl bg-slate-50 p-3.5 border border-slate-200">
                        <div class="text-slate-500 font-semibold">Armada &amp; Supir</div>
                        <div class="text-sm font-extrabold text-slate-900 mt-1">
                            {{ $vehicleName }}
                            <span class="font-mono text-teal-700">({{ $plateNumber }})</span>
                        </div>
                        <div id="driverDisplayBox" class="text-slate-600 mt-0.5 flex flex-wrap items-center gap-2">
                            <span>Supir: <span class="font-bold text-slate-800">{{ $driverName }}</span></span>
                            {{-- Supir private trip diatur di Jadwal & Detail Trip, jadi tombolnya hanya untuk sewa armada. --}}
                            @unless ($isPrivate)
                                <button
                                    type="button"
                                    id="toggleDriverEditBtn"
                                    class="inline-flex items-center rounded-md border px-2 py-0.5 text-[11px] font-bold transition cursor-pointer {{ $booking->driver_name ? 'border-slate-300 bg-white text-slate-700 hover:border-teal-700 hover:text-teal-700' : 'border-teal-200 bg-teal-50 text-teal-700 hover:bg-teal-100' }}"
                                >
                                    {{ $booking->driver_name ? 'Edit Driver' : '+ Tambah Driver' }}
                                </button>
                            @endunless
                        </div>
                        @unless ($isPrivate)
                            <form
                                id="driverEditForm"
                                action="{{ route('admin.bookings.update-driver', $booking) }}"
                                method="POST"
                                class="mt-2 hidden flex flex-wrap items-center gap-2"
                            >
                                @csrf
                                @method('PATCH')
                                <input
                                    id="bookingDriverInput"
                                    type="text"
                                    name="driver_name"
                                    maxlength="120"
                                    value="{{ old('driver_name', $booking->driver_name ?? '') }}"
                                    placeholder="Masukkan nama supir..."
                                    aria-label="Nama supir"
                                    class="min-w-0 flex-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-900 focus:border-teal-700 focus:outline-none"
                                >
                                <button type="submit" class="rounded-lg bg-teal-700 px-3 py-1.5 text-xs font-bold text-white hover:bg-teal-800 transition cursor-pointer">
                                    Simpan
                                </button>
                                <button type="button" id="cancelDriverEditBtn" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-bold text-slate-600 hover:bg-slate-50 transition cursor-pointer">
                                    Batal
                                </button>
                            </form>
                        @endunless
                    </div>

                    <div class="rounded-xl bg-slate-50 p-3.5 border border-slate-200">
                        <div class="text-slate-500 font-semibold">Peserta &amp; Penjemputan</div>
                        <div class="text-sm font-extrabold text-slate-900 mt-1">{{ $booking->pax }} Orang</div>
                        <div class="text-slate-600 mt-0.5">{{ $booking->pickup_location ?: 'Lokasi belum ditentukan' }}</div>
                        @if ($isPrivate && $booking->pickup_details)
                            <div class="text-slate-500 mt-0.5">{{ $booking->pickup_details }}</div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs">
                <h2 class="text-sm font-extrabold text-slate-900 mb-4">Data Pemesan</h2>

                <dl class="m-0 grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                    <div>
                        <dt class="text-slate-500">Nama Lengkap</dt>
                        <dd class="mt-1 mb-0 font-bold text-slate-900">{{ $booking->customer_name }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Email</dt>
                        <dd class="mt-1 mb-0 font-bold text-slate-900 break-all">{{ $booking->customer_email ?: '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">No. Telepon / WhatsApp</dt>
                        <dd class="mt-1 mb-0 font-mono font-bold text-slate-900">{{ $booking->customer_phone ?: '-' }}</dd>
                    </div>
                    @if ($booking->notes)
                        <div class="sm:col-span-3 border-t border-slate-100 pt-3">
                            <dt class="text-slate-500">Catatan Customer</dt>
                            <dd class="mt-1 mb-0 leading-relaxed text-slate-700 whitespace-pre-line">{{ $booking->notes }}</dd>
                        </div>
                    @endif
                </dl>
            </div>
        </div>

        {{-- KOLOM KANAN: RINGKASAN BIAYA --}}
        <div class="space-y-6">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs space-y-3 text-xs">
                <h2 class="text-sm font-extrabold text-slate-900">Ringkasan Biaya</h2>
                <div class="flex justify-between py-1.5 border-b border-slate-100">
                    <span class="text-slate-500">Status Pembayaran</span>
                    <span class="font-bold text-slate-900">{{ $paymentLabel }}</span>
                </div>
                <div class="flex justify-between py-1.5 border-b border-slate-100">
                    <span class="text-slate-500">Total Tagihan</span>
                    <span class="font-bold text-slate-900 tabular-nums">Rp {{ number_format($totalPrice, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between py-1.5 border-b border-slate-100">
                    <span class="text-slate-500">Sudah Dibayar</span>
                    <span class="font-bold text-emerald-700 tabular-nums">Rp {{ number_format($paidAmount, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between pt-1">
                    <span class="text-slate-500">Sisa Pembayaran</span>
                    <span class="font-extrabold text-teal-700 tabular-nums">Rp {{ number_format($remainingAmount, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@unless ($booking->isPrivateTrip())
@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const displayBox = document.getElementById('driverDisplayBox');
        const form = document.getElementById('driverEditForm');

        document.getElementById('toggleDriverEditBtn')?.addEventListener('click', () => {
            displayBox?.classList.add('hidden');
            form?.classList.remove('hidden');
            document.getElementById('bookingDriverInput')?.focus();
        });

        document.getElementById('cancelDriverEditBtn')?.addEventListener('click', () => {
            form?.classList.add('hidden');
            displayBox?.classList.remove('hidden');
        });
    });
</script>
@endpush
@endunless
