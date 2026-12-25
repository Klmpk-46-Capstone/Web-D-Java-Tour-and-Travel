@extends('layouts.admin')

@section('title', 'Jadwal Armada')

@section('content')
<div class="space-y-6">

    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-[11px] font-bold tracking-wider text-slate-400 uppercase mb-1">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-teal-700 no-underline">OPERASIONAL PUSAT</a>
                <span>/</span>
                <span class="text-teal-700">JADWAL ARMADA</span>
            </div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">
                Jadwal Armada
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Pantau, edit tanggal &amp; jam, atau hapus jadwal penggunaan unit armada dari Sharing Trip, Private Trip, maupun Sewa Armada. Jadwal hanya bisa dihapus setelah selesai.
            </p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('admin.units.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 transition no-underline">
                Kelola Unit &amp; Plat
            </a>
        </div>
    </div>

    {{-- FILTER --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs flex flex-col md:flex-row md:items-center justify-between gap-3">
        <form action="{{ route('admin.fleet-schedules.index') }}" method="GET" class="flex flex-wrap items-center gap-2.5 flex-1">
            <select name="vehicle_id" class="w-full sm:w-auto bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-700 focus:bg-white focus:outline-none focus:border-teal-600">
                <option value="">Semua Tipe Armada</option>
                @foreach ($vehicles as $vehicle)
                    <option value="{{ $vehicle->id }}" {{ (int) $vehicleId === $vehicle->id ? 'selected' : '' }}>
                        {{ $vehicle->name }}
                    </option>
                @endforeach
            </select>

            <select name="type" class="w-full sm:w-auto bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-700 focus:bg-white focus:outline-none focus:border-teal-600">
                <option value="all" {{ $sourceType === 'all' ? 'selected' : '' }}>Semua Sumber Jadwal</option>
                <option value="trip" {{ $sourceType === 'trip' ? 'selected' : '' }}>Sharing Trip</option>
                <option value="private" {{ $sourceType === 'private' ? 'selected' : '' }}>Private Trip</option>
                <option value="booking" {{ $sourceType === 'booking' ? 'selected' : '' }}>Sewa Armada</option>
            </select>

            <input
                type="date"
                name="date"
                value="{{ $dateFilter }}"
                class="w-full sm:w-auto bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-700 focus:bg-white focus:outline-none focus:border-teal-600"
            >

            <button type="submit" class="px-4 py-2 bg-teal-700 text-white text-xs font-bold rounded-xl hover:bg-teal-800 transition cursor-pointer">
                Terapkan Filter
            </button>

            @if ($vehicleId || $sourceType !== 'all' || $dateFilter)
                <a href="{{ route('admin.fleet-schedules.index') }}" class="px-3 py-2 text-xs text-slate-600 font-bold hover:text-slate-900 no-underline">
                    Reset
                </a>
            @endif
        </form>

        <div class="text-xs font-semibold text-slate-500 shrink-0">
            Total: <strong class="text-slate-900">{{ $schedules->total() }}</strong> Jadwal
        </div>
    </div>

    {{-- TABEL JADWAL --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        @if ($schedules->isEmpty())
            <div class="py-12 px-4 text-center">
                <p class="text-sm font-bold text-slate-900">Belum ada jadwal armada yang sesuai filter</p>
                <p class="text-xs text-slate-500 mt-1">Jadwal penggunaan armada dari sharing trip, private trip, dan sewa armada akan muncul di sini.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-100 text-[11px] font-extrabold uppercase tracking-wider text-slate-700 border-b border-slate-200">
                            <th class="py-3 px-4">Plat Nomor</th>
                            <th class="py-3 px-4">Tipe Armada</th>
                            <th class="py-3 px-4">Sumber</th>
                            <th class="py-3 px-4">Tanggal &amp; Jam</th>
                            <th class="py-3 px-4">Keterangan</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($schedules as $item)
                            <tr class="hover:bg-slate-50 transition">
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-slate-900 text-white font-mono text-[11px] font-bold">
                                        {{ $item['plate_number'] }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 font-bold text-slate-900 whitespace-nowrap">
                                    {{ $item['vehicle_name'] }}
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold {{ ['Sharing Trip' => 'bg-teal-700', 'Private Trip' => 'bg-sky-700'][$item['type_label']] ?? 'bg-slate-800' }} text-white">
                                        {{ $item['type_label'] }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <div class="font-semibold text-slate-800">
                                        {{ $item['start_date']->translatedFormat('d M Y') }}
                                        @if (! $item['end_date']->isSameDay($item['start_date']))
                                            – {{ $item['end_date']->translatedFormat('d M Y') }}
                                        @endif
                                    </div>
                                    <div class="text-[11px] text-teal-700 font-bold mt-0.5">
                                        Jam: {{ $item['time'] !== '' ? $item['time'] . ' WIB' : 'Belum diatur' }}
                                    </div>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-bold text-slate-900">{{ $item['title'] }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $item['subtitle'] }}</div>
                                    @if ($item['raw_driver_name'] !== '')
                                        <div class="mt-0.5 text-[11px] font-semibold text-teal-700">
                                            Supir: {{ $item['raw_driver_name'] }}
                                        </div>
                                    @elseif ($item['type_label'] === 'Sewa Armada')
                                        <button
                                            type="button"
                                            class="quick-driver-btn mt-1 inline-flex items-center rounded-md border border-teal-200 bg-teal-50 px-2 py-0.5 text-[10px] font-bold text-teal-700 hover:bg-teal-100 transition cursor-pointer"
                                        >
                                            + Tambah Driver
                                        </button>
                                    @else
                                        <div class="mt-0.5 text-[11px] text-slate-400">
                                            Supir: Belum ditentukan
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $item['status_class'] }}">
                                        {{ $item['status_label'] }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <button
                                            type="button"
                                            class="edit-schedule-btn inline-flex items-center px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-slate-700 font-bold hover:border-teal-700 hover:text-teal-700 transition cursor-pointer"
                                            data-action="{{ route('admin.fleet-schedules.update', ['type' => $item['type'], 'id' => $item['id']]) }}"
                                            data-type="{{ $item['type'] }}"
                                            data-title="{{ $item['title'] }}"
                                            data-plate="{{ $item['plate_number'] }}"
                                            data-start-date="{{ $item['start_date_input'] }}"
                                            data-end-date="{{ $item['end_date_input'] }}"
                                            data-duration="{{ $item['duration'] }}"
                                            data-time="{{ $item['time'] }}"
                                            data-driver="{{ $item['raw_driver_name'] }}"
                                        >
                                            Edit
                                        </button>

                                        @if ($item['status_label'] === 'Selesai')
                                            <form
                                                action="{{ route('admin.fleet-schedules.destroy', ['type' => $item['type'], 'id' => $item['id']]) }}"
                                                method="POST"
                                                onsubmit="return confirm('Hapus jadwal penggunaan unit armada {{ $item['plate_number'] }} ini? Unit akan dilepas dan kembali tersedia.');"
                                                class="inline"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button
                                                    type="submit"
                                                    class="inline-flex items-center px-2.5 py-1.5 rounded-lg border border-rose-200 bg-white text-rose-600 font-bold hover:bg-rose-600 hover:text-white transition cursor-pointer"
                                                >
                                                    Hapus
                                                </button>
                                            </form>
                                        @else
                                            <button
                                                type="button"
                                                disabled
                                                title="Jadwal hanya bisa dihapus jika statusnya sudah Selesai"
                                                class="inline-flex items-center px-2.5 py-1.5 rounded-lg border border-slate-200 bg-slate-50 text-slate-400 font-bold cursor-not-allowed"
                                            >
                                                Hapus
                                            </button>
                                        @endif

                                        <a href="{{ $item['url'] }}" class="inline-flex items-center font-bold text-teal-700 hover:text-teal-800 no-underline ml-1">
                                            Lihat →
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @include('admin.partials.pagination', ['paginator' => $schedules, 'label' => 'jadwal'])
        @endif
    </div>
</div>

{{-- MODAL EDIT TANGGAL & JAM JADWAL ARMADA --}}
@php $todayWib = now('Asia/Jakarta')->toDateString(); @endphp
<div id="editScheduleModal" class="fixed inset-0 z-50 bg-slate-900/50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl w-full max-w-md shadow-2xl border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-extrabold text-slate-900">Edit Tanggal &amp; Jam Jadwal</h3>
                <p id="editScheduleSubtitle" class="text-[11px] text-slate-500 mt-0.5"></p>
            </div>
            <button type="button" id="closeEditScheduleModal" class="text-slate-400 hover:text-slate-700 text-xl leading-none cursor-pointer">&times;</button>
        </div>

        <form id="editScheduleForm" method="POST" class="p-5 space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="editStartDate" class="block text-xs font-bold text-slate-700 mb-1">Tanggal Mulai</label>
                <input
                    id="editStartDate"
                    type="date"
                    name="start_date"
                    min="{{ $todayWib }}"
                    data-today="{{ $todayWib }}"
                    required
                    class="w-full text-xs sm:text-sm bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 focus:bg-white focus:outline-none focus:border-teal-600"
                >
            </div>

            <div id="editEndDateGroup">
                <label for="editEndDate" class="block text-xs font-bold text-slate-700 mb-1">Tanggal Selesai</label>
                <input
                    id="editEndDate"
                    type="date"
                    name="end_date"
                    min="{{ $todayWib }}"
                    data-today="{{ $todayWib }}"
                    class="w-full text-xs sm:text-sm bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 focus:bg-white focus:outline-none focus:border-teal-600"
                >
            </div>

            <div id="editDurationGroup" class="hidden">
                <label for="editDuration" class="block text-xs font-bold text-slate-700 mb-1">Durasi Sewa (Hari)</label>
                <input
                    id="editDuration"
                    type="number"
                    name="duration"
                    min="1"
                    max="30"
                    class="w-full text-xs sm:text-sm bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 focus:bg-white focus:outline-none focus:border-teal-600"
                >
            </div>

            <div>
                <label for="editTime" class="block text-xs font-bold text-slate-700 mb-1">Jam Keberangkatan / Penjemputan</label>
                <input
                    id="editTime"
                    type="time"
                    name="time"
                    class="w-full text-xs sm:text-sm bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 focus:bg-white focus:outline-none focus:border-teal-600"
                >
            </div>

            <div>
                <label for="editDriverName" class="block text-xs font-bold text-slate-700 mb-1">Nama Supir / Driver</label>
                <input
                    id="editDriverName"
                    type="text"
                    name="driver_name"
                    maxlength="120"
                    placeholder="Contoh: Pak Budi"
                    class="w-full text-xs sm:text-sm bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 focus:bg-white focus:outline-none focus:border-teal-600"
                >
            </div>

            <div class="pt-2 flex justify-end gap-2">
                <button type="button" id="cancelEditScheduleModal" class="px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100 rounded-xl transition cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 text-xs font-bold text-white bg-teal-700 hover:bg-teal-800 rounded-xl transition cursor-pointer">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById('editScheduleModal');
        const form = document.getElementById('editScheduleForm');
        const subtitle = document.getElementById('editScheduleSubtitle');
        const startDateInput = document.getElementById('editStartDate');
        const endDateInput = document.getElementById('editEndDate');
        const durationInput = document.getElementById('editDuration');
        const timeInput = document.getElementById('editTime');
        const driverInput = document.getElementById('editDriverName');
        const endDateGroup = document.getElementById('editEndDateGroup');
        const durationGroup = document.getElementById('editDurationGroup');
        const closeBtn = document.getElementById('closeEditScheduleModal');
        const cancelBtn = document.getElementById('cancelEditScheduleModal');

        function closeModal() {
            modal?.classList.add('hidden');
        }

        function syncEndDateBounds(adjustValue = false) {
            const todayWib = startDateInput?.dataset.today || '';
            const startVal = startDateInput?.value || '';
            // Tanggal mulai lama yang sudah lewat boleh dipertahankan, tetapi tidak boleh dipindah ke tanggal lampau lain.
            const keepsPastStart = startVal !== '' && startVal === startDateInput.dataset.original && startVal < todayWib;
            startDateInput.min = keepsPastStart ? startVal : todayWib;
            const minEnd = keepsPastStart ? startVal : (startVal && (!todayWib || startVal > todayWib)) ? startVal : todayWib;
            if (endDateInput && minEnd) {
                endDateInput.min = minEnd;
                if (adjustValue && !endDateInput.disabled && endDateInput.value && endDateInput.value < minEnd) {
                    endDateInput.value = minEnd;
                }
            }
        }

        function openEditModalFromButton(btn, focusDriver = false) {
            const type = btn.dataset.type;

            form.action = btn.dataset.action;
            subtitle.textContent = `${btn.dataset.plate} · ${btn.dataset.title}`;
            startDateInput.value = btn.dataset.startDate || '';
            startDateInput.dataset.original = startDateInput.value;
            timeInput.value = btn.dataset.time || '';
            if (driverInput) {
                driverInput.value = btn.dataset.driver || '';
            }

            if (type === 'booking') {
                endDateGroup.classList.add('hidden');
                endDateInput.disabled = true;
                durationGroup.classList.remove('hidden');
                durationInput.disabled = false;
                durationInput.required = true;
                durationInput.value = btn.dataset.duration || '1';
                timeInput.required = true;
            } else {
                durationGroup.classList.add('hidden');
                durationInput.disabled = true;
                durationInput.required = false;
                endDateGroup.classList.remove('hidden');
                endDateInput.disabled = false;
                endDateInput.value = btn.dataset.endDate || btn.dataset.startDate || '';
                timeInput.required = false;
            }

            syncEndDateBounds(false);

            modal?.classList.remove('hidden');
            if (focusDriver) {
                driverInput?.focus();
            }
        }

        startDateInput?.addEventListener('change', () => syncEndDateBounds(true));

        document.querySelectorAll('.edit-schedule-btn').forEach((btn) => {
            btn.addEventListener('click', () => openEditModalFromButton(btn, false));
        });

        document.querySelectorAll('.quick-driver-btn').forEach((quickBtn) => {
            quickBtn.addEventListener('click', () => {
                const row = quickBtn.closest('tr');
                const editBtn = row?.querySelector('.edit-schedule-btn');
                if (editBtn) {
                    openEditModalFromButton(editBtn, true);
                }
            });
        });

        closeBtn?.addEventListener('click', closeModal);
        cancelBtn?.addEventListener('click', closeModal);
        modal?.addEventListener('click', (e) => {
            if (e.target === modal) {
                closeModal();
            }
        });
    });
</script>
@endpush
