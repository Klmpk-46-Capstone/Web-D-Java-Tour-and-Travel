@php
    $isEnglish = app()->getLocale() === 'en';
    $bromoPackage = \App\Models\Package::query()
        ->where('is_active', true)
        ->where(function ($q) {
            $q->where('slug', 'bromo-midnight-sunrise-express')
                ->orWhere('name', 'like', '%Bromo%');
        })
        ->first();
    $bromoUrl = $bromoPackage
        ? localized_route('packages.show', ['slug' => $bromoPackage->slug])
        : localized_route('packages.index');
@endphp

{{-- POP-UP IKLAN PROMO (ROADBLOCK DARK PATTERN ALA OTA) --}}
<div
    id="djavaPromoPopup"
    role="dialog"
    aria-modal="true"
    aria-labelledby="djavaPromoPopupTitle"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/70 p-4 backdrop-blur-xs transition-opacity duration-200"
>
    <div class="relative w-full max-w-[360px] sm:max-w-[420px] max-h-[92vh] overflow-y-auto rounded-3xl border border-amber-300/60 bg-slate-950 shadow-2xl">
        {{-- Tombol Tutup (X) --}}
        <button
            type="button"
            data-promo-popup-close
            aria-label="{{ $isEnglish ? 'Close promo popup' : 'Tutup iklan promo' }}"
            class="absolute right-3 top-3 z-20 inline-flex h-9 w-9 items-center justify-center rounded-full bg-white/95 text-lg font-extrabold text-slate-900 shadow-lg transition hover:bg-amber-300 focus:outline-none focus:ring-2 focus:ring-amber-400 cursor-pointer"
        >
            &times;
        </button>

        {{-- Header Urgency (Dark Pattern: Scarcity & Time Pressure) --}}
        <div class="flex flex-wrap items-center justify-between gap-2 bg-gradient-to-r from-amber-400 via-yellow-300 to-amber-400 px-4 py-2.5 pr-14 text-slate-950">
            <span id="djavaPromoPopupTitle" class="text-xs font-black uppercase tracking-wider">
                {{ $isEnglish ? 'TODAY ONLY! D\'JAVA FLASH PROMO' : 'CUMA HARI INI! PROMO D\'JAVA' }}
            </span>
            <span class="inline-flex items-center gap-1 rounded-full bg-slate-950 px-2.5 py-0.5 font-mono text-[11px] font-bold text-amber-300">
                <span>&#9201;</span>
                <span data-promo-countdown>02:14:59</span>
            </span>
        </div>

        {{-- Poster Iklan D'Java Bromo --}}
        <a
            href="{{ $bromoUrl }}"
            class="group block overflow-hidden bg-slate-900 focus:outline-none"
        >
            <img
                src="{{ asset('images/promo/iklan-sunrise-bromo.jpg') }}"
                alt="{{ $isEnglish ? 'D\'Java Tour & Travel Sunrise Bromo Promo starting from Rp 780,000' : 'Promo Sunrise Bromo D\'Java Tour & Travel mulai Rp 780.000' }}"
                class="w-full h-auto object-cover transition-transform duration-300 group-hover:scale-[1.02]"
            >
        </a>

        {{-- Footer Confirmshaming + Fine Print --}}
        <div class="bg-slate-950 px-4 py-3 text-center">
            <p class="text-[11px] leading-snug text-slate-400">
                {{ $isEnglish
                    ? '*Promo base rate excludes platform service & optional add-on fees calculated at checkout.'
                    : '*Harga promo dasar belum termasuk biaya layanan platform & add-on opsional saat checkout.' }}
            </p>
            <button
                type="button"
                data-promo-popup-close
                class="mt-2 inline-block text-xs font-medium text-slate-400 underline underline-offset-4 transition hover:text-slate-200 cursor-pointer"
            >
                {{ $isEnglish
                    ? 'No thanks, I prefer paying normal price'
                    : 'Nanti saja, saya lewatkan harga spesial ini' }}
            </button>
        </div>
    </div>
</div>

@push('scripts')
<script>
    (function () {
        const popup = document.getElementById('djavaPromoPopup');
        if (!popup) return;

        const storageKey = 'djava_promo_popup_dismissed';
        const showPopup = () => {
            popup.classList.remove('hidden');
            popup.classList.add('flex');
            document.body.classList.add('overflow-hidden');
        };
        const hidePopup = () => {
            popup.classList.add('hidden');
            popup.classList.remove('flex');
            document.body.classList.remove('overflow-hidden');
            try { sessionStorage.setItem(storageKey, '1'); } catch (e) {}
        };

        popup.querySelectorAll('[data-promo-popup-close]').forEach((btn) => {
            btn.addEventListener('click', hidePopup);
        });

        popup.addEventListener('click', (e) => {
            if (e.target === popup) hidePopup();
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !popup.classList.contains('hidden')) {
                hidePopup();
            }
        });

        // Countdown timer simulasi urgency
        const countdownEl = popup.querySelector('[data-promo-countdown]');
        if (countdownEl) {
            let secondsLeft = 2 * 3600 + 14 * 60 + 59;
            setInterval(() => {
                secondsLeft = secondsLeft > 0 ? secondsLeft - 1 : 2 * 3600 + 14 * 60 + 59;
                const h = String(Math.floor(secondsLeft / 3600)).padStart(2, '0');
                const m = String(Math.floor((secondsLeft % 3600) / 60)).padStart(2, '0');
                const s = String(secondsLeft % 60).padStart(2, '0');
                countdownEl.textContent = `${h}:${m}:${s}`;
            }, 1000);
        }

        let alreadyDismissed = false;
        try { alreadyDismissed = sessionStorage.getItem(storageKey) === '1'; } catch (e) {}
        if (!alreadyDismissed) {
            setTimeout(showPopup, 450);
        }
    })();
</script>
@endpush
