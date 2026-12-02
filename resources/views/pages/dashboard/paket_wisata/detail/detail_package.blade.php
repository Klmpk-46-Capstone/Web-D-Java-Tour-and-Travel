{{-- resources/views/pages/customer/paket_wisata/detail/detail_package.blade.php --}}
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $package->name }} - D'Java Tour &amp; Travel</title>
    <meta name="description" content="{{ $package->description ?: 'Detail paket wisata D’Java Tour & Travel.' }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body {
            font-family: 'DM Sans', Arial, sans-serif;
        }
    </style>
</head>

<body class="min-h-screen bg-slate-50 text-slate-800 antialiased">

    @php
        $formatRupiah = static fn($amount) => 'Rp ' . number_format((float) $amount, 0, ',', '.');

        $imageUrl = static function ($value) {
            if (!is_string($value) || trim($value) === '') {
                return null;
            }

            if (
                filter_var($value, FILTER_VALIDATE_URL) &&
                in_array(parse_url($value, PHP_URL_SCHEME), ['http', 'https'], true)
            ) {
                return $value;
            }

            if (!str_starts_with($value, 'http://') && !str_starts_with($value, 'https://')) {
                return asset('storage/' . ltrim($value, '/'));
            }

            return null;
        };

        $mainImage = $imageUrl($package->image_url ?? null);
        $tripOptions = $package->trips
            ->filter(
                fn($trip) => in_array($trip->status, ['available', 'open', 'almost_full'], true) &&
                    $trip->departure_date &&
                    \Illuminate\Support\Carbon::parse($trip->departure_date)
                        ->startOfDay()
                        ->gte(now()->startOfDay()) &&
                    (int) $trip->booked_seats < (int) $trip->quota,
            )
            ->sortBy('departure_date');

        $firstTrip = $tripOptions->first();
        $reviews = $package->reviews->where('is_approved', true)->where('is_hidden', false)->sortByDesc('created_at');

        $averageRating = $reviews->isNotEmpty() ? round($reviews->avg('rating'), 1) : (float) ($package->rating ?? 0);

        $vehicleList = isset($vehicles) ? collect($vehicles)->where('is_active', true) : collect();

        $includes = [
            'Transportasi sesuai ketentuan paket',
            'Biaya Driver sudah termasuk (Include) dalam paket',
            'Rencana perjalanan sesuai itinerary',
            'Informasi keberangkatan dari pengelola',
        ];

        $excludes = [
            'Pengeluaran pribadi di luar paket',
            'Tour Guide (Add-on opsional terpisah khusus Private Trip)',
            'Aktivitas opsional di luar itinerary',
        ];
    @endphp

    @include('components.navbar.navbar')

    <main class="mx-auto w-full max-w-screen-2xl px-4 py-6 sm:px-6 lg:px-8">

        {{-- FLASH MESSAGES NOTIFIKASI --}}
        @if (session('error'))
            <x-ui.alert variant="danger" title="Pemberitahuan Kuota Tiket" class="mb-5">
                {{ session('error') }}
            </x-ui.alert>
        @endif

        @if (session('success'))
            <x-ui.alert variant="success" title="Berhasil" class="mb-5">
                {{ session('success') }}
            </x-ui.alert>
        @endif

        {{-- Breadcrumb --}}
        <x-ui.breadcrumb :items="[
            ['label' => 'Kembali ke Paket Wisata', 'url' => route('packages.index')],
            ['label' => 'Paket Wisata', 'url' => route('packages.index')],
            ['label' => $package->name],
        ]" />

        {{-- Package heading --}}
        <section class="mb-5 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-4xl">
                @if ($package->badge)
                    <x-ui.badge variant="brand" size="md" class="mb-3 uppercase tracking-wide">
                        {{ $package->badge }}
                    </x-ui.badge>
                @endif

                <h1 class="text-3xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                    {{ $package->name }}
                </h1>

                <p class="mt-3 max-w-3xl text-base leading-7 text-slate-600 sm:text-lg">
                    {{ $package->description ?: 'Informasi perjalanan dan fasilitas paket wisata tersedia di halaman ini.' }}
                </p>
            </div>

            <div class="flex flex-wrap gap-2 text-sm">
                <span
                    class="inline-flex items-center gap-2 rounded-lg bg-blue-100 px-3 py-2 font-semibold text-blue-900">
                    {{ $package->duration ?: 'Durasi mengikuti paket' }}
                </span>
                <span
                    class="inline-flex items-center gap-2 rounded-lg bg-blue-100 px-3 py-2 font-semibold text-blue-900">
                    {{ $package->category }}
                </span>
                <span
                    class="inline-flex items-center gap-2 rounded-lg bg-amber-100 px-3 py-2 font-semibold text-amber-900">
                    <span aria-hidden="true">★</span>
                    {{ number_format($averageRating, 1) }}
                    ({{ $reviews->count() }} ulasan)
                </span>
            </div>
        </section>

        {{-- Main content and booking panel --}}
        <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-12">

            {{-- Kolom Kiri: Detail, Galeri, Itinerary, Ulasan (8 Kolom) --}}
            <div class="space-y-6 xl:col-span-8">

                @include('pages.dashboard.paket_wisata.detail.components.gallery')

                @include('pages.dashboard.paket_wisata.detail.components.vehicles')

                @include('pages.dashboard.paket_wisata.detail.components.itinerary')

                @include('pages.dashboard.paket_wisata.detail.components.facilities')

                @include('pages.dashboard.paket_wisata.detail.components.reviews')

            </div>

            @include('pages.dashboard.paket_wisata.detail.components.booking-panel')

        </div>

    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const sharingUnitPrice = Number('{{ (float) ($package->price ?? 0) }}');
            const privateTiers = @json($package->getPrivatePriceTiers());
            const tourGuideFee = Number('{{ (int) $package->getEffectiveTourGuideFee() }}');
            const packageDurationDays = Math.max(1, Number('{{ (int) $package->durationInDays() }}'));
            const minimumPax = 1;
            const privateMaxPax = 50;
            const dpRate = 30;
            const baseBookingFormUrl = `{{ route('booking.form', ['slug' => $package->slug]) }}`;

            const tripTypeRadios = document.querySelectorAll('input[name="trip_type"]');
            const tripTypeCardSharing = document.getElementById('tripTypeCardSharing');
            const tripTypeCardPrivate = document.getElementById('tripTypeCardPrivate');
            const sharingScheduleSection = document.getElementById('sharingScheduleSection');
            const privateScheduleSection = document.getElementById('privateScheduleSection');
            const privateTourGuideSection = document.getElementById('privateTourGuideSection');

            const priceModeLabel = document.getElementById('priceModeLabel');
            const displayUnitPrice = document.getElementById('displayUnitPrice');
            const priceSubnote = document.getElementById('priceSubnote');
            const displayDpPerPax = document.getElementById('displayDpPerPax');

            const tripSelect = document.getElementById('trip_id');
            const privateDepartureInput = document.getElementById('private_departure_date');
            const privateReturnInput = document.getElementById('private_return_date');
            const includeTourGuideCheckbox = document.getElementById('include_tour_guide');
            const privateTierChips = document.querySelectorAll('.private-tier-chip');

            const paxInput = document.getElementById('inputPax');
            const decreaseButton = document.getElementById('decreasePax');
            const increaseButton = document.getElementById('increasePax');
            const paxHintNote = document.getElementById('paxHintNote');

            const displayPackageSubtotal = document.getElementById('displayPackageSubtotal');
            const summaryTourGuideRow = document.getElementById('summaryTourGuideRow');
            const summaryGrandTotalRow = document.getElementById('summaryGrandTotalRow');
            const totalDisplay = document.getElementById('displayTotal');
            const dpDisplay = document.getElementById('displayDP');
            const remainingDisplay = document.getElementById('displayRemaining');
            const summaryPax = document.getElementById('summaryPax');
            const maxPaxText = document.getElementById('maxPaxText');
            const quotaSeatsText = document.getElementById('quotaSeatsText');
            const quotaBatchText = document.getElementById('quotaBatchText');
            const selectedTripVehicle = document.getElementById('selectedTripVehicle');
            const quotaStatusBadge = document.getElementById('quotaStatusBadge');
            const paxLimitAlert = document.getElementById('paxLimitAlert');
            const paxLimitMessage = document.getElementById('paxLimitMessage');
            const liveQuotaAlert = document.getElementById('liveQuotaAlert');
            const liveQuotaAlertText = document.getElementById('liveQuotaAlertText');
            const btnBookingBtn = document.getElementById('continueToBookingForm') || document.getElementById('btnBookingForm');
            const btnBookingText = document.getElementById('continueBookingBtnText') || document.getElementById('btnBookingText');
            const bookingModal = document.getElementById('bookingModal');
            const btnCloseModal = document.getElementById('btnCloseModal');
            const btnCancelModal = document.getElementById('btnCancelModal');

            if (!paxInput || !totalDisplay || !dpDisplay || !remainingDisplay) {
                return;
            }

            function formatNumber(value) {
                return Math.round(value).toLocaleString('id-ID');
            }

            function formatRupiah(value) {
                return 'Rp ' + formatNumber(value);
            }

            function getSelectedTripType() {
                const checked = document.querySelector('input[name="trip_type"]:checked');
                return checked ? checked.value : 'sharing';
            }

            function getPrivatePriceForPax(pax) {
                const safePax = Math.max(1, pax);
                for (const tier of privateTiers) {
                    const min = Number(tier.min_pax) || 1;
                    const max = tier.max_pax === null || tier.max_pax === undefined || tier.max_pax === '' ? null : Number(tier.max_pax);
                    if (safePax >= min && (max === null || safePax <= max)) {
                        return { price: Number(tier.price) || sharingUnitPrice, label: tier.label || '' };
                    }
                }
                const lastTier = privateTiers[privateTiers.length - 1];
                return lastTier
                    ? { price: Number(lastTier.price) || sharingUnitPrice, label: lastTier.label || '' }
                    : { price: sharingUnitPrice, label: '' };
            }

            function highlightActivePrivateTier(pax) {
                privateTierChips.forEach((chip) => {
                    const min = Number(chip.dataset.minPax) || 1;
                    const maxRaw = chip.dataset.maxPax;
                    const max = maxRaw === '' || maxRaw === undefined ? null : Number(maxRaw);
                    const isMatch = pax >= min && (max === null || pax <= max);

                    chip.classList.toggle('border-teal-600', isMatch);
                    chip.classList.toggle('bg-teal-50', isMatch);
                    chip.classList.toggle('ring-1', isMatch);
                    chip.classList.toggle('ring-teal-600', isMatch);
                    chip.classList.toggle('border-slate-200', !isMatch);
                    chip.classList.toggle('bg-white', !isMatch);
                });
            }

            // Dapatkan info trip yang saat ini dipilih (untuk Sharing Trip)
            function getSelectedTripInfo() {
                if (!tripSelect || tripSelect.selectedIndex < 0) {
                    return {
                        id: null,
                        quota: 20,
                        batch: 'B1',
                        formattedDate: '',
                        checkUrl: '',
                        vehicleName: '',
                        vehicleSeats: '',
                        vehicleTransmission: ''
                    };
                }
                const opt = tripSelect.options[tripSelect.selectedIndex];
                if (!opt || !opt.value) {
                    return {
                        id: null,
                        quota: 0,
                        batch: '-',
                        formattedDate: '',
                        checkUrl: '',
                        vehicleName: '',
                        vehicleSeats: '',
                        vehicleTransmission: ''
                    };
                }
                return {
                    id: opt.value,
                    quota: Math.max(0, parseInt(opt.dataset.quota, 10) || 0),
                    batch: opt.dataset.batch || 'B1',
                    formattedDate: opt.dataset.formattedDate || opt.text,
                    checkUrl: opt.dataset.checkUrl || '',
                    vehicleName: opt.dataset.vehicleName || '',
                    vehicleSeats: opt.dataset.vehicleSeats || '',
                    vehicleTransmission: opt.dataset.vehicleTransmission || ''
                };
            }

            function setBookingButtonState(disabled, label) {
                if (!btnBookingBtn) return;
                btnBookingBtn.classList.toggle('pointer-events-none', disabled);
                btnBookingBtn.classList.toggle('opacity-50', disabled);
                btnBookingBtn.classList.toggle('cursor-not-allowed', disabled);
                if (btnBookingText && label) {
                    btnBookingText.textContent = label;
                }
            }

            // Perbarui tampilan badge kuota & batas max pax (Sharing Trip)
            function updateQuotaDisplay(tripInfo) {
                if (getSelectedTripType() === 'private') {
                    if (maxPaxText) maxPaxText.textContent = privateMaxPax;
                    paxInput.max = privateMaxPax;
                    setBookingButtonState(false, 'Lanjut ke Formulir Booking');
                    return;
                }

                const quota = tripInfo.quota;

                if (maxPaxText) {
                    maxPaxText.textContent = quota;
                }
                if (quotaBatchText) {
                    quotaBatchText.textContent = 'Batch ' + tripInfo.batch;
                }
                if (quotaSeatsText) {
                    quotaSeatsText.textContent = quota + ' Kursi';
                }
                if (selectedTripVehicle) {
                    const vehicleParts = [];
                    if (tripInfo.vehicleName) {
                        vehicleParts.push(tripInfo.vehicleName);
                        if (tripInfo.vehicleSeats) vehicleParts.push(tripInfo.vehicleSeats + ' kursi');
                        if (tripInfo.vehicleTransmission) vehicleParts.push(tripInfo.vehicleTransmission);
                    }
                    selectedTripVehicle.textContent = vehicleParts.length
                        ? vehicleParts.join(' · ')
                        : 'Tipe armada diinformasikan admin saat jadwal tersedia.';
                }

                paxInput.max = Math.max(1, quota);

                if (quotaStatusBadge) {
                    if (quota <= 0) {
                        quotaStatusBadge.className =
                            'mt-2.5 flex items-center justify-between rounded-xl bg-rose-50 px-3.5 py-2.5 text-xs font-semibold text-rose-900 border border-rose-200';
                        quotaSeatsText.className = 'text-rose-700 font-extrabold text-sm';
                        quotaSeatsText.textContent = 'Habis (0 Kursi)';
                    } else if (quota <= 5) {
                        quotaStatusBadge.className =
                            'mt-2.5 flex items-center justify-between rounded-xl bg-amber-50 px-3.5 py-2.5 text-xs font-semibold text-amber-900 border border-amber-200';
                        quotaSeatsText.className = 'text-amber-700 font-extrabold text-sm';
                        quotaSeatsText.textContent = 'Sisa ' + quota + ' Kursi!';
                    } else {
                        quotaStatusBadge.className =
                            'mt-2.5 flex items-center justify-between rounded-xl bg-teal-50 px-3.5 py-2.5 text-xs font-semibold text-teal-900 border border-teal-200';
                        quotaSeatsText.className = 'text-teal-700 font-extrabold text-sm';
                        quotaSeatsText.textContent = quota + ' Kursi';
                    }
                }

                if (quota <= 0) {
                    setBookingButtonState(true, 'Kuota Jadwal Ini Penuh');
                } else {
                    setBookingButtonState(false, 'Lanjut ke Formulir Booking');
                    if (btnBookingBtn && tripInfo.id) {
                        const url = new URL(baseBookingFormUrl, window.location.origin);
                        url.searchParams.set('trip_type', 'sharing');
                        url.searchParams.set('trip_id', tripInfo.id);
                        url.searchParams.set('pax', paxInput.value || '1');
                        btnBookingBtn.href = url.toString();
                    }
                }
            }

            function syncTripTypeUI() {
                const isPrivate = getSelectedTripType() === 'private';

                if (tripTypeCardSharing && tripTypeCardPrivate) {
                    tripTypeCardSharing.classList.toggle('border-teal-600', !isPrivate);
                    tripTypeCardSharing.classList.toggle('bg-teal-50/70', !isPrivate);
                    tripTypeCardSharing.classList.toggle('border-slate-200', isPrivate);
                    tripTypeCardSharing.classList.toggle('bg-white', isPrivate);

                    tripTypeCardPrivate.classList.toggle('border-teal-600', isPrivate);
                    tripTypeCardPrivate.classList.toggle('bg-teal-50/70', isPrivate);
                    tripTypeCardPrivate.classList.toggle('border-slate-200', !isPrivate);
                    tripTypeCardPrivate.classList.toggle('bg-white', !isPrivate);
                }

                if (sharingScheduleSection) sharingScheduleSection.classList.toggle('hidden', isPrivate);
                if (privateScheduleSection) privateScheduleSection.classList.toggle('hidden', !isPrivate);
                if (privateTourGuideSection) privateTourGuideSection.classList.toggle('hidden', !isPrivate);

                if (tripSelect) {
                    tripSelect.required = !isPrivate;
                }
                if (privateDepartureInput) {
                    privateDepartureInput.required = isPrivate;
                }
                if (privateReturnInput) {
                    privateReturnInput.required = isPrivate;
                }

                if (paxHintNote) {
                    paxHintNote.textContent = isPrivate
                        ? 'Harga per pax makin hemat jika peserta lebih banyak.'
                        : 'Disesuaikan sisa kuota trip admin.';
                }

                if (isPrivate && (Number.parseInt(paxInput.value, 10) || 0) < 1) {
                    paxInput.value = 1;
                }

                hidePaxWarning();
                if (liveQuotaAlert) {
                    liveQuotaAlert.classList.add('hidden');
                }

                updateQuotaDisplay(getSelectedTripInfo());
                calculateTotal();
            }

            function calculateTotal() {
                const isPrivate = getSelectedTripType() === 'private';
                const maxQuota = isPrivate ? privateMaxPax : getSelectedTripInfo().quota;

                let pax = Number.parseInt(paxInput.value, 10);
                if (!Number.isFinite(pax) || pax < minimumPax) {
                    pax = minimumPax;
                }

                if (maxQuota > 0 && pax > maxQuota) {
                    pax = maxQuota;
                    showPaxWarning(isPrivate
                        ? `Maksimal peserta Private Trip per pemesanan adalah ${maxQuota} pax.`
                        : `Jumlah peserta disesuaikan ke kuota maksimal (${maxQuota} kursi).`);
                } else if (pax <= maxQuota) {
                    hidePaxWarning();
                }

                if (!isPrivate && maxQuota <= 0) {
                    pax = 0;
                }

                paxInput.value = pax;

                let activeUnitPrice = sharingUnitPrice;
                let tierLabel = '';
                if (isPrivate) {
                    const tierInfo = getPrivatePriceForPax(Math.max(1, pax));
                    activeUnitPrice = tierInfo.price;
                    tierLabel = tierInfo.label;
                    highlightActivePrivateTier(Math.max(1, pax));
                }

                const useGuide = isPrivate && Boolean(includeTourGuideCheckbox?.checked);
                const appliedGuideFee = useGuide ? tourGuideFee : 0;

                const packageSubtotal = activeUnitPrice * pax;
                const total = packageSubtotal + appliedGuideFee;
                const dp = Math.round(total * dpRate / 100);
                const remaining = total - dp;

                if (priceModeLabel) {
                    priceModeLabel.textContent = isPrivate
                        ? `Harga Private Trip (${tierLabel || (pax + ' Orang')})`
                        : 'Harga Sharing Trip';
                }
                if (displayUnitPrice) {
                    displayUnitPrice.textContent = formatNumber(activeUnitPrice);
                }
                if (priceSubnote) {
                    priceSubnote.textContent = isPrivate
                        ? 'Private grup • Driver termasuk (Include) • Tour Guide opsional'
                        : 'All-in • Driver termasuk (Include) • Harga per peserta';
                }
                if (displayDpPerPax) {
                    displayDpPerPax.textContent = formatRupiah(Math.round(activeUnitPrice * dpRate / 100));
                }

                if (displayPackageSubtotal) {
                    displayPackageSubtotal.textContent = formatRupiah(packageSubtotal);
                }
                if (summaryTourGuideRow) {
                    summaryTourGuideRow.classList.toggle('hidden', !useGuide);
                }
                if (summaryGrandTotalRow) {
                    summaryGrandTotalRow.classList.toggle('hidden', !useGuide);
                }

                totalDisplay.textContent = formatRupiah(total);
                dpDisplay.textContent = formatRupiah(dp);
                remainingDisplay.textContent = formatRupiah(remaining);

                if (summaryPax) {
                    summaryPax.textContent = pax;
                }

                decreaseButton.disabled = pax <= minimumPax || (!isPrivate && maxQuota <= 0);
                increaseButton.disabled = pax >= maxQuota || (!isPrivate && maxQuota <= 0);

                decreaseButton.classList.toggle('opacity-40', decreaseButton.disabled);
                increaseButton.classList.toggle('opacity-40', increaseButton.disabled);
            }

            function showPaxWarning(msg) {
                if (paxLimitAlert && paxLimitMessage) {
                    paxLimitMessage.textContent = msg;
                    paxLimitAlert.classList.remove('hidden');
                }
            }

            function hidePaxWarning() {
                if (paxLimitAlert) {
                    paxLimitAlert.classList.add('hidden');
                }
            }

            tripTypeRadios.forEach((radio) => {
                radio.addEventListener('change', syncTripTypeUI);
            });

            if (includeTourGuideCheckbox) {
                includeTourGuideCheckbox.addEventListener('change', calculateTotal);
            }

            if (privateDepartureInput && privateReturnInput) {
                privateDepartureInput.addEventListener('change', function() {
                    if (!privateDepartureInput.value) return;
                    privateReturnInput.min = privateDepartureInput.value;

                    const dep = new Date(privateDepartureInput.value + 'T00:00:00');
                    const curRet = privateReturnInput.value ? new Date(privateReturnInput.value + 'T00:00:00') : null;
                    if (!curRet || curRet < dep) {
                        const suggestedRet = new Date(dep);
                        suggestedRet.setDate(suggestedRet.getDate() + (packageDurationDays - 1));
                        const yyyy = suggestedRet.getFullYear();
                        const mm = String(suggestedRet.getMonth() + 1).padStart(2, '0');
                        const dd = String(suggestedRet.getDate()).padStart(2, '0');
                        privateReturnInput.value = `${yyyy}-${mm}-${dd}`;
                    }
                });
            }

            // Event saat pilihan tanggal Sharing berubah
            if (tripSelect) {
                tripSelect.addEventListener('change', function() {
                    const info = getSelectedTripInfo();
                    updateQuotaDisplay(info);

                    if (info.quota > 0 && Number.parseInt(paxInput.value, 10) > info.quota) {
                        paxInput.value = info.quota;
                        showPaxWarning('Jumlah peserta disesuaikan menjadi ' + info.quota +
                            ' pax sesuai sisa kuota tanggal ini.');
                    } else if (info.quota <= 0) {
                        paxInput.value = 0;
                        showPaxWarning('Maaf, kuota untuk jadwal batch ' + info.batch + ' sudah penuh.');
                    } else {
                        hidePaxWarning();
                    }

                    if (liveQuotaAlert) {
                        liveQuotaAlert.classList.add('hidden');
                    }

                    calculateTotal();
                });
            }

            // Tombol Kurang (-)
            decreaseButton.addEventListener('click', function() {
                const currentVal = Number.parseInt(paxInput.value, 10) || 1;
                if (currentVal > minimumPax) {
                    paxInput.value = currentVal - 1;
                    hidePaxWarning();
                    calculateTotal();
                }
            });

            // Tombol Tambah (+)
            increaseButton.addEventListener('click', function() {
                const isPrivate = getSelectedTripType() === 'private';
                const maxQuota = isPrivate ? privateMaxPax : getSelectedTripInfo().quota;
                const currentVal = Number.parseInt(paxInput.value, 10) || 1;

                if (currentVal >= maxQuota) {
                    showPaxWarning(isPrivate
                        ? `Batas maksimal peserta per pemesanan adalah ${maxQuota} pax.`
                        : `Batas maksimal peserta untuk tanggal ini adalah ${maxQuota} kursi (sesuai sisa kuota yang dibuat di admin).`);
                } else {
                    paxInput.value = currentVal + 1;
                    hidePaxWarning();
                    calculateTotal();
                }
            });

            paxInput.addEventListener('input', function() {
                const isPrivate = getSelectedTripType() === 'private';
                const maxQuota = isPrivate ? privateMaxPax : getSelectedTripInfo().quota;
                const val = Number.parseInt(paxInput.value, 10);
                if (val > maxQuota) {
                    showPaxWarning(isPrivate
                        ? `Maksimal peserta Private Trip adalah ${maxQuota} pax.`
                        : `Jumlah peserta melebihi sisa kuota (${maxQuota} kursi). Otomatis dibatasi ke ${maxQuota} pax.`);
                } else {
                    hidePaxWarning();
                }
                calculateTotal();
            });

            paxInput.addEventListener('change', calculateTotal);

            // Handler Tombol Lanjut ke Formulir Booking
            if (btnBookingBtn) {
                btnBookingBtn.addEventListener('click', function(e) {
                    const tripType = getSelectedTripType();
                    const requestedPax = Number.parseInt(paxInput.value, 10) || 1;

                    if (tripType === 'private') {
                        e.preventDefault();
                        const depDate = privateDepartureInput?.value;
                        const retDate = privateReturnInput?.value;

                        if (!depDate || !retDate) {
                            alert('Silakan tentukan Tanggal Keberangkatan dan Tanggal Kepulangan Private Trip terlebih dahulu.');
                            (!depDate ? privateDepartureInput : privateReturnInput)?.focus();
                            return;
                        }

                        if (retDate < depDate) {
                            alert('Tanggal Kepulangan tidak boleh lebih awal dari Tanggal Keberangkatan.');
                            privateReturnInput?.focus();
                            return;
                        }

                        if (requestedPax < 1) {
                            alert('Jumlah peserta minimal 1 orang.');
                            paxInput.focus();
                            return;
                        }

                        const targetUrl = new URL(baseBookingFormUrl, window.location.origin);
                        targetUrl.searchParams.set('trip_type', 'private');
                        targetUrl.searchParams.set('private_departure_date', depDate);
                        targetUrl.searchParams.set('private_return_date', retDate);
                        targetUrl.searchParams.set('pax', String(requestedPax));
                        targetUrl.searchParams.set('include_tour_guide', includeTourGuideCheckbox?.checked ? '1' : '0');
                        window.location.href = targetUrl.toString();
                        return;
                    }

                    // SHARING TRIP FLOW (TIDAK DIUBAH)
                    const tripInfo = getSelectedTripInfo();

                    if (!tripInfo.id) {
                        e.preventDefault();
                        alert('Silakan pilih tanggal keberangkatan terlebih dahulu.');
                        tripSelect?.focus();
                        return;
                    }

                    if (tripInfo.quota <= 0) {
                        e.preventDefault();
                        alert('Maaf, kuota untuk jadwal tanggal ini sudah penuh.');
                        return;
                    }

                    e.preventDefault();

                    if (btnBookingText) btnBookingText.textContent = 'Memeriksa ketersediaan kuota...';

                    const targetUrl = new URL(baseBookingFormUrl, window.location.origin);
                    targetUrl.searchParams.set('trip_type', 'sharing');
                    targetUrl.searchParams.set('trip_id', tripInfo.id);
                    targetUrl.searchParams.set('pax', requestedPax);

                    if (tripInfo.checkUrl) {
                        fetch(tripInfo.checkUrl)
                            .then(response => {
                                if (!response.ok) throw new Error('Network error');
                                return response.json();
                            })
                            .then(data => {
                                if (btnBookingText) btnBookingText.textContent = 'Lanjut ke Formulir Booking';

                                const liveSeats = data.remaining_seats;
                                const opt = tripSelect.options[tripSelect.selectedIndex];
                                if (opt) {
                                    opt.dataset.quota = liveSeats;
                                    opt.text = `${data.formatted_date} (Sisa ${liveSeats} Kursi)`;
                                }

                                updateQuotaDisplay({
                                    id: data.id,
                                    quota: liveSeats,
                                    batch: data.batch_name,
                                    formattedDate: data.formatted_date,
                                    checkUrl: tripInfo.checkUrl
                                });

                                if (liveSeats <= 0) {
                                    if (liveQuotaAlert && liveQuotaAlertText) {
                                        liveQuotaAlert.classList.remove('hidden');
                                        liveQuotaAlertText.textContent =
                                            `Maaf, kuota untuk jadwal tanggal ${data.formatted_date} (Batch ${data.batch_name}) baru saja habis karena telah dibooking oleh pengguna lain. Silakan pilih tanggal keberangkatan lainnya.`;
                                    }
                                    paxInput.value = 0;
                                    calculateTotal();
                                    return;
                                }

                                if (liveSeats < requestedPax) {
                                    if (liveQuotaAlert && liveQuotaAlertText) {
                                        liveQuotaAlert.classList.remove('hidden');
                                        liveQuotaAlertText.textContent =
                                            `Perhatian: Kuota baru saja terisi oleh pengguna lain. Sisa kuota saat ini tinggal ${liveSeats} kursi. Jumlah peserta Anda disesuaikan menjadi ${liveSeats} pax.`;
                                    }
                                    paxInput.value = liveSeats;
                                    calculateTotal();
                                    targetUrl.searchParams.set('pax', liveSeats);
                                    return;
                                }

                                if (liveQuotaAlert) liveQuotaAlert.classList.add('hidden');
                                window.location.href = targetUrl.toString();
                            })
                            .catch(() => {
                                if (btnBookingText) btnBookingText.textContent = 'Lanjut ke Formulir Booking';
                                window.location.href = targetUrl.toString();
                            });
                    } else {
                        if (btnBookingText) btnBookingText.textContent = 'Lanjut ke Formulir Booking';
                        window.location.href = targetUrl.toString();
                    }
                });
            }

            if (btnCloseModal && bookingModal) {
                btnCloseModal.addEventListener('click', () => {
                    bookingModal.classList.add('hidden');
                    bookingModal.classList.remove('flex');
                });
            }
            if (btnCancelModal && bookingModal) {
                btnCancelModal.addEventListener('click', () => {
                    bookingModal.classList.add('hidden');
                    bookingModal.classList.remove('flex');
                });
            }

            // Inisialisasi awal saat halaman pertama kali dibuka
            syncTripTypeUI();
        });
    </script>
</body>

</html>
