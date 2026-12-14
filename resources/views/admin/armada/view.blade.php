@extends('layouts.admin')

@section('title', 'Daftar Plat - ' . $vehicle->name)

@section('content')
<div class="space-y-6">

    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 text-[11px] font-bold tracking-wider text-slate-400 uppercase mb-1">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-teal-700 no-underline">OPERASIONAL PUSAT</a>
                <span>/</span>
                <a href="{{ route('admin.armada.index') }}" class="hover:text-teal-700 no-underline">ARMADA</a>
                <span>/</span>
                <span class="text-teal-700">{{ $vehicle->name }}</span>
            </div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">
                Daftar Plat {{ $vehicle->name }}
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                {{ $vehicle->category_label }} · {{ $vehicle->seats }} kursi · Total {{ $totalUnits }} plat terdaftar untuk tipe armada ini.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('admin.armada.index') }}"
                class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-50 transition no-underline"
            >
                ← Kembali
            </a>
            <a
                href="{{ route('armada.show', $vehicle->slug) }}"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-50 transition no-underline"
            >
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                <span>Preview Customer</span>
            </a>
            <a
                href="{{ route('admin.units.create', ['vehicle_id' => $vehicle->id]) }}"
                class="inline-flex items-center gap-1.5 rounded-xl bg-teal-700 px-4 py-2.5 text-xs font-bold text-white shadow-xs hover:bg-teal-800 transition no-underline"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                <span>Tambah Unit Plat</span>
            </a>
        </div>
    </div>

    {{-- RINGKASAN JUMLAH PLAT --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Plat</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ $totalUnits }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs">
            <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Tersedia Hari Ini</div>
            <div class="text-2xl font-extrabold text-emerald-700 mt-1">{{ $availableToday }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs">
            <div class="text-[11px] font-bold uppercase tracking-wider text-amber-700">Terpakai Hari Ini</div>
            <div class="text-2xl font-extrabold text-amber-700 mt-1">{{ $inUseToday }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs">
            <div class="text-[11px] font-bold uppercase tracking-wider text-rose-700">Servis</div>
            <div class="text-2xl font-extrabold text-rose-700 mt-1">{{ $maintenanceUnits }}</div>
        </div>
    </div>

    {{-- DAFTAR PLAT KENDARAAN --}}
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-[10px] font-extrabold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                        <th class="py-3.5 px-4">PLAT NOMOR</th>
                        <th class="py-3.5 px-4">TIPE ARMADA</th>
                        <th class="py-3.5 px-4">STATUS HARI INI</th>
                        <th class="py-3.5 px-4">CATATAN</th>
                        <th class="py-3.5 px-4 text-right">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse ($units as $unit)
                        @php
                            $usage = $usageByUnit[$unit->id] ?? null;
                            $isMaintenance = $unit->status === \App\Models\VehicleUnit::STATUS_MAINTENANCE;
                            $statusText = $isMaintenance ? 'Servis' : ($usage ? 'Terpakai' : 'Tersedia');
                            $statusClass = $isMaintenance
                                ? 'bg-rose-50 text-rose-700 ring-rose-600/20'
                                : ($usage
                                    ? 'bg-amber-50 text-amber-700 ring-amber-600/20'
                                    : 'bg-emerald-50 text-emerald-700 ring-emerald-600/20');
                            $usageUrl = $usage instanceof \App\Models\Trip
                                ? route('admin.trips.index', ['month' => $usage->departure_date?->format('Y-m'), 'trip_id' => $usage->id])
                                : ($usage instanceof \App\Models\Booking
                                    ? route('admin.bookings.show', $usage)
                                    : null);
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-3.5 px-4">
                                <span class="inline-flex items-center rounded-lg bg-slate-900 px-2.5 py-1 font-mono text-[11px] font-extrabold tracking-wider text-white">
                                    {{ $unit->plate_number }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="font-extrabold text-slate-800 block">{{ $vehicle->name }}</span>
                                <span class="text-[10px] text-slate-400">{{ $vehicle->seats }} kursi</span>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[10px] font-extrabold ring-1 {{ $statusClass }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $isMaintenance ? 'bg-rose-500' : ($usage ? 'bg-amber-500' : 'bg-emerald-500') }}"></span>
                                    {{ $statusText }}
                                </span>
                                @if ($usage)
                                    <div class="mt-1 text-[10px] text-slate-400">
                                        @if ($usage instanceof \App\Models\Trip)
                                            {{ $usage->package?->name ?? $usage->batch_name }}
                                        @else
                                            Booking {{ $usage->booking_code }}
                                        @endif
                                        @if ($usageUrl)
                                            &middot; <a href="{{ $usageUrl }}" class="font-bold text-teal-700 hover:underline">Lihat</a>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="text-slate-500">{{ \Illuminate\Support\Str::limit($unit->notes ?: '-', 60) }}</span>
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('admin.units.edit', $unit) }}" class="p-1.5 text-slate-400 hover:text-slate-800 rounded-lg hover:bg-slate-100 transition" title="Edit Unit">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    </a>
                                    <form action="{{ route('admin.units.toggle-status', $unit) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="p-1.5 rounded-lg transition cursor-pointer {{ $isMaintenance ? 'text-emerald-600 hover:bg-emerald-50' : 'text-amber-600 hover:bg-amber-50' }}" title="{{ $isMaintenance ? 'Aktifkan Unit' : 'Tandai Servis' }}">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.units.destroy', $unit) }}" method="POST" onsubmit="return confirm('Hapus unit ini? Unit yang pernah dipakai tidak dapat dihapus.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-1.5 text-slate-400 hover:text-rose-600 rounded-lg hover:bg-slate-100 transition cursor-pointer" title="Hapus Unit">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-10 text-center text-slate-400">
                                Belum ada plat unit kendaraan untuk tipe {{ $vehicle->name }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
