@extends('layouts.admin')

@section('title', 'Detail Jadwal Armada - ' . ($trip->package?->name ?? $trip->batch_name))

@section('content')
@php
    $start = \Illuminate\Support\Carbon::parse($trip->departure_date)->startOfDay();
    $end = \Illuminate\Support\Carbon::parse($trip->return_date ?? $trip->departure_date)->startOfDay();
    $duration = max(1, $start->diffInDays($end) + 1);
    $today = \Illuminate\Support\Carbon::today();

    $vehicleName = $trip->vehicleUnit?->vehicle?->name ?? $trip->vehicle?->name ?? '-';
    $plateNumber = $trip->vehicleUnit?->plate_number ?? '-';
    $driverName = $trip->driver_name ?: 'Belum ditentukan';
    $timeLabel = $trip->departure_time ? \Illuminate\Support\Carbon::parse($trip->departure_time)->format('H:i') . ' WIB' : 'Belum diatur';

    $statusLabel = $end->lt($today) ? 'Selesai' : ($start->lte($today) && $end->gte($today) ? 'Berlangsung' : 'Terjadwal');
    $statusBadgeClass = $end->lt($today) ? 'bg-slate-600 text-white' : ($start->lte($today) && $end->gte($today) ? 'bg-amber-600 text-white' : 'bg-teal-700 text-white');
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
                    Detail Jadwal Trip #{{ $trip->id }}
                </h1>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-teal-700 text-white">
                    Sharing Trip
                </span>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $statusBadgeClass }}">
                    {{ $statusLabel }}
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-1">
                {{ $trip->package?->name ?? 'Paket Wisata' }} &middot; {{ $trip->batch_name }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.fleet-schedules.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 transition no-underline">
                ← Jadwal Armada
            </a>
            <a href="{{ route('admin.trips.index', ['trip_id' => $trip->id, 'month' => $start->format('Y-m'), 'tab' => 'detail']) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-teal-700 text-white hover:bg-teal-800 transition no-underline">
                Kelola Jadwal Trip
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- KOLOM KIRI: INFORMASI LAYANAN, ARMADA, & DAFTAR PEMESAN --}}
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs">
                <h2 class="text-sm font-extrabold text-slate-900 mb-4">Informasi Layanan &amp; Jadwal</h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div class="rounded-xl bg-slate-50 p-3.5 border border-slate-200">
                        <div class="text-slate-500 font-semibold">Layanan</div>
                        <div class="text-sm font-extrabold text-slate-900 mt-1">{{ $trip->package?->name ?? 'Paket Wisata' }}</div>
                        <div class="mt-1 flex flex-wrap items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-teal-50 text-teal-800 border border-teal-200">
                                Sharing Trip
                            </span>
                            @if ($trip->batch_name)
                                <span class="text-slate-500 font-semibold">{{ $trip->batch_name }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="rounded-xl bg-slate-50 p-3.5 border border-slate-200">
                        <div class="text-slate-500 font-semibold">Tanggal Keberangkatan</div>
                        <div class="text-sm font-extrabold text-slate-900 mt-1">
                            {{ $start->translatedFormat('d M Y') }}
                            @if ($end->gt($start))
                                – {{ $end->translatedFormat('d M Y') }}
                            @endif
                        </div>
                        <div class="text-slate-600 mt-0.5">
                            Durasi: <span class="font-bold text-slate-800">{{ $duration }} hari</span>
                            &middot; Jam: <span class="font-bold text-slate-800">{{ $timeLabel }}</span>
                        </div>
                    </div>

                    <div class="rounded-xl bg-slate-50 p-3.5 border border-slate-200">
                        <div class="text-slate-500 font-semibold">Armada Disewa &amp; Supir</div>
                        <div class="text-sm font-extrabold text-slate-900 mt-1">
                            {{ $vehicleName }}
                            <span class="font-mono text-teal-700">({{ $plateNumber }})</span>
                        </div>
                        <div class="text-slate-600 mt-0.5">
                            Supir: <span class="font-bold text-slate-800">{{ $driverName }}</span>
                        </div>
                    </div>

                    <div class="rounded-xl bg-slate-50 p-3.5 border border-slate-200">
                        <div class="text-slate-500 font-semibold">Peserta &amp; Titik Kumpul</div>
                        <div class="text-sm font-extrabold text-slate-900 mt-1">{{ $trip->booked_seats }} / {{ $trip->quota }} Orang</div>
                        <div class="text-slate-600 mt-0.5">{{ $trip->meeting_point ?: 'Titik kumpul belum ditentukan' }}</div>
                    </div>
                </div>
            </div>

            {{-- Daftar Pemesan pada Batch Ini --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs">
                <h2 class="text-sm font-extrabold text-slate-900 mb-4">Daftar Pemesan pada Trip Ini ({{ $trip->bookings->count() }})</h2>

                @if ($trip->bookings->isEmpty())
                    <p class="text-xs text-slate-500 py-4 text-center">Belum ada pemesan aktif pada batch trip ini.</p>
                @else
                    <div class="overflow-x-auto rounded-xl border border-slate-200">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-100 text-[11px] font-bold uppercase text-slate-700 border-b border-slate-200">
                                <tr>
                                    <th class="py-2.5 px-3.5">Booking</th>
                                    <th class="py-2.5 px-3.5">Pemesan</th>
                                    <th class="py-2.5 px-3.5 text-center">Peserta</th>
                                    <th class="py-2.5 px-3.5 text-center">Pembayaran</th>
                                    <th class="py-2.5 px-3.5 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                @foreach ($trip->bookings as $b)
                                    <tr>
                                        <td class="py-2.5 px-3.5 font-mono font-bold text-slate-800">#{{ $b->booking_code }}</td>
                                        <td class="py-2.5 px-3.5">
                                            <div class="font-bold text-slate-900">{{ $b->customer_name }}</div>
                                            <div class="text-[11px] text-slate-500">{{ $b->customer_phone ?: $b->customer_email }}</div>
                                        </td>
                                        <td class="py-2.5 px-3.5 text-center font-semibold text-slate-700">{{ $b->pax }} pax</td>
                                        <td class="py-2.5 px-3.5 text-center">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-slate-100 text-slate-700">
                                                {{ $b->payment_status }}
                                            </span>
                                        </td>
                                        <td class="py-2.5 px-3.5 text-right">
                                            <a href="{{ route('admin.bookings.show', $b) }}" class="font-bold text-teal-700 hover:underline no-underline">
                                                Detail →
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        {{-- KOLOM KANAN: RINGKASAN OPERASIONAL ARMADA --}}
        <div class="space-y-6">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs space-y-3 text-xs">
                <h2 class="text-sm font-extrabold text-slate-900">Ringkasan Operasional Armada</h2>
                <div class="flex justify-between py-1.5 border-b border-slate-100">
                    <span class="text-slate-500">Tipe Armada</span>
                    <span class="font-bold text-slate-900">{{ $vehicleName }}</span>
                </div>
                <div class="flex justify-between py-1.5 border-b border-slate-100">
                    <span class="text-slate-500">Plat Nomor</span>
                    <span class="font-mono font-bold text-teal-700">{{ $plateNumber }}</span>
                </div>
                <div class="flex justify-between py-1.5 border-b border-slate-100">
                    <span class="text-slate-500">Supir / Tour Leader</span>
                    <span class="font-bold text-slate-900">{{ $driverName }}</span>
                </div>
                <div class="flex justify-between py-1.5 border-b border-slate-100">
                    <span class="text-slate-500">Durasi Perjalanan</span>
                    <span class="font-bold text-slate-900">{{ $duration }} hari</span>
                </div>
                <div class="flex justify-between py-1.5 border-b border-slate-100">
                    <span class="text-slate-500">Jam Berangkat</span>
                    <span class="font-bold text-slate-900">{{ $timeLabel }}</span>
                </div>
                <div class="flex justify-between pt-1">
                    <span class="text-slate-500">Okupansi Kursi</span>
                    <span class="font-extrabold text-teal-700">{{ $trip->booked_seats }} / {{ $trip->quota }} pax</span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
