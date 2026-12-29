@props([
    'variant' => 'home',
])

@php
    $isEnglish = app()->getLocale() === 'en';

    $jogjaPkg = \App\Models\Package::query()
        ->where('is_active', true)
        ->where(fn ($q) => $q->where('slug', 'jogja-heritage-borobudur-vip')->orWhere('name', 'like', '%Jogja%'))
        ->first();

    $ijenPkg = \App\Models\Package::query()
        ->where('is_active', true)
        ->where(fn ($q) => $q->where('slug', 'kawah-ijen-blue-fire-private')->orWhere('name', 'like', '%Ijen%'))
        ->first();

    $jogjaUrl = $jogjaPkg
        ? localized_route('packages.show', ['slug' => $jogjaPkg->slug])
        : localized_route('packages.index');

    $ijenUrl = $ijenPkg
        ? localized_route('packages.show', ['slug' => $ijenPkg->slug])
        : localized_route('packages.index');
@endphp

@if ($variant === 'catalog')
    {{-- COMPACT PROMO STRIP FOR KATALOG PAKET WISATA --}}
    <section aria-label="{{ $isEnglish ? 'Featured package promotions' : 'Promosi paket wisata' }}" class="mb-8">
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
            <a
                href="{{ $jogjaUrl }}"
                class="group relative overflow-hidden rounded-2xl border border-slate-200 bg-slate-950 shadow-sm transition duration-300 hover:-translate-y-0.5 hover:shadow-lg lg:col-span-7"
            >
                <img
                    src="{{ asset('images/promo/banner-makin-ramai-murah.jpg') }}"
                    alt="{{ $isEnglish ? 'The More the Merrier, Lower Price per Person - Private Trip Jogja & Borobudur' : 'Makin Ramai, Makin Murah - Private Trip Jogja & Borobudur' }}"
                    class="h-full w-full object-contain object-center transition-transform duration-500 group-hover:scale-[1.02]"
                    loading="lazy"
                >
                <span class="absolute left-3 top-3 rounded-full bg-amber-300 px-3 py-1 text-[11px] font-black uppercase tracking-wider text-slate-950 shadow-sm">
                    {{ $isEnglish ? 'GROUP SALE · UP TO 43% OFF' : 'PRIVATE SALE · HEMAT 43%' }}
                </span>
            </a>

            <a
                href="{{ $ijenUrl }}"
                class="group relative overflow-hidden rounded-2xl border border-slate-200 bg-slate-950 shadow-sm transition duration-300 hover:-translate-y-0.5 hover:shadow-lg lg:col-span-5"
            >
                <img
                    src="{{ asset('images/promo/banner-kawah-ijen.jpg') }}"
                    alt="{{ $isEnglish ? 'Hunt the Blue Fire of Kawah Ijen Promo starting from Rp 975,000' : 'Buru Api Biru Kawah Ijen mulai Rp 975.000' }}"
                    class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.02]"
                    loading="lazy"
                >
                <span class="absolute left-3 top-3 rounded-full bg-rose-600 px-3 py-1 text-[11px] font-black uppercase tracking-wider text-white shadow-sm">
                    {{ $isEnglish ? 'HOT DEAL · LIMITED QUOTA' : 'PROMO KILAT · KUOTA TERBATAS' }}
                </span>
            </a>
        </div>
    </section>
