@extends('layouts.admin')

@section('title', 'Detail Booking #' . $booking->booking_code)

@section('content')
@php
    $serviceName = $booking->package?->name ?? $booking->selected_armada ?? $booking->vehicle?->name ?? 'Reservasi';
    $travelDate = $booking->travel_departure_date;
    $returnDate = $booking->travel_return_date;

    $plateNumber = $booking->vehicleUnit?->plate_number ?? $booking->trip?->vehicleUnit?->plate_number ?? '-';

    $paidAmount = (int) $booking->transactions
        ->filter(fn ($t) => in_array(strtolower((string) $t->status), ['success', 'paid', 'settled', 'settlement', 'completed', 'capture'], true))
        ->sum('amount');

    $totalPrice = (int) $booking->total_price;
    $remainingAmount = max(0, $totalPrice - $paidAmount);

    $bookingStatusMap = [
        'confirmed' => ['Terkonfirmasi', 'bg-emerald-600 text-white'],
        'completed' => ['Selesai', 'bg-blue-600 text-white'],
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
    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-[11px] font-bold tracking-wider text-slate-400 uppercase mb-1">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-teal-700 no-underline">OPERASIONAL PUSAT</a>
                <span>/</span>
                <a href="{{ route('admin.bookings.index') }}" class="hover:text-teal-700 no-underline">RESERVASI MASUK</a>
                <span>/</span>
                <span class="text-teal-700">#{{ $booking->booking_code }}</span>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">
                    Detail Booking #{{ $booking->booking_code }}
                </h1>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $bookingBadgeClass }}">
                    {{ $bookingLabel }}
                </span>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $paymentBadgeClass }}">
                    {{ $paymentLabel }}
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-1">
                Dibuat pada {{ $booking->created_at?->translatedFormat('d M Y, H:i') ?? '-' }} WIB
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.bookings.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 transition no-underline">
                ← Daftar Booking
            </a>
            @if ($booking->vehicle_unit_id)
                <a href="{{ route('admin.fleet-schedules.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-teal-700 text-white hover:bg-teal-800 transition no-underline">
                    Jadwal Armada
                </a>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- KOLOM KIRI: INFO RESERVASI & TRANSAKSI --}}
        <div class="lg:col-span-2 space-y-6">
            {{-- Informasi Layanan --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs">
                <h2 class="text-sm font-extrabold text-slate-900 mb-4">Informasi Layanan &amp; Jadwal</h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div class="rounded-xl bg-slate-50 p-3.5 border border-slate-200">
                        <div class="text-slate-500 font-semibold">Layanan</div>
                        <div class="text-sm font-extrabold text-slate-900 mt-1">{{ $serviceName }}</div>
                        @if ($booking->package_id)
                            <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $booking->isPrivateTrip() ? 'bg-teal-700 text-white' : 'bg-teal-50 text-teal-800 border border-teal-200' }}">
                                    {{ $booking->trip_type_label }}
                                </span>
                                @if ($booking->isPrivateTrip())
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $booking->include_tour_guide ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-slate-100 text-slate-600' }}">
                                        {{ $booking->include_tour_guide ? '+ Add-on Tour Guide' : 'Tanpa Tour Guide' }}
                                    </span>
                                @endif
                            </div>
                        @endif
                        @if ($booking->trip?->batch_name)
                            <div class="text-slate-500 mt-0.5">{{ $booking->trip->batch_name }}</div>
                        @endif
                    </div>

                    <div class="rounded-xl bg-slate-50 p-3.5 border border-slate-200">
                        <div class="text-slate-500 font-semibold">Tanggal Keberangkatan / Sewa</div>
                        <div class="text-sm font-extrabold text-slate-900 mt-1">
                            {{ $travelDate ? \Illuminate\Support\Carbon::parse($travelDate)->translatedFormat('d M Y') : '-' }}
                            @if ($returnDate)
                                – {{ \Illuminate\Support\Carbon::parse($returnDate)->translatedFormat('d M Y') }}
                            @endif
                        </div>
                        @if ($booking->duration)
                            <div class="text-slate-500 mt-0.5">Durasi: {{ $booking->duration }} hari</div>
                        @endif
                    </div>

                    <div class="rounded-xl bg-slate-50 p-3.5 border border-slate-200">
                        <div class="text-slate-500 font-semibold">Unit Armada / Plat Nomor</div>
                        <div class="text-sm font-extrabold text-slate-900 mt-1 font-mono">{{ $plateNumber }}</div>
                        @if ($booking->rental_option)
                            <div class="text-slate-500 mt-0.5">
                                Opsi: {{ $booking->rental_option === 'with_driver' ? 'Dengan Supir' : 'Lepas Kunci' }}
                            </div>
                        @endif
                    </div>

                    <div class="rounded-xl bg-slate-50 p-3.5 border border-slate-200">
                        <div class="text-slate-500 font-semibold">Penumpang &amp; Penjemputan</div>
                        <div class="text-sm font-extrabold text-slate-900 mt-1">{{ $booking->pax }} Orang</div>
                        <div class="text-slate-600 mt-0.5">{{ $booking->pickup_location ?: 'Lokasi belum ditentukan' }}</div>
                        @if ($booking->pickup_details)
                            <div class="text-slate-500 mt-0.5">{{ $booking->pickup_details }}</div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Riwayat Transaksi --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs">
                <h2 class="text-sm font-extrabold text-slate-900 mb-4">Riwayat Transaksi Pembayaran</h2>

                @if ($booking->transactions->isEmpty())
                    <p class="text-xs text-slate-500 py-4 text-center">Belum ada transaksi tercatat untuk booking ini.</p>
                @else
                    <div class="overflow-x-auto rounded-xl border border-slate-200">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-100 text-[11px] font-bold uppercase text-slate-700 border-b border-slate-200">
                                <tr>
                                    <th class="py-2.5 px-3.5">Kode Transaksi</th>
                                    <th class="py-2.5 px-3.5">Tahap</th>
                                    <th class="py-2.5 px-3.5">Metode</th>
                                    <th class="py-2.5 px-3.5 text-right">Nominal</th>
                                    <th class="py-2.5 px-3.5 text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                @foreach ($booking->transactions as $trx)
                                    <tr>
                                        <td class="py-2.5 px-3.5 font-mono text-slate-800">{{ $trx->transaction_code ?? ('TRX-' . $trx->id) }}</td>
                                        <td class="py-2.5 px-3.5 font-semibold text-slate-700">{{ strtoupper((string) ($trx->payment_stage ?? '-')) }}</td>
                                        <td class="py-2.5 px-3.5 text-slate-600">{{ $trx->payment_method ?? '-' }}</td>
                                        <td class="py-2.5 px-3.5 text-right font-bold text-slate-900">Rp {{ number_format((int) $trx->amount, 0, ',', '.') }}</td>
                                        <td class="py-2.5 px-3.5 text-center">
                                            <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">
                                                {{ strtoupper((string) $trx->status) }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- Riwayat Refund --}}
            @if ($booking->refunds->isNotEmpty())
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs">
                    <h2 class="text-sm font-extrabold text-slate-900 mb-4">Riwayat Pengajuan Refund</h2>
                    <div class="space-y-3">
                        @foreach ($booking->refunds as $refund)
                            <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-slate-900">Status: {{ strtoupper((string) $refund->status) }}</span>
                                    <span class="text-slate-500">{{ $refund->created_at?->translatedFormat('d M Y, H:i') }}</span>
                                </div>
                                @if ($refund->reason)
                                    <p class="text-slate-600 mt-1">Alasan: {{ $refund->reason }}</p>
                                @endif
                                @if ($refund->admin_notes)
                                    <p class="text-slate-700 mt-1 font-semibold">Catatan Admin: {{ $refund->admin_notes }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        {{-- KOLOM KANAN: CUSTOMER & RINGKASAN BIAYA --}}
        <div class="space-y-6">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs">
                <h2 class="text-sm font-extrabold text-slate-900 mb-4">Data Pemesan</h2>
                <dl class="space-y-3 text-xs">
                    <div>
                        <dt class="text-slate-500 font-semibold">Nama Lengkap</dt>
                        <dd class="text-sm font-bold text-slate-900 mt-0.5">{{ $booking->customer_name }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500 font-semibold">Email</dt>
                        <dd class="text-slate-800 mt-0.5">{{ $booking->customer_email }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500 font-semibold">No. Telepon / WhatsApp</dt>
                        <dd class="text-slate-800 mt-0.5 font-mono">{{ $booking->customer_phone ?: '-' }}</dd>
                    </div>
                    @if ($booking->notes)
                        <div>
                            <dt class="text-slate-500 font-semibold">Catatan Customer</dt>
                            <dd class="text-slate-700 mt-0.5">{{ $booking->notes }}</dd>
                        </div>
                    @endif
                </dl>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs">
                <h2 class="text-sm font-extrabold text-slate-900 mb-4">Ringkasan Biaya</h2>
                <div class="space-y-2.5 text-xs">
                    @if ($booking->package_id && $booking->unit_price)
                        <div class="flex items-center justify-between">
                            <span class="text-slate-600">Tarif Paket ({{ $booking->pax }} &times; Rp {{ number_format((int) $booking->unit_price, 0, ',', '.') }})</span>
                            <span class="font-bold text-slate-800">Rp {{ number_format((int) $booking->unit_price * (int) $booking->pax, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    @if ($booking->isPrivateTrip())
                        <div class="flex items-center justify-between">
                            <span class="text-slate-600">Biaya Driver</span>
                            <span class="font-bold text-emerald-700">Termasuk (Include)</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-600">Add-on Tour Guide</span>
                            <span class="font-bold {{ $booking->include_tour_guide ? 'text-teal-700' : 'text-slate-400' }}">
                                {{ $booking->include_tour_guide ? '+ Rp ' . number_format((int) $booking->tour_guide_fee, 0, ',', '.') : 'Tidak dipilih' }}
                            </span>
                        </div>
                    @endif
                    <div class="flex items-center justify-between">
                        <span class="text-slate-600">Total Tagihan</span>
                        <span class="font-bold text-slate-900">Rp {{ number_format($totalPrice, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-600">Sudah Dibayar</span>
                        <span class="font-bold text-emerald-700">Rp {{ number_format($paidAmount, 0, ',', '.') }}</span>
                    </div>
                    <div class="border-t border-slate-200 pt-2.5 flex items-center justify-between">
                        <span class="font-bold text-slate-900">Sisa Pembayaran</span>
                        <span class="text-base font-black text-teal-700">Rp {{ number_format($remainingAmount, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
