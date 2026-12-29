@php
    $isEnglish = app()->getLocale() === 'en';
    $jogjaPackage = \App\Models\Package::query()
        ->where('is_active', true)
        ->where(function ($q) {
            $q->where('slug', 'jogja-heritage-borobudur-vip')
                ->orWhere('name', 'like', '%Jogja%');
        })
        ->first();
    $jogjaUrl = $jogjaPackage
        ? localized_route('packages.show', ['slug' => $jogjaPackage->slug])
        : localized_route('packages.index');
@endphp

{{-- FLOATING STICKY BOTTOM PROMO BAR (ALA TIKET.COM) --}}
<div
    id="djavaStickyPromoBar"
    role="region"
    aria-label="{{ $isEnglish ? 'Special promo banner' : 'Banner promo spesial' }}"
    class="fixed inset-x-3 bottom-3 z-40 mx-auto max-w-2xl rounded-2xl border border-amber-500/40 bg-amber-300 px-3 py-2.5 text-slate-950 shadow-2xl transition-all duration-200 sm:px-4"
>
    <div class="flex items-center justify-between gap-2.5 sm:gap-3">
        <button
            type="button"
            data-sticky-promo-close
            aria-label="{{ $isEnglish ? 'Dismiss promo bar' : 'Tutup bar promo' }}"
            class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-base font-bold text-slate-800 transition hover:bg-amber-400/70 cursor-pointer"
        >
            &times;
        </button>

        <div class="flex min-w-0 flex-1 items-center gap-2">
            <span class="hidden sm:inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-teal-800 text-xs font-black text-amber-300">
                %
            </span>
            <p class="truncate text-xs font-extrabold leading-snug text-slate-950 sm:text-sm">
                {{ $isEnglish
                    ? 'Save up to 43%! Private Group Jogja from Rp 1.338.000*/pax'
                    : 'Hemat s.d. 43%! Private Trip Jogja makin ramai mulai Rp 1.338.000*/pax' }}
            </p>
        </div>

        <a
            href="{{ $jogjaUrl }}"
            class="shrink-0 whitespace-nowrap rounded-xl bg-teal-800 px-3.5 py-2 text-xs font-extrabold text-white shadow-sm no-underline transition hover:bg-teal-900 sm:px-4"
        >
            {{ $isEnglish ? 'Check Deal' : 'Cek Promo' }}
        </a>
    </div>
</div>

@push('scripts')
<script>
    (function () {
        const bar = document.getElementById('djavaStickyPromoBar');
        if (!bar) return;
        const key = 'djava_sticky_promo_closed';

        try {
            if (sessionStorage.getItem(key) === '1') {
                bar.classList.add('hidden');
                return;
            }
        } catch (e) {}

        bar.querySelector('[data-sticky-promo-close]')?.addEventListener('click', () => {
            bar.classList.add('hidden');
            try { sessionStorage.setItem(key, '1'); } catch (e) {}
        });
    })();
</script>
@endpush
