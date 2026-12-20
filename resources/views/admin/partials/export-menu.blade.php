{{-- Dropdown ekspor Excel / CSV. Param: $xlsxUrl, $csvUrl, $label (opsional), $align ('left'|'right'). --}}
<div class="relative" data-menu>
    <button type="button" data-menu-toggle aria-haspopup="menu" aria-expanded="false" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-bold text-slate-700 shadow-2xs transition hover:bg-slate-50 cursor-pointer">
        <svg class="h-4 w-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        <span>{{ $label ?? 'Ekspor Data' }}</span>
        <svg class="h-3.5 w-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
    </button>
    <div data-menu-panel role="menu" class="hidden absolute {{ ($align ?? 'left') === 'right' ? 'right-0' : 'left-0' }} z-30 mt-1.5 w-56 overflow-hidden rounded-xl border border-slate-200 bg-white p-1 shadow-lg">
        <a role="menuitem" href="{{ $xlsxUrl }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-xs font-bold text-slate-700 transition hover:bg-emerald-50 hover:text-emerald-800">
            <span class="grid h-7 w-7 place-items-center rounded-md bg-emerald-100 text-[10px] font-black text-emerald-700">XLS</span>
            <span>Excel (.xlsx)<span class="block text-[10px] font-medium text-slate-400">Rapi, siap cetak</span></span>
        </a>
        <a role="menuitem" href="{{ $csvUrl }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-xs font-bold text-slate-700 transition hover:bg-slate-50">
            <span class="grid h-7 w-7 place-items-center rounded-md bg-slate-100 text-[10px] font-black text-slate-600">CSV</span>
            <span>CSV (.csv)<span class="block text-[10px] font-medium text-slate-400">Data mentah</span></span>
        </a>
    </div>
</div>
