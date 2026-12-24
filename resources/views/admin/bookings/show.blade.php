@extends('layouts.admin')

@section('title', 'Detail Booking #' . $booking->booking_code)

@section('content')
@php
    $serviceName = $booking->package?->name ?? $booking->selected_armada ?? $booking->vehicle?->name ?? 'Reservasi';
    $vehicleName = $booking->vehicleUnit?->vehicle?->name ?? $booking->vehicle?->name ?? $booking->selected_armada ?? '-';
    $driverName = $booking->driver_name ?: ($booking->trip?->driver_name ?: 'Belum ditentukan');
    $travelDate = $booking->travel_departure_date;
    $returnDate = $booking->travel_return_date;
    $timeLabel = ! $booking->package_id && $booking->pickup_details
        ? $booking->pickup_details . ' WIB'
        : ($booking->trip?->departure_time ? \Illuminate\Support\Carbon::parse($booking->trip->departure_time)->format('H:i') . ' WIB' : null);

    $plateNumber = $booking->vehicleUnit?->plate_number ?? $booking->trip?->vehicleUnit?->plate_number ?? '-';

    $paidAmount = (int) $booking->transactions
        ->filter(fn ($t) => in_array(strtolower((string) $t->status), ['success', 'paid', 'settled', 'settlement', 'completed', 'capture'], true))
        ->sum('amount');

    $totalPrice = (int) $booking->total_price;
    $remainingAmount = max(0, $totalPrice - $paidAmount);

    $bookingStatusMap = [
        'confirmed' => ['Terkonfirmasi', 'bg-emerald-600 text-white'],
        'completed' => ['Selesai', 'bg-slate-800 text-white'],
        'refund_requested' => ['Pengajuan Refund', 'bg-amber-600 text-white'],
        'cancelled' => ['Dibatalkan', 'bg-rose-600 text-white'],
        'pending' => ['Menunggu', 'bg-slate-600 text-white'],
    ];
    [$bookingLabel, $bookingBadgeClass] = $bookingStatusMap[strtolower((string) $booking->booking_status)]
        ?? [ucfirst((string) $booking->booking_status), 'bg-slate-600 text-white'];

    $paymentStatusMap = [
        'paid' => ['Lunas', 'bg-emerald-600 text-white'],
        'partial' => ['DP Dibayar', 'bg-teal-700 text-white'],
        'refunded' => ['Refunded', 'bg-slate-600 text-white'],
        'pending' => ['Belum Bayar', 'bg-amber-600 text-white'],
    ];
    [$paymentLabel, $paymentBadgeClass] = $paymentStatusMap[strtolower((string) $booking->payment_status)]
        ?? [ucfirst((string) $booking->payment_status), 'bg-slate-600 text-white'];
@endphp

