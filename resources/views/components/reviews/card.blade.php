@props(['review'])

@php
    $isEnglish = app()->getLocale() === 'en';

    $tagLabels = [
        'driver_ramah' => $isEnglish ? 'Friendly & Punctual Driver' : 'Driver Ramah & Tepat Waktu',
        'armada_bersih' => $isEnglish ? 'Clean Vehicle & Cold AC' : 'Armada Bersih & AC Dingin',
        'rute_tepat' => $isEnglish ? 'Accurate Travel Route' : 'Rute Perjalanan Tepat',
        'driver_berpengalaman' => $isEnglish ? 'Experienced Driver' : 'Driver Berpengalaman',
        'cs_responsif' => $isEnglish ? 'Fast Customer Service' : 'Respons CS Cepat',
        'mobil_nyaman' => $isEnglish ? 'Comfortable Car' : 'Mobil Nyaman',
    ];

    $serviceRatings = is_array($review->service_ratings)
        ? $review->service_ratings
        : [];

    $tags = is_array($review->experience_tags)
        ? $review->experience_tags
        : [];

    $photos = is_array($review->photos)
        ? $review->photos
        : [];
@endphp

<article class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="flex min-w-0 items-start gap-3">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-teal-50 text-sm font-extrabold text-teal-800">
                {{ strtoupper(mb_substr($review->customer_name ?? 'D', 0, 1)) }}
            </span>

            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="break-words font-bold text-slate-900">
                        {{ $review->customer_name }}
                    </h3>
                </div>

                <p class="mt-1 text-xs text-slate-500">
                    {{ $review->created_at?->translatedFormat('d M Y') ?? ($isEnglish ? 'Date not available' : 'Tanggal tidak tersedia') }}
                </p>
            </div>
        </div>

        <span class="rounded-full bg-amber-50 px-3 py-1 text-sm font-bold text-amber-800">
            ★ {{ $review->rating }} / 5
        </span>
    </div>

    @if ($serviceRatings !== [])
        <div class="mt-3 flex flex-wrap gap-x-3 gap-y-1 text-xs font-semibold text-slate-500">
            <span>{{ $isEnglish ? 'Vehicle' : 'Armada' }} {{ $serviceRatings['armada'] ?? '-' }}/5</span>
            <span aria-hidden="true">•</span>
            <span>Driver {{ $serviceRatings['driver'] ?? '-' }}/5</span>
            <span aria-hidden="true">•</span>
            <span>{{ $isEnglish ? 'Route' : 'Rute' }} {{ $serviceRatings['route'] ?? '-' }}/5</span>
        </div>
    @endif

    @if ($review->comment)
        <p class="mt-3 text-sm leading-6 text-slate-600">
            {{ $review->comment }}
        </p>
    @endif

    @if ($tags !== [])
        <div class="mt-3 flex flex-wrap gap-2">
            @foreach ($tags as $tag)
                <span class="rounded-full bg-teal-50 px-3 py-1 text-xs font-semibold text-teal-800">
                    {{ $tagLabels[$tag] ?? \Illuminate\Support\Str::headline($tag) }}
                </span>
            @endforeach
        </div>
    @endif

    @if ($photos !== [])
        <div class="mt-4 grid grid-cols-3 gap-2 sm:grid-cols-5">
            @foreach ($photos as $photo)
                @php
                    $photoUrl = \Illuminate\Support\Facades\Storage::disk('public')->url($photo);
                    $photoAlt = ($isEnglish ? 'Review photo from ' : 'Foto ulasan dari ') . $review->customer_name;
                @endphp
                <button
                    type="button"
                    data-review-photo-open
                    data-photo-src="{{ $photoUrl }}"
                    data-photo-alt="{{ $photoAlt }}"
                    class="block aspect-square w-full overflow-hidden rounded-lg bg-slate-100 cursor-zoom-in focus:outline-none focus:ring-2 focus:ring-teal-700"
                    aria-label="{{ $isEnglish ? 'View review photo' : 'Lihat foto ulasan' }}"
                >
                    <img
                        src="{{ $photoUrl }}"
                        alt="{{ $photoAlt }}"
                        loading="lazy"
                        class="h-full w-full object-cover transition duration-200 hover:scale-105"
                    >
                </button>
            @endforeach
        </div>
    @endif
</article>

@once
    <div
        id="reviewPhotoLightbox"
        class="fixed inset-0 z-[100] hidden items-center justify-center bg-slate-950/80 p-4 sm:p-6"
        role="dialog"
        aria-modal="true"
        aria-label="{{ $isEnglish ? 'Review photo preview' : 'Pratinjau foto ulasan' }}"
    >
        <div class="relative max-h-[90vh] max-w-4xl w-full flex items-center justify-center">
            <button
                type="button"
                id="reviewPhotoLightboxClose"
                aria-label="{{ $isEnglish ? 'Close photo' : 'Tutup foto' }}"
                class="absolute -top-3 -right-3 z-10 flex h-9 w-9 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-800 shadow-md transition hover:bg-slate-100 cursor-pointer focus:outline-none focus:ring-2 focus:ring-teal-700"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>

            <img
                id="reviewPhotoLightboxImg"
                src=""
                alt=""
                class="max-h-[85vh] max-w-full rounded-xl bg-white object-contain shadow-2xl"
            >
        </div>
    </div>

    <script>
        (function () {
            if (window.__reviewPhotoLightboxReady) {
                return;
            }
            window.__reviewPhotoLightboxReady = true;

            const modal = document.getElementById('reviewPhotoLightbox');
            const img = document.getElementById('reviewPhotoLightboxImg');
            const closeBtn = document.getElementById('reviewPhotoLightboxClose');

            if (!modal || !img || !closeBtn) {
                return;
            }

            function closeLightbox() {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                img.src = '';
                document.body.style.overflow = '';
            }

            document.addEventListener('click', function (event) {
                const trigger = event.target.closest('[data-review-photo-open]');
                if (trigger) {
                    img.src = trigger.getAttribute('data-photo-src') || '';
                    img.alt = trigger.getAttribute('data-photo-alt') || '';
                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                    document.body.style.overflow = 'hidden';
                    closeBtn.focus();
                    return;
                }

                if (event.target === modal) {
                    closeLightbox();
                }
            });

            closeBtn.addEventListener('click', closeLightbox);

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                    closeLightbox();
                }
            });
        })();
    </script>
@endonce
