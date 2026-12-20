{{--
    Pemilih jam analog satu dial: cincin luar = jam (1-12 + AM/PM), cincin dalam = menit.
    Tampil 00:00 (placeholder) sampai dipilih; wajib diisi sebelum form dikirim.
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

    <div data-tp-modal class="hidden fixed inset-0 z-[60] items-center justify-center overflow-y-auto bg-slate-900/60 p-3 backdrop-blur-xs" role="dialog" aria-modal="true" aria-label="Pilih jam keberangkatan">
        <div class="w-full max-w-[19rem] rounded-3xl bg-white p-4 shadow-2xl">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-baseline gap-1 font-mono text-4xl font-black tracking-tight">
                    <button type="button" data-tp-seg="h" class="rounded-xl px-2 py-0.5 transition cursor-pointer"><span data-tp-disp-h>00</span></button><span class="text-slate-300">:</span><button type="button" data-tp-seg="m" class="rounded-xl px-2 py-0.5 transition cursor-pointer"><span data-tp-disp-m>00</span></button>
                </div>
                <div class="flex flex-col gap-1">
                    <button type="button" data-tp-ap="AM" class="rounded-lg px-3 py-1 text-[11px] font-extrabold transition cursor-pointer">AM</button>
                    <button type="button" data-tp-ap="PM" class="rounded-lg px-3 py-1 text-[11px] font-extrabold transition cursor-pointer">PM</button>
                </div>
            </div>

            <p data-tp-step class="mt-3 text-center text-[11px] font-bold text-slate-500">Pilih jam (lingkar luar)</p>
            <div data-tp-dial class="relative mx-auto mt-2 aspect-square w-full max-w-[16.5rem] rounded-full bg-slate-100 select-none">
                <div class="pointer-events-none absolute inset-[24%] rounded-full bg-white shadow-inner"></div>
            </div>

            <p data-tp-error class="mt-3 hidden text-center text-[11px] font-bold text-rose-600">Pilih jam dan menit terlebih dahulu.</p>
            <div class="mt-4 grid grid-cols-2 gap-2">
                <button type="button" data-tp-cancel class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 transition hover:bg-slate-50 cursor-pointer">Batal</button>
                <button type="button" data-tp-apply class="rounded-xl bg-teal-700 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-teal-800 cursor-pointer">Terapkan</button>
            </div>
        </div>
    </div>
</div>
