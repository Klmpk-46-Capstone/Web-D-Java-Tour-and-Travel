{{--
    Navigasi halaman daftar admin: info jumlah data + tombol Sebelumnya / Selanjutnya.
    Selalu tampil selama ada data; tombol nonaktif bila tidak ada halaman lain.
    Opsi: $paginator (LengthAwarePaginator), $label (nama data, mis. "armada").
--}}
@if ($paginator->total() > 0)
    @php
        $btn = 'inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-3 py-1.5 font-bold text-slate-700';
        $on = $btn . ' transition hover:border-teal-700 hover:text-teal-700 no-underline';
        $off = $btn . ' cursor-not-allowed opacity-40';
    @endphp
    <nav class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-4 py-3 text-xs" aria-label="Navigasi halaman {{ $label ?? 'data' }}">
        <p class="m-0 font-medium text-slate-500">
            Menampilkan {{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} dari {{ $paginator->total() }} {{ $label ?? 'data' }}
        </p>
        <div class="flex items-center gap-2">
            @if ($paginator->onFirstPage())
                <span class="{{ $off }}" aria-disabled="true">&larr; Sebelumnya</span>
            @else
                <a href="{{ $paginator->url(min($paginator->currentPage() - 1, $paginator->lastPage())) }}" rel="prev" class="{{ $on }}">&larr; Sebelumnya</a>
            @endif
            <span class="px-2 font-bold text-slate-700 tabular-nums">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $on }}">Selanjutnya &rarr;</a>
            @else
                <span class="{{ $off }}" aria-disabled="true">Selanjutnya &rarr;</span>
            @endif
        </div>
    </nav>
@endif