@else
    {{-- FULL PROMO BANNERS SECTION ON BERANDA --}}
    <section id="promo-spesial" aria-label="{{ $isEnglish ? 'Special promo deals' : 'Promo spesial paket wisata' }}" class="bg-indigo-50 py-6 md:py-10">
        <div class="container mx-auto px-4">
            <div class="mb-5 flex flex-col justify-between gap-2 sm:flex-row sm:items-end md:mb-7">
                <div>
                    <span class="mb-1.5 inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-amber-900">
                        <span>&#9889;</span>
                        {{ $isEnglish ? 'Special Travel Deals' : 'Promo Spesial Hari Ini' }}
                    </span>
                    <h2 class="m-0 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl md:text-4xl">
                        {{ $isEnglish ? 'More Group Members, Lower Price' : 'Makin Ramai, Makin Hemat' }}
                    </h2>
                </div>

                <p class="m-0 text-xs font-medium text-slate-500 sm:text-sm">
                    {{ $isEnglish
                        ? '*Promo base fare shown. Optional add-ons & platform fees apply at checkout.'
                        : '*Tarif promo dasar. Add-on opsional & biaya layanan tampil saat checkout.' }}
                </p>
            </div>

            <div class="grid grid-cols-1 gap-5 lg:grid-cols-12 lg:items-stretch">
                {{-- Banner 1: Private Trip Makin Ramai Makin Murah --}}
                <article class="group overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl lg:col-span-7 flex flex-col">
                    <a href="{{ $jogjaUrl }}" class="relative block flex-1 overflow-hidden bg-slate-950">
                        <img
                            src="{{ asset('images/promo/banner-makin-ramai-murah.jpg') }}"
                            alt="{{ $isEnglish ? 'Private Trip Jogja & Borobudur - More people, cheaper price per person' : 'Makin Ramai, Makin Murah - Private Trip Jogja & Borobudur' }}"
                            class="h-full w-full object-contain object-center transition-transform duration-500 group-hover:scale-[1.02]"
                            loading="lazy"
                        >
                        <div class="absolute left-3 top-3 flex flex-wrap items-center gap-2">
                            <span class="rounded-full bg-amber-300 px-3 py-1 text-[11px] font-black uppercase tracking-wider text-slate-950 shadow-sm">
                                {{ $isEnglish ? 'PRIVATE GROUP SALE · SAVE 43%' : 'PRIVATE SALE · HEMAT S.D. 43%' }}
                            </span>
                            <span class="rounded-full bg-slate-950/80 px-2.5 py-1 text-[11px] font-bold text-white backdrop-blur-xs">
                                {{ $isEnglish ? '9 people viewing' : '9 orang melihat promo ini' }}
                            </span>
                        </div>
                    </a>
                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 bg-white px-5 py-3.5">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-extrabold text-slate-900">
                                {{ $isEnglish ? 'Jogja & Borobudur Private Group (3D2N)' : 'Private Trip Jogja & Borobudur (3H2M)' }}
                            </p>
                            <p class="text-xs text-slate-500">
                                <span class="line-through text-slate-400">Rp 2.354.000</span>
                                <span class="ml-1.5 font-extrabold text-teal-700">Rp 1.338.000*</span>
                                <span>/ {{ $isEnglish ? 'pax (7+ pax)' : 'orang (7+ pax)' }}</span>
                            </p>
                        </div>
                        <a
                            href="{{ $jogjaUrl }}"
                            class="shrink-0 rounded-xl bg-teal-700 px-4 py-2 text-xs font-bold text-white no-underline transition hover:bg-teal-800"
                        >
                            {{ $isEnglish ? 'Check Group Price' : 'Cek Harga Grupmu' }} &rarr;
                        </a>
                    </div>
                </article>

                {{-- Banner 2: Flash Sale Kawah Ijen --}}
                <article class="group overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl lg:col-span-5 flex flex-col">
                    <a href="{{ $ijenUrl }}" class="relative block flex-1 overflow-hidden bg-slate-950">
                        <img
                            src="{{ asset('images/promo/banner-kawah-ijen.jpg') }}"
                            alt="{{ $isEnglish ? 'Hunt Blue Fire at Kawah Ijen starting from Rp 975,000' : 'Buru Api Biru Kawah Ijen mulai Rp 975.000' }}"
                            class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.02]"
                            loading="lazy"
                        >
                        <div class="absolute left-3 top-3 flex flex-wrap items-center gap-2">
                            <span class="rounded-full bg-rose-600 px-3 py-1 text-[11px] font-black uppercase tracking-wider text-white shadow-sm">
                                {{ $isEnglish ? 'FLASH SALE · 22% OFF' : 'FLASH SALE · DISKON 22%' }}
                            </span>
                        </div>
                    </a>
                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 bg-white px-5 py-3.5">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-extrabold text-slate-900">
                                {{ $isEnglish ? 'Kawah Ijen Blue Fire (2D1N)' : 'Buru Api Biru Kawah Ijen (2H1M)' }}
                            </p>
                            <p class="text-xs text-slate-500">
                                <span class="line-through text-slate-400">Rp 1.250.000</span>
                                <span class="ml-1.5 font-extrabold text-rose-600">Rp 975.000*</span>
                                <span>/ {{ $isEnglish ? 'pax' : 'orang' }}</span>
                            </p>
                        </div>
                        <a
                            href="{{ $ijenUrl }}"
                            class="shrink-0 rounded-xl bg-teal-700 px-4 py-2 text-xs font-bold text-white no-underline transition hover:bg-teal-800"
                        >
                            {{ $isEnglish ? 'View Details' : 'Lihat Rincian' }} &rarr;
                        </a>
                    </div>
                </article>
            </div>
        </div>
    </section>
@endif