<div class="space-y-6">
    {{-- HEADER HALAMAN --}}
    <header class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 border-b border-slate-200 pb-6">
        <div>
            <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-xs font-bold tracking-wider text-slate-400 uppercase mb-2">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-teal-700 no-underline transition">Operasional Pusat</a>
                <span aria-hidden="true">/</span>
                @if ($booking->trip_id || $booking->vehicle_unit_id)
                    <a href="{{ route('admin.fleet-schedules.index') }}" class="hover:text-teal-700 no-underline transition">Jadwal Armada</a>
                    @if ($plateNumber !== '-')
                        <span aria-hidden="true">/</span>
                        @if ($booking->trip_id)
                            <a href="{{ route('admin.fleet-schedules.show-trip', $booking->trip_id) }}" class="hover:text-teal-700 no-underline transition">{{ $plateNumber }}</a>
                        @else
                            <a href="{{ route('admin.fleet-schedules.show-booking', $booking) }}" class="hover:text-teal-700 no-underline transition">{{ $plateNumber }}</a>
                        @endif
                    @endif
                @else
                    <a href="{{ route('admin.bookings.index') }}" class="hover:text-teal-700 no-underline transition">Reservasi Masuk</a>
                @endif
                <span aria-hidden="true">/</span>
                <span class="font-mono text-teal-700">#{{ $booking->booking_code }}</span>
            </nav>

            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                    Detail Booking <span class="font-mono text-teal-700">#{{ $booking->booking_code }}</span>
                </h1>
                <span class="inline-flex items-center rounded-md px-2.5 py-1 text-xs font-bold uppercase tracking-wider {{ $bookingBadgeClass }}">
                    {{ $bookingLabel }}
                </span>
                <span class="inline-flex items-center rounded-md px-2.5 py-1 text-xs font-bold uppercase tracking-wider {{ $paymentBadgeClass }}">
                    {{ $paymentLabel }}
                </span>
            </div>

            <p class="text-xs text-slate-500 mt-1.5">
                Dibuat pada {{ $booking->created_at?->translatedFormat('d M Y, H:i') ?? '-' }} WIB
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            @php
                $backUrl = $booking->trip_id
                    ? route('admin.fleet-schedules.show-trip', $booking->trip_id)
                    : ($booking->vehicle_unit_id ? route('admin.fleet-schedules.index') : route('admin.bookings.index'));
            @endphp
            <a href="{{ $backUrl }}"
               class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl text-xs font-bold border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 hover:text-slate-900 transition no-underline">
                ← Kembali
            </a>
            @if ($booking->vehicle_unit_id)
                <a href="{{ route('admin.fleet-schedules.index') }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl text-xs font-bold bg-teal-700 text-white hover:bg-teal-800 transition no-underline">
                    Jadwal Armada
                </a>
            @endif
        </div>
    </header>

    {{-- TATA LETAK ASIMETRIS 12 KOLOM --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        {{-- KOLOM KIRI (7 KOLOM): INFORMASI LAYANAN, ARMADA, & REFUND --}}
        <div class="lg:col-span-7 space-y-6">
            <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                {{-- Header bertekstur titik halus --}}
                <div
                    class="border-b border-slate-200 p-5 sm:p-6"
                    style="background-image: radial-gradient(#e2e8f0 1px, transparent 1px); background-size: 18px 18px;"
                >
                    <div class="rounded-xl bg-white/95 border border-slate-200 p-5">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="m-0 text-xs font-bold uppercase tracking-wider text-slate-500">
                                    Layanan Dipesan
                                </p>
                                <h2 class="mt-1 mb-0 text-xl font-extrabold tracking-tight text-slate-900">
                                    {{ $serviceName }}
                                </h2>
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5">
                                @if ($booking->package_id)
                                    <span class="rounded-md px-2.5 py-1 text-xs font-bold {{ $booking->isPrivateTrip() ? 'bg-sky-700 text-white' : 'bg-teal-700 text-white' }}">
                                        {{ $booking->trip_type_label }}
                                    </span>
                                    @if ($booking->isPrivateTrip())
                                        <span class="rounded-md px-2.5 py-1 text-xs font-semibold {{ $booking->include_tour_guide ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-slate-100 text-slate-600' }}">
                                            {{ $booking->include_tour_guide ? '+ Tour Guide' : 'Tanpa Tour Guide' }}
                                        </span>
                                    @endif
                                @else
                                    <span class="rounded-md bg-slate-900 px-2.5 py-1 text-xs font-bold text-white">
                                        Sewa Armada
                                    </span>
                                @endif
                            </div>
                        </div>

                        @if ($booking->trip?->batch_name)
                            <p class="mt-1.5 mb-0 text-xs font-semibold text-slate-600">
                                Batch: {{ $booking->trip->batch_name }}
                            </p>
                        @endif

                        {{-- Highlight Armada & Supir --}}
                        <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4 border-t border-slate-200 pt-4">
                            <div>
                                <p class="m-0 text-xs text-slate-500">Armada &amp; Plat Unit</p>
                                <p class="mt-1 mb-0 text-sm font-extrabold text-slate-900">
                                    {{ $vehicleName }}
                                    <span class="ml-1 font-mono text-teal-700">({{ $plateNumber }})</span>
                                </p>
                            </div>
                            <div>
                                <p class="m-0 text-xs text-slate-500">Supir / Driver</p>
                                <div id="driverDisplayBox" class="mt-1 flex flex-wrap items-center gap-2">
                                    <p class="m-0 text-sm font-extrabold text-slate-900">
                                        {{ $driverName }}
                                    </p>
                                    @if (! $booking->trip_id)
                                        <button
                                            type="button"
                                            id="toggleDriverEditBtn"
                                            class="inline-flex items-center rounded-md border px-2 py-0.5 text-[11px] font-bold transition cursor-pointer {{ $booking->driver_name ? 'border-slate-300 bg-white text-slate-700 hover:border-teal-700 hover:text-teal-700' : 'border-teal-200 bg-teal-50 text-teal-700 hover:bg-teal-100' }}"
                                        >
                                            {{ $booking->driver_name ? 'Edit Driver' : '+ Tambah Driver' }}
                                        </button>
                                    @endif
                                </div>

                                @if (! $booking->trip_id)
                                    <form
                                        id="driverEditForm"
                                        action="{{ route('admin.bookings.update-driver', $booking) }}"
                                        method="POST"
                                        class="mt-2 hidden flex items-center gap-2"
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
                                            class="w-full max-w-xs rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-900 focus:border-teal-700 focus:outline-none"
                                        >
                                        <button
                                            type="submit"
                                            class="rounded-lg bg-teal-700 px-3 py-1.5 text-xs font-bold text-white hover:bg-teal-800 transition cursor-pointer"
                                        >
                                            Simpan
                                        </button>
                                        <button
                                            type="button"
                                            id="cancelDriverEditBtn"
                                            class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-bold text-slate-600 hover:bg-slate-50 transition cursor-pointer"
                                        >
                                            Batal
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Daftar Detail Operasional Terstruktur --}}
                <div class="p-5 sm:p-6">
                    <h3 class="m-0 pb-3 border-b border-slate-200 text-xs font-extrabold uppercase tracking-wider text-slate-500">
                        Rincian Jadwal &amp; Penjemputan
                    </h3>

                    <dl class="mt-2 mb-0 divide-y divide-slate-200 text-xs sm:text-sm">
                        <div class="py-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                            <dt class="font-medium text-slate-500">Tanggal Keberangkatan / Sewa</dt>
                            <dd class="font-bold text-slate-900 text-left sm:text-right">
                                {{ $travelDate ? \Illuminate\Support\Carbon::parse($travelDate)->translatedFormat('d M Y') : '-' }}
                                @if ($returnDate)
                                    – {{ \Illuminate\Support\Carbon::parse($returnDate)->translatedFormat('d M Y') }}
                                @endif
                            </dd>
                        </div>

                        <div class="py-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                            <dt class="font-medium text-slate-500">Durasi &amp; Jam</dt>
                            <dd class="font-bold text-slate-900 text-left sm:text-right tabular-nums">
                                {{ $booking->duration ?: 1 }} hari
                                @if ($timeLabel)
                                    <span class="text-slate-400 mx-1">&middot;</span>
                                    <span>{{ $timeLabel }}</span>
                                @endif
                            </dd>
                        </div>

                        <div class="py-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                            <dt class="font-medium text-slate-500">Jumlah Peserta</dt>
                            <dd class="font-bold text-slate-900 text-left sm:text-right tabular-nums">
                                {{ $booking->pax }} Orang
                            </dd>
                        </div>

                        <div class="py-3.5 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-1">
                            <dt class="font-medium text-slate-500 shrink-0">Lokasi Penjemputan</dt>
                            <dd class="font-bold text-slate-900 text-left sm:text-right">
                                {{ $booking->pickup_location ?: 'Lokasi belum ditentukan' }}
                                @if ($booking->package_id && $booking->pickup_details)
                                    <span class="block text-xs font-normal text-slate-500 mt-0.5">{{ $booking->pickup_details }}</span>
                                @endif
                            </dd>
                        </div>

                        @if ($booking->rental_option)
                            <div class="py-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                                <dt class="font-medium text-slate-500">Ketentuan Supir</dt>
                                <dd class="font-bold text-teal-700 text-left sm:text-right">
                                    {{ $booking->rental_option === 'with_driver' ? 'Termasuk Supir' : 'Lepas Kunci' }}
                                </dd>
                            </div>
                        @endif
                    </dl>
                </div>
            </section>

            {{-- Riwayat Refund --}}
            @if ($booking->refunds->isNotEmpty())
                <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-sm">
                    <h2 class="m-0 pb-3 border-b border-slate-200 text-xs font-extrabold uppercase tracking-wider text-slate-500">
                        Riwayat Pengajuan Refund
                    </h2>
                    <div class="mt-4 space-y-3">
                        @foreach ($booking->refunds as $refund)
                            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-extrabold text-slate-900">Status: {{ strtoupper((string) $refund->status) }}</span>
                                    <span class="text-slate-500">{{ $refund->created_at?->translatedFormat('d M Y, H:i') }}</span>
                                </div>
                                @if ($refund->reason)
                                    <p class="text-slate-600 mt-1.5 mb-0">Alasan: {{ $refund->reason }}</p>
                                @endif
                                @if ($refund->admin_notes)
                                    <p class="text-slate-800 mt-1 mb-0 font-semibold">Catatan Admin: {{ $refund->admin_notes }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>

        {{-- KOLOM KANAN (5 KOLOM): RINGKASAN BIAYA & DATA PEMESAN --}}
        <aside class="lg:col-span-5 space-y-6">
            {{-- Ringkasan Biaya --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-sm">
                <h2 class="m-0 pb-3 border-b border-slate-200 text-xs font-extrabold uppercase tracking-wider text-slate-500">
                    Ringkasan Biaya
                </h2>

                <div class="mt-4 space-y-3 text-xs sm:text-sm">
                    @if ($booking->package_id && $booking->unit_price)
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-slate-600">Tarif Paket ({{ $booking->pax }} &times; Rp {{ number_format((int) $booking->unit_price, 0, ',', '.') }})</span>
                            <span class="font-bold text-slate-900 tabular-nums">Rp {{ number_format((int) $booking->unit_price * (int) $booking->pax, 0, ',', '.') }}</span>
                        </div>
                    @endif

                    @if ($booking->isPrivateTrip())
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-slate-600">Biaya Driver</span>
                            <span class="font-bold text-emerald-700">Termasuk</span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-slate-600">Add-on Tour Guide</span>
                            <span class="font-bold tabular-nums {{ $booking->include_tour_guide ? 'text-teal-700' : 'text-slate-400' }}">
                                {{ $booking->include_tour_guide ? '+ Rp ' . number_format((int) $booking->tour_guide_fee, 0, ',', '.') : 'Tidak dipilih' }}
                            </span>
                        </div>
                    @endif

                    <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-600">Total Tagihan</span>
                        <span class="font-bold text-slate-900 tabular-nums">Rp {{ number_format($totalPrice, 0, ',', '.') }}</span>
                    </div>

                    <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-600">Sudah Dibayar</span>
                        <span class="font-bold text-emerald-700 tabular-nums">Rp {{ number_format($paidAmount, 0, ',', '.') }}</span>
                    </div>

                    <div class="mt-2 rounded-xl border border-slate-200 bg-slate-50 p-4 flex items-center justify-between gap-3">
                        <span class="text-xs font-extrabold uppercase tracking-wider text-slate-600">Sisa Pembayaran</span>
                        <span class="text-xl sm:text-2xl font-black text-teal-700 tabular-nums">
                            Rp {{ number_format($remainingAmount, 0, ',', '.') }}
                        </span>
                    </div>
                </div>
            </section>

            {{-- Data Pemesan --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-sm">
                <h2 class="m-0 pb-3 border-b border-slate-200 text-xs font-extrabold uppercase tracking-wider text-slate-500">
                    Data Pemesan
                </h2>

                <dl class="mt-2 mb-0 divide-y divide-slate-200 text-xs sm:text-sm">
                    <div class="py-3">
                        <dt class="text-xs font-medium text-slate-500">Nama Lengkap</dt>
                        <dd class="mt-1 mb-0 font-extrabold text-slate-900">{{ $booking->customer_name }}</dd>
                    </div>
                    <div class="py-3">
                        <dt class="text-xs font-medium text-slate-500">Email</dt>
                        <dd class="mt-1 mb-0 font-semibold text-slate-800 break-all">{{ $booking->customer_email }}</dd>
                    </div>
                    <div class="py-3">
                        <dt class="text-xs font-medium text-slate-500">No. Telepon / WhatsApp</dt>
                        <dd class="mt-1 mb-0 font-mono font-bold text-slate-900">{{ $booking->customer_phone ?: '-' }}</dd>
                    </div>
                    @if ($booking->notes)
                        <div class="py-3">
                            <dt class="text-xs font-medium text-slate-500">Catatan Customer</dt>
                            <dd class="mt-1 mb-0 text-xs leading-relaxed text-slate-700 whitespace-pre-line">{{ $booking->notes }}</dd>
                        </div>
                    @endif
                </dl>
            </section>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const toggleBtn = document.getElementById('toggleDriverEditBtn');
        const cancelBtn = document.getElementById('cancelDriverEditBtn');
        const displayBox = document.getElementById('driverDisplayBox');
        const form = document.getElementById('driverEditForm');
        const input = document.getElementById('bookingDriverInput');

        toggleBtn?.addEventListener('click', () => {
            displayBox?.classList.add('hidden');
            form?.classList.remove('hidden');
            input?.focus();
        });

        cancelBtn?.addEventListener('click', () => {
            form?.classList.add('hidden');
            displayBox?.classList.remove('hidden');
        });
    });
</script>
@endpush
