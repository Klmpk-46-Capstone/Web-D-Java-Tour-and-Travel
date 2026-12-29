{{-- Kolom Kanan: Panel Booking (4 Kolom) --}}
<aside class="w-full space-y-4 xl:sticky xl:top-24 xl:self-start xl:col-span-4">

    @php
        $unitPrice = (float) $package->price;
        $privateTiers = $package->getPrivatePriceTiers();
        $tourGuideFee = $package->getEffectiveTourGuideFee();
        $durationDays = $package->durationInDays();
        $minimumPax = 1;
        $availableTrips = $tripOptions->values();
        $firstTripQuota = $firstTrip ? max(0, (int) $firstTrip->remaining_seats) : 20;
        $initialPax = 1;
        $downPaymentRate = 30;
        $downPaymentPerPerson = $unitPrice * $downPaymentRate / 100;
        $initialTotal = $unitPrice * $initialPax;
        $initialDownPayment = $initialTotal * $downPaymentRate / 100;
        $initialRemaining = $initialTotal - $initialDownPayment;
    @endphp

    <section class="rounded-2xl bg-white p-5 shadow-md ring-1 ring-slate-100 sm:p-6">

        {{-- FLASH MESSAGE / NOTIFIKASI KUOTA DARI SERVER --}}
        @if (session('error'))
            <div class="mb-4 rounded-xl border border-rose-300 bg-rose-50 p-3.5 text-xs text-rose-900 shadow-sm">
                <div class="flex items-start gap-2.5">
                    <svg class="h-4 w-4 shrink-0 text-rose-600 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <div>
                        <p class="font-bold text-rose-800">Peringatan Kuota Tiket:</p>
                        <p class="mt-1 leading-relaxed text-slate-700">{{ session('error') }}</p>
                    </div>
                </div>
            </div>
        @endif

        {{-- LIVE ALERT KUOTA BERUBAH / HABIS KARENA USER LAIN BOOKING DULUAN --}}
        <div id="liveQuotaAlert" class="hidden mb-4 rounded-xl border border-amber-300 bg-amber-50 p-3.5 text-xs text-amber-900 shadow-sm">
            <div class="flex items-start gap-2.5">
                <svg class="h-4 w-4 shrink-0 text-amber-600 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <div>
                    <p class="font-bold text-amber-800" id="liveQuotaAlertTitle">Informasi Kuota Terkini:</p>
                    <p class="mt-1 leading-relaxed text-amber-950" id="liveQuotaAlertText"></p>
                </div>
            </div>
        </div>

        {{-- URGENCY & SCARCITY CUE (DARK PATTERN ALA OTA) --}}
        <div class="mb-4 flex items-center justify-between gap-2 rounded-xl border border-amber-200 bg-amber-50/90 px-3 py-2 text-xs font-bold text-amber-900">
            <span class="inline-flex items-center gap-1.5">
                <span class="h-2 w-2 rounded-full bg-rose-500 animate-pulse"></span>
                14 wisatawan menyukai paket ini
            </span>
            <span class="rounded-full bg-amber-200/80 px-2 py-0.5 text-[10px] font-extrabold uppercase text-amber-950">Promo Aktif</span>
        </div>

        {{-- HARGA PAKET --}}
        <div class="mb-5">
            <p id="priceModeLabel" class="text-xs font-bold uppercase tracking-wide text-slate-500">
                Harga Sharing Trip
            </p>

            <div class="mt-1 flex items-end justify-between gap-3">
                <div>
                    <span class="block text-3xl font-extrabold leading-tight text-slate-900 sm:text-4xl">
                        Rp
                    </span>

                    <p id="displayUnitPrice" class="text-3xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl">
                        {{ number_format($unitPrice, 0, ',', '.') }}
                    </p>
                </div>

                <span class="mb-2 text-sm text-slate-500">/ orang</span>
            </div>

            <p id="priceSubnote" class="mt-2 text-xs font-semibold text-teal-700">
                All-in &bull; Driver termasuk (Include) &bull; Harga per peserta
            </p>
        </div>

        {{-- INFORMASI DP --}}
        <div class="mb-5 rounded-xl bg-blue-50 p-4">
            <div class="flex items-center justify-between gap-2">
                <p class="text-sm font-medium text-teal-800">
                    Uang Muka (DP) Ringan:
                </p>

                <span class="rounded-full bg-teal-200 px-2 py-1 text-xs font-bold text-teal-800">
                    {{ $downPaymentRate }}%
                </span>
            </div>

            <div class="mt-1 flex flex-wrap items-baseline gap-1">
                <span id="displayDpPerPax" class="text-2xl font-extrabold text-teal-700">
                    Rp {{ number_format($downPaymentPerPerson, 0, ',', '.') }}
                </span>

                <span class="text-xs text-slate-600">/ pax</span>
            </div>

            <p class="mt-2 text-sm leading-relaxed text-slate-600">
                Amankan jadwal perjalanan Anda dengan membayar uang muka.
                Sisa pelunasan dibayarkan sesuai ketentuan pembayaran paket.
            </p>
        </div>

        {{-- FORM PILIHAN BOOKING --}}
        <form
            id="packageBookingForm"
            action="{{ route('booking.store') }}"
            method="POST"
            class="space-y-4"
        >
            @csrf

            <input type="hidden" name="package_id" value="{{ $package->id }}">

            {{-- OPSI TIPE PERJALANAN (RADIO BOX: SHARING VS PRIVATE) --}}
            <div>
                <span class="mb-2 block text-sm font-semibold text-slate-800">
                    Tipe Perjalanan
                </span>

                <div class="grid grid-cols-2 gap-2.5">
                    <label
                        id="tripTypeCardSharing"
                        class="trip-type-card cursor-pointer rounded-xl border-2 border-teal-600 bg-teal-50/70 p-3 transition"
                    >
                        <span class="flex items-center gap-2">
                            <input
                                type="radio"
                                name="trip_type"
                                value="sharing"
                                checked
                                class="h-4 w-4 text-teal-700 focus:ring-teal-600"
                            >
                            <span class="text-xs sm:text-sm font-extrabold text-slate-900">Sharing Trip</span>
                        </span>
                        <span class="mt-1 block text-[11px] leading-snug text-slate-600">
                            Jadwal tetap &amp; lebih hemat
                        </span>
                    </label>

                    <label
                        id="tripTypeCardPrivate"
                        class="trip-type-card cursor-pointer rounded-xl border-2 border-slate-200 bg-white p-3 transition hover:border-teal-300"
                    >
                        <span class="flex items-center gap-2">
                            <input
                                type="radio"
                                name="trip_type"
                                value="private"
                                class="h-4 w-4 text-teal-700 focus:ring-teal-600"
                            >
                            <span class="text-xs sm:text-sm font-extrabold text-slate-900">Private Trip</span>
                        </span>
                        <span class="mt-1 block text-[11px] leading-snug text-slate-600">
                            Tanggal bebas &amp; grup sendiri
                        </span>
                    </label>
                </div>
            </div>

            {{-- TANGGAL KEBERANGKATAN (SHARING TRIP: JADWAL ADMIN) --}}
            <div id="sharingScheduleSection">
                <div class="mb-2 flex items-center justify-between">
                    <label for="trip_id" class="block text-sm font-semibold text-slate-800">
                        Pilih Tanggal Keberangkatan
                    </label>
                </div>

                <div class="relative">
                    <select
                        id="trip_id"
                        name="trip_id"
                        required
                        class="w-full rounded-xl border-0 bg-blue-50 px-4 py-3 pr-9 text-sm text-slate-700 outline-none ring-1 ring-blue-100 focus:ring-2 focus:ring-teal-600"
                    >
                        <option value="">Pilih jadwal keberangkatan</option>

                        @foreach ($availableTrips as $trip)
                            @if (!empty($trip->departure_date))
                                <option
                                    value="{{ $trip->id }}"
                                    data-date="{{ \Illuminate\Support\Carbon::parse($trip->departure_date)->format('Y-m-d') }}"
                                    data-formatted-date="{{ \Illuminate\Support\Carbon::parse($trip->departure_date)->translatedFormat('d F Y') }}"
                                    data-quota="{{ $trip->remaining_seats }}"
                                    data-total-quota="{{ $trip->quota }}"
                                    data-booked="{{ $trip->booked_seats }}"
                                    data-batch="{{ $trip->batch_name }}"
                                    data-check-url="{{ route('trips.check-quota', $trip->id) }}"
                                    data-vehicle-name="{{ $trip->vehicle?->name }}"
                                    data-vehicle-seats="{{ $trip->vehicle?->seats }}"
                                    data-vehicle-transmission="{{ $trip->vehicle?->transmission }}"
                                    @selected($firstTrip && $firstTrip->id === $trip->id)
                                >
                                    {{ \Illuminate\Support\Carbon::parse($trip->departure_date)->translatedFormat('d F Y') }} (Sisa {{ $trip->remaining_seats }} Kursi)@if ($trip->vehicle) &middot; {{ $trip->vehicle->name }} &middot; {{ $trip->vehicle->seats }} kursi &middot; {{ $trip->vehicle->transmission ?: 'Transmisi fleksibel' }}@endif
                                </option>
                            @endif
                        @endforeach
                    </select>
                </div>

                <p id="selectedTripVehicle" class="mt-2 text-[11px] font-semibold text-slate-500">
                    @if ($firstTrip?->vehicle)
                        {{ $firstTrip->vehicle->name }} &middot; {{ $firstTrip->vehicle->seats }} kursi &middot; {{ $firstTrip->vehicle->transmission ?: 'Transmisi fleksibel' }}
                    @else
                        Tipe armada diinformasikan admin saat jadwal tersedia.
                    @endif
                </p>

                {{-- BADGE STATUS SISA KUOTA DINAMIS --}}
                <div
                    id="quotaStatusBadge"
                    class="mt-2.5 flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs font-semibold text-slate-800"
                >
                    <div class="flex items-center gap-2">
                        <span id="quotaBatchDot" class="inline-flex h-2 w-2 rounded-full bg-teal-700"></span>
                        <span id="quotaBatchText">Batch {{ $firstTrip->batch_name ?? 'B1' }}</span>
                    </div>

                    <div class="flex items-center gap-1 font-bold">
                        <span>Sisa Kuota:</span>
                        <span id="quotaSeatsText" class="text-teal-700 font-extrabold text-sm">
                            {{ $firstTripQuota }} Kursi
                        </span>
                    </div>
                </div>

                @if ($availableTrips->isEmpty())
                    <p class="mt-2 text-xs text-amber-700 font-medium">
                        Belum ada jadwal Sharing Trip yang tersedia. Pilih opsi <strong>Private Trip</strong> di atas untuk menentukan tanggal sendiri, atau hubungi admin.
                    </p>
                @endif
            </div>

            {{-- JADWAL BEBAS (PRIVATE TRIP: PILIH TANGGAL SENDIRI + SKEMA HARGA TIER) --}}
            <div id="privateScheduleSection" class="hidden space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="private_departure_date" class="mb-1.5 block text-xs font-semibold text-slate-800">
                            Tanggal Keberangkatan <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="private_departure_date"
                            name="private_departure_date"
                            type="date"
                            min="{{ date('Y-m-d') }}"
                            value="{{ date('Y-m-d', strtotime('+1 day')) }}"
                            class="w-full rounded-xl border-0 bg-blue-50 px-3 py-2.5 text-xs sm:text-sm font-medium text-slate-800 outline-none ring-1 ring-blue-100 focus:ring-2 focus:ring-teal-600"
                        >
                    </div>

                    <div>
                        <label for="private_return_date" class="mb-1.5 block text-xs font-semibold text-slate-800">
                            Tanggal Kepulangan <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="private_return_date"
                            name="private_return_date"
                            type="date"
                            min="{{ date('Y-m-d') }}"
                            value="{{ date('Y-m-d', strtotime('+' . max(1, $durationDays) . ' days')) }}"
                            class="w-full rounded-xl border-0 bg-blue-50 px-3 py-2.5 text-xs sm:text-sm font-medium text-slate-800 outline-none ring-1 ring-blue-100 focus:ring-2 focus:ring-teal-600"
                        >
                    </div>
                </div>

                <p class="text-[11px] text-slate-500 leading-relaxed">
                    Durasi referensi paket: <strong>{{ $package->duration }}</strong>. Anda bebas menentukan tanggal berangkat &amp; kepulangan untuk rombongan Private Trip.
                </p>

                {{-- DAFTAR SKEMA HARGA BERJENJANG PRIVATE TRIP --}}
                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 space-y-2">
                    <div class="flex items-center justify-between text-[11px] font-extrabold uppercase tracking-wider text-slate-600">
                        <span>Tarif Private / Orang</span>
                        <span class="text-teal-700">Makin banyak makin hemat</span>
                    </div>
                    <div id="privateTierPreviewList" class="grid grid-cols-2 gap-1.5">
                        @foreach ($privateTiers as $tier)
                            <div
                                class="private-tier-chip rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] transition"
                                data-min-pax="{{ $tier['min_pax'] }}"
                                data-max-pax="{{ $tier['max_pax'] ?? '' }}"
                            >
                                <span class="block font-semibold text-slate-500">{{ $tier['label'] }}</span>
                                <span class="font-extrabold text-slate-900">Rp {{ number_format($tier['price'], 0, ',', '.') }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- JUMLAH PESERTA --}}
            <div>
                <div class="mb-2 flex items-center justify-between">
                    <label for="inputPax" class="block text-sm font-semibold text-slate-800">
                        Jumlah Peserta (Pax)
                    </label>

                    <span
                        id="maxPaxBadge"
                        class="rounded-full bg-teal-50 px-2.5 py-0.5 text-xs font-bold text-teal-800 border border-teal-200"
                    >
                        Maks: <span id="maxPaxText">{{ $firstTripQuota }}</span> Pax
                    </span>
                </div>

                <div class="flex items-center justify-between rounded-xl bg-blue-50 p-2">
                    <button
                        type="button"
                        id="decreasePax"
                        aria-label="Kurangi peserta"
                        class="flex h-9 w-9 items-center justify-center rounded-lg bg-white text-xl font-bold text-slate-700 ring-1 ring-slate-200 hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40"
                    >
                        &minus;
                    </button>

                    <input
                        id="inputPax"
                        name="pax"
                        type="number"
                        min="1"
                        max="{{ max(1, $firstTripQuota) }}"
                        value="{{ $initialPax }}"
                        required
                        class="w-24 border-0 bg-transparent text-center text-base font-bold text-slate-800 outline-none focus:ring-0"
                    >

                    <button
                        type="button"
                        id="increasePax"
                        aria-label="Tambah peserta"
                        class="flex h-9 w-9 items-center justify-center rounded-lg bg-white text-xl font-bold text-slate-700 ring-1 ring-slate-200 hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40"
                    >
                        +
                    </button>
                </div>

                <p class="mt-1.5 flex items-center justify-between text-xs text-slate-500">
                    <span>Minimal 1 peserta.</span>
                    <span id="paxHintNote" class="text-slate-400">Disesuaikan sisa kuota trip admin.</span>
                </p>

                {{-- NOTIFIKASI BATAS KUOTA PESERTA --}}
                <div
                    id="paxLimitAlert"
                    class="hidden mt-2 rounded-xl border border-rose-200 bg-rose-50 p-2.5 text-xs text-rose-800 flex items-start gap-2"
                >
                    <svg class="h-4 w-4 shrink-0 text-rose-600 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <span id="paxLimitMessage" class="leading-relaxed"></span>
                </div>
            </div>

            {{-- OPSI ADD-ON TOUR GUIDE & INFO DRIVER (KHUSUS PRIVATE TRIP) --}}
            <div id="privateTourGuideSection" class="hidden space-y-2.5">
                <div class="flex items-center gap-2 rounded-xl bg-emerald-50 border border-emerald-200 px-3.5 py-2.5 text-xs font-semibold text-emerald-900">
                    <span class="text-emerald-600 font-bold" aria-hidden="true">&check;</span>
                    <span>Biaya <strong>Driver sudah termasuk (Include)</strong> di dalam paket.</span>
                </div>

                <label
                    for="include_tour_guide"
                    class="flex items-start gap-3 rounded-xl border border-slate-200 bg-blue-50/70 p-3.5 cursor-pointer transition hover:border-teal-500"
                >
                    <input
                        id="include_tour_guide"
                        name="include_tour_guide"
                        type="checkbox"
                        value="1"
                        class="mt-0.5 h-4 w-4 rounded text-teal-700 focus:ring-teal-600"
                    >
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center justify-between gap-1.5">
                            <span class="text-xs sm:text-sm font-bold text-slate-900">
                                Tambah Tour Guide (Opsional)
                            </span>
                            <span class="rounded-full bg-teal-100 px-2 py-0.5 text-[11px] font-extrabold text-teal-800">
                                + Rp {{ number_format($tourGuideFee, 0, ',', '.') }}
                            </span>
                        </div>
                        <p class="mt-1 text-[11px] leading-relaxed text-slate-600">
                            Biaya Tour Guide dipisahkan sebagai add-on. Centang jika ingin didampingi pemandu wisata selama perjalanan.
                        </p>
                    </div>
                </label>
            </div>

            {{-- RINGKASAN PEMBAYARAN --}}
            <div class="rounded-xl border border-slate-100 p-4 space-y-2.5">
                <div class="flex items-center justify-between gap-3 text-sm">
                    <span class="text-slate-600">
                        Total Paket (<span id="summaryPax">{{ $initialPax }}</span> Pax)
                    </span>

                    <strong id="displayPackageSubtotal" class="text-slate-900">
                        Rp {{ number_format($initialTotal, 0, ',', '.') }}
                    </strong>
                </div>

                <div id="summaryTourGuideRow" class="hidden flex items-center justify-between gap-3 text-sm">
                    <span class="text-slate-600">
                        Add-on Tour Guide
                    </span>

                    <strong id="displayTourGuideFee" class="text-teal-800">
                        + Rp {{ number_format($tourGuideFee, 0, ',', '.') }}
                    </strong>
                </div>

                <div id="summaryGrandTotalRow" class="hidden flex items-center justify-between gap-3 border-t border-slate-100 pt-2 text-sm">
                    <span class="font-bold text-slate-800">
                        Total Pembayaran
                    </span>

                    <strong id="displayTotal" class="text-slate-900">
                        Rp {{ number_format($initialTotal, 0, ',', '.') }}
                    </strong>
                </div>

                <div class="flex items-center justify-between gap-3 text-sm pt-0.5">
                    <span class="font-semibold text-teal-700">
                        DP ({{ $downPaymentRate }}%)
                    </span>

                    <strong id="displayDP" class="text-teal-700">
                        Rp {{ number_format($initialDownPayment, 0, ',', '.') }}
                    </strong>
                </div>

                <div class="flex items-center justify-between gap-3 text-sm">
                    <span class="text-slate-500">Sisa Pelunasan</span>

                    <span id="displayRemaining" class="font-medium text-slate-500">
                        Rp {{ number_format($initialRemaining, 0, ',', '.') }}
                    </span>
                </div>
            </div>

            {{-- TOMBOL LANJUT KE FORMULIR BOOKING --}}
            <a
                id="continueToBookingForm"
                href="{{ route('booking.form', ['slug' => $package->slug, 'trip_id' => $firstTrip?->id, 'pax' => $initialPax]) }}"
                class="flex w-full items-center justify-center gap-2 rounded-xl bg-teal-800 px-5 py-4 text-base font-bold text-white shadow-sm transition hover:bg-teal-900 focus:outline-none focus:ring-2 focus:ring-teal-700 focus:ring-offset-2"
            >
                <span id="continueBookingBtnText">Lanjut ke Formulir Booking</span>
            </a>

            {{-- WHATSAPP --}}
            <a
                href="https://wa.me/{{ preg_replace('/\D/', '', config('services.whatsapp.number', '')) }}"
                target="_blank"
                rel="noopener noreferrer"
                class="flex w-full items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm font-semibold text-slate-800 transition hover:bg-slate-50"
            >
                Tanya Jadwal via WhatsApp CS
            </a>

            <div class="flex items-start justify-center gap-2 pt-1 text-center text-xs leading-relaxed text-slate-500">
                <span class="text-teal-700" aria-hidden="true">♙</span>
                <p>
                    Garansi Reschedule H-3 • Konfirmasi Instan • *Biaya layanan &amp; opsional dihitung saat checkout
                </p>
            </div>

        </form>
    </section>

    {{-- KARTU BANTUAN --}}
    <x-ui.card padding="md" class="min-w-0 border border-slate-200 bg-white">
        <p class="text-sm font-extrabold text-slate-900">Butuh Kustomisasi Rute?</p>
        <p class="mt-1 text-xs leading-relaxed text-slate-700">
            Kami melayani penyesuaian hotel, durasi, atau penjemputan.
        </p>

        <x-ui.button
            href="https://wa.me/{{ preg_replace('/\D/', '', config('services.whatsapp.number', '')) }}"
            variant="outline"
            size="sm"
            class="mt-3 w-full border-slate-300 bg-white text-slate-900 hover:bg-slate-100"
            target="_blank"
            rel="noopener noreferrer"
        >
            Hubungi Tim Kami
        </x-ui.button>
    </x-ui.card>

</aside>
