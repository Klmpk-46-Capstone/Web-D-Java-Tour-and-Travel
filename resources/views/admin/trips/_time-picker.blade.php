{{--
    Pemilih jam berbentuk dropdown angka (Jam & Menit). Tampilan awal 00 : 00 (placeholder),
    wajib dipilih sebelum form dikirim. Nilai gabungan dikirim lewat input hidden "departure_time".
    Param: $id (prefix id), $value (format H:i atau null).
--}}
@php
    $tpVal = preg_match('/^(\d{2}):(\d{2})/', (string) ($value ?? ''), $tpM) ? [$tpM[1], $tpM[2]] : ['', ''];
    $tpCls = 'w-full appearance-none text-xs sm:text-sm bg-white border border-slate-200 rounded-xl px-3 py-2.5 text-slate-800 font-mono font-bold focus:outline-none focus:border-teal-600 focus:ring-2 focus:ring-teal-600/15 transition cursor-pointer';
@endphp
<div class="time-picker" data-time-picker>
    <div class="flex items-center gap-2">
        <select id="{{ $id }}_h" required aria-label="Jam" data-tp="h" class="{{ $tpCls }} {{ $tpVal[0] === '' ? 'text-slate-400' : '' }}">
            <option value="" @selected($tpVal[0] === '')>00</option>
            @for ($h = 0; $h < 24; $h++)
                <option value="{{ sprintf('%02d', $h) }}" @selected($tpVal[0] === sprintf('%02d', $h))>{{ sprintf('%02d', $h) }}</option>
            @endfor
        </select>
        <span class="font-black text-slate-400">:</span>
        <select id="{{ $id }}_m" required aria-label="Menit" data-tp="m" class="{{ $tpCls }} {{ $tpVal[1] === '' ? 'text-slate-400' : '' }}">
            <option value="" @selected($tpVal[1] === '')>00</option>
            @for ($m = 0; $m < 60; $m += 5)
                <option value="{{ sprintf('%02d', $m) }}" @selected($tpVal[1] === sprintf('%02d', $m))>{{ sprintf('%02d', $m) }}</option>
            @endfor
        </select>
    </div>
    <input type="hidden" name="departure_time" value="{{ $tpVal[0] !== '' ? $tpVal[0] . ':' . $tpVal[1] : '' }}">
    <p class="mt-1 text-[10px] text-slate-400">Pilih jam &amp; menit (wajib diisi).</p>
</div>
