{{--
    Pemilih jam berbentuk dial analog (jam di atas, menit di bawah, AM/PM). Tampil 00:00 (placeholder)
    sampai dipilih; wajib diisi sebelum form dikirim. Nilai dikirim lewat input hidden "departure_time".
    Param: $id (prefix id), $value (format H:i atau null).
--}}
@php $tpHas = preg_match('/^\d{2}:\d{2}/', (string) ($value ?? '')); @endphp
<div data-time-picker>
    <input type="hidden" name="departure_time" value="{{ $tpHas ? substr($value, 0, 5) : '' }}">
    <button type="button" id="{{ $id }}_h" data-tp-open aria-haspopup="dialog"
            class="flex w-full items-center justify-between gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-left text-sm font-mono font-bold transition hover:border-slate-300 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/15 cursor-pointer">
        <span data-tp-label class="{{ $tpHas ? 'text-slate-800' : 'text-slate-400' }}">{{ $tpHas ? substr($value, 0, 5) : '00:00' }}</span>
        <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" stroke-width="2"/><path stroke-linecap="round" stroke-width="2" d="M12 7v5l3 2"/></svg>
    </button>
    <p class="mt-1 text-[10px] text-slate-400" data-tp-hint>Klik untuk memilih jam &amp; menit (wajib diisi).</p>

    <div data-tp-modal class="hidden fixed inset-0 z-[60] overflow-y-auto bg-slate-900/60 p-3 sm:p-4" role="dialog" aria-modal="true" aria-label="Pilih jam keberangkatan">
        <div class="mx-auto my-4 w-full max-w-xs rounded-2xl bg-white p-4 shadow-2xl">
            <div class="mb-3 flex items-center justify-center gap-1 font-mono text-3xl font-black tracking-tight">
                <span data-tp-disp-h class="rounded-lg px-2 py-0.5">00</span><span class="text-slate-300">:</span><span data-tp-disp-m class="rounded-lg px-2 py-0.5">00</span>
            </div>

            <p class="mb-1 text-center text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Jam</p>
            <div data-tp-dial="h" class="relative mx-auto h-48 w-48 rounded-full bg-slate-100 select-none"></div>
            <div class="mt-2 flex items-center justify-center gap-2">
                <button type="button" data-tp-ap="AM" class="rounded-full px-4 py-1.5 text-xs font-extrabold cursor-pointer">AM</button>
                <button type="button" data-tp-ap="PM" class="rounded-full px-4 py-1.5 text-xs font-extrabold cursor-pointer">PM</button>
            </div>

            <p class="mb-1 mt-4 text-center text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Menit</p>
            <div data-tp-dial="m" class="relative mx-auto h-48 w-48 rounded-full bg-slate-100 select-none"></div>

            <p data-tp-error class="mt-3 hidden text-center text-[11px] font-bold text-rose-600">Pilih jam dan menit terlebih dahulu.</p>
            <div class="mt-4 grid grid-cols-2 gap-2">
                <button type="button" data-tp-cancel class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 transition hover:bg-slate-50 cursor-pointer">Batal</button>
                <button type="button" data-tp-apply class="rounded-xl bg-blue-600 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-blue-700 cursor-pointer">Terapkan</button>
            </div>
        </div>
    </div>
</div>
