{{-- resources/views/pages/dashboard/paket_wisata/formulir/index.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Reservation &amp; Down Payment Form - D'Java Tour &amp; Travel</title>
    <meta name="description" content="D'Java Tour & Travel tour package reservation form.">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body {
            font-family: 'DM Sans', Arial, sans-serif;
        }
    </style>
</head>

<body class="min-h-screen bg-indigo-50/50 text-slate-800 antialiased">
    @include('components.navbar.navbar')

    @php
        $tripType = ($tripType ?? old('trip_type', 'sharing')) === 'private' ? 'private' : 'sharing';
        $isPrivateTrip = $tripType === 'private';
        $includeTourGuide = (bool) ($includeTourGuide ?? old('include_tour_guide', false));

        $downPaymentRate = 30;
        $pax = max(1, (int) old('pax', $selectedPax));
        $pricingData = $pricing ?? $package->calculateBookingPricing($tripType, $pax, $includeTourGuide);

        $unitPrice = (float) $pricingData['unit_price'];
        $packageSubtotal = (int) $pricingData['package_subtotal'];
        $tourGuideFee = (int) $pricingData['tour_guide_fee'];
        $totalPrice = (int) $pricingData['total_price'];
        $downPayment = (int) $pricingData['down_payment'];
        $remainingPayment = (int) $pricingData['remaining_payment'];

        $formatRupiah = static fn ($amount) => 'Rp ' . number_format((float) $amount, 0, '.', ',');

        if ($isPrivateTrip) {
            $depRaw = old('private_departure_date', $privateDepartureDate);
            $retRaw = old('private_return_date', $privateReturnDate);
            $departureDate = \Illuminate\Support\Carbon::parse($depRaw)->translatedFormat('d F Y');
            $returnDate = \Illuminate\Support\Carbon::parse($retRaw)->translatedFormat('d F Y');
            $durationText = max(1, (int) \Illuminate\Support\Carbon::parse($depRaw)->diffInDays(\Illuminate\Support\Carbon::parse($retRaw)) + 1) . ' Days';
            $vehicleName = old('selected_armada', 'Private Vehicle by Capacity (Driver Included)');
        } else {
            $depRaw = null;
            $retRaw = null;
            $departureDate = \Illuminate\Support\Carbon::parse($selectedTrip->departure_date)->translatedFormat('d F Y');
            $returnDate = $selectedTrip->return_date
                ? \Illuminate\Support\Carbon::parse($selectedTrip->return_date)->translatedFormat('d F Y')
                : null;
            $durationText = $package->duration;
            $vehicleName = old('selected_armada', $selectedArmada);
        }
    @endphp

    <main class="mx-auto w-full max-w-screen-2xl px-4 py-7 sm:px-6 lg:px-8 xl:py-8">
        <header class="mb-8">
            <a href="{{ localized_route('packages.show', $package->slug) }}" class="mb-3 inline-flex items-center gap-2 text-sm font-semibold text-teal-700 transition hover:text-teal-900">
                <span aria-hidden="true">&larr;</span>
                Back
            </a>

            <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-end">
                <div>
                    <h1 class="text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                        Reservation &amp; Down Payment Form
                    </h1>

                    <p class="mt-2 max-w-4xl text-base leading-7 text-slate-600 sm:text-lg">
                        Complete your travel details. The operations team will process your booking confirmation.
                    </p>
                </div>

                <div class="inline-flex w-fit items-center gap-2 rounded-full bg-blue-100 px-4 py-3 text-sm font-bold text-slate-700">
                    <svg class="h-4 w-4 shrink-0 text-teal-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/>
                        <path d="m9 12 2 2 4-4"/>
                    </svg>
                    Encrypted &amp; Secure Data
                </div>
            </div>
        </header>

        @if (session('error'))
            <div role="alert" class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-700">
                {{ session('error') }}
            </div>
        @endif

        @if (session('success'))
            <div role="status" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-700">
                <p class="mb-2 font-bold">
                    Please check the data you entered.
                </p>

                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form id="reservationForm" action="{{ localized_route('booking.store') }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12 lg:gap-8">
            @csrf

            <input type="hidden" name="package_id" value="{{ $package->id }}">
            <input type="hidden" name="trip_type" value="{{ $tripType }}">
            @if ($isPrivateTrip)
                <input type="hidden" name="private_departure_date" value="{{ $depRaw }}">
                <input type="hidden" name="private_return_date" value="{{ $retRaw }}">
                <input type="hidden" name="include_tour_guide" value="{{ $includeTourGuide ? 1 : 0 }}">
            @else
                <input type="hidden" name="trip_id" value="{{ $selectedTrip->id }}">
            @endif
            <input type="hidden" name="pax" value="{{ $pax }}">
            @if(!empty($vehicleName) && !$isPrivateTrip)
                <input type="hidden" name="selected_armada" value="{{ $vehicleName }}">
            @endif

            <div class="space-y-6 lg:col-span-7">
                <section class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm sm:p-7 lg:p-8">
                    <h2 class="mb-6 flex items-center gap-3 text-xl font-bold text-slate-900 sm:text-2xl">
                        <svg class="h-5 w-5 shrink-0 text-teal-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="5" width="18" height="16" rx="2"/>
                            <path d="M16 3v4M8 3v4M3 11h18"/>
                        </svg>
                        Schedule &amp; Pickup Location
                    </h2>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <label class="mb-2 block text-sm font-semibold text-slate-700">
                                Departure Date
                            </label>

                            <div class="flex min-h-12 items-center rounded-xl bg-blue-50 px-4 py-3 text-base text-slate-800">
                                {{ $departureDate }}@if($isPrivateTrip && $returnDate) &ndash; {{ $returnDate }}@endif

                                <svg class="ml-2 h-4 w-4 text-teal-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="m5 12 4 4L19 6"/>
                                </svg>
                            </div>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-semibold text-slate-700">
                                Participants (Pax) &amp; Trip Type
                            </label>

                            <div class="flex min-h-12 items-center justify-between gap-2 rounded-xl bg-blue-50 px-4 py-3 text-base text-slate-800">
                                <span>{{ $pax }} people</span>
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-extrabold {{ $isPrivateTrip ? 'bg-teal-700 text-white' : 'bg-teal-100 text-teal-800' }}">
                                    {{ $isPrivateTrip ? 'Private Trip' : 'Sharing Trip' }}
                                </span>
                            </div>
                        </div>

                        @if ($isPrivateTrip)
                            <div class="sm:col-span-2">
                                <label for="pickup_location" class="mb-2 block text-sm font-semibold text-slate-700 flex items-center justify-between">
                                    <span>Pickup Location (Private Trip) <span class="text-rose-500">*</span></span>
                                    <span class="text-xs font-semibold text-teal-700 bg-teal-50 px-2.5 py-0.5 rounded-full border border-teal-200">
                                        Flexible
                                    </span>
                                </label>

                                <input
                                    id="pickup_location"
                                    name="pickup_location"
                                    type="text"
                                    list="privatePickupSuggestions"
                                    value="{{ old('pickup_location') }}"
                                    required
                                    maxlength="200"
                                    placeholder="Example: Malang Station / Juanda Airport / Hotel Address"
                                    class="w-full rounded-xl border border-slate-200 bg-blue-50 px-4 py-3 text-base font-medium outline-none transition text-slate-800 placeholder:text-slate-400 focus:border-teal-600 focus:bg-white focus:ring-2 focus:ring-teal-100"
                                >
                                @if (!empty($pickupOptions))
                                    <datalist id="privatePickupSuggestions">
                                        @foreach ($pickupOptions as $point)
                                            <option value="{{ $point }}"></option>
                                        @endforeach
                                    </datalist>
                                @endif
                                <p class="mt-1.5 text-xs text-slate-500">
                                    Specify your custom pickup point for this Private Trip group.
                                </p>
                            </div>
                        @else
                            <div class="sm:col-span-2">
                                <label for="pickup_location" class="mb-2 block text-sm font-semibold text-slate-700 flex items-center justify-between">
                                    <span>Pickup Starting Point (Meeting Point)</span>
                                    <span class="text-xs font-semibold text-teal-700 bg-teal-50 px-2.5 py-0.5 rounded-full border border-teal-200">
                                        Official Admin Choice
                                    </span>
                                </label>

                                <select id="pickup_location" name="pickup_location" required class="w-full rounded-xl border border-slate-200 bg-blue-50 px-4 py-3 text-base font-medium outline-none transition text-slate-800 focus:border-teal-600 focus:bg-white focus:ring-2 focus:ring-teal-100 cursor-pointer">
                                    @if (count($pickupOptions) > 1)
                                        <option value="" disabled {{ !old('pickup_location') && empty($selectedTrip->meeting_point) ? 'selected' : '' }}>
                                            -- Select Pickup Meeting Point --
                                        </option>
                                    @endif
                                    @foreach ($pickupOptions as $point)
                                        <option value="{{ $point }}" {{ old('pickup_location', $selectedTrip->meeting_point) === $point ? 'selected' : '' }}>
                                            {{ $point }}
                                        </option>
                                    @endforeach
                                </select>
                                <p class="mt-1.5 text-xs text-slate-500">
                                    Official pickup location specified by the tour operator for this departure schedule.
                                </p>
                            </div>
                        @endif

                        <div class="sm:col-span-2">
                            <label for="pickup_details" class="mb-2 block text-sm font-semibold text-slate-700">
                                Time &amp; Specific Address Details (Optional)
                            </label>

                            <textarea id="pickup_details" name="pickup_details" rows="2" maxlength="500" placeholder="Example: Flight GA-312 arrives at 08:30 WIB or the main hotel lobby" class="w-full rounded-xl border border-slate-200 bg-blue-50 px-4 py-3 text-base outline-none transition placeholder:text-slate-400 focus:border-teal-600 focus:bg-white focus:ring-2 focus:ring-teal-100">{{ old('pickup_details') }}</textarea>
                        </div>
                    </div>
                </section>

                {{-- LEAD BOOKER DETAILS (PARTICIPANT 1) --}}
                <section class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm sm:p-7 lg:p-8">
                    <div class="mb-6 flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                        <div class="flex items-center gap-2.5">
                            <span class="grid h-8 w-8 place-items-center rounded-full bg-teal-700 text-xs font-bold text-white">
                                1
                            </span>
                            <div>
                                <h2 class="text-xl font-bold text-slate-900">
                                    Official Booker Details (Participant 1 - Group Leader)
                                </h2>
                                <p class="text-xs text-slate-500">The person in charge of this group booking.</p>
                            </div>
                        </div>
                        <span class="rounded-full bg-teal-50 px-3 py-1 text-xs font-bold text-teal-800 border border-teal-200">
                            Group Representative (ID Required)
                        </span>
                    </div>

                    <div class="space-y-5">
                        <div>
                            <label for="customer_name" class="mb-2 block text-sm font-semibold text-slate-700">
                                Full Name (As on ID / Passport) <span class="text-rose-500">*</span>
                            </label>

                            <input id="customer_name" name="customer_name" type="text" value="{{ old('customer_name', auth()->user()->name ?? '') }}" maxlength="150" autocomplete="name" required placeholder="Enter the group leader's name" class="w-full rounded-xl border border-slate-200 bg-blue-50 px-4 py-3 text-base outline-none transition placeholder:text-slate-400 focus:border-teal-600 focus:bg-white focus:ring-2 focus:ring-teal-100">
                        </div>

                        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                            <div>
                                <label for="customer_phone" class="mb-2 block text-sm font-semibold text-slate-700">
                                    Active WhatsApp Number <span class="text-rose-500">*</span>
                                </label>

                                <input id="customer_phone" name="customer_phone" type="tel" value="{{ old('customer_phone', auth()->user()->whatsapp ?? '') }}" maxlength="50" autocomplete="tel" inputmode="tel" required placeholder="+62 812-XXXX-XXXX" class="w-full rounded-xl border border-slate-200 bg-blue-50 px-4 py-3 text-base outline-none transition placeholder:text-slate-400 focus:border-teal-600 focus:bg-white focus:ring-2 focus:ring-teal-100">
                            </div>

                            <div>
                                <label for="customer_email" class="mb-2 block text-sm font-semibold text-slate-700">
                                    Email Address (E-Ticket &amp; Invoice) <span class="text-rose-500">*</span>
                                </label>

                                <input id="customer_email" name="customer_email" type="email" value="{{ old('customer_email', auth()->user()->email ?? '') }}" maxlength="150" autocomplete="email" required placeholder="name@domain.com" class="w-full rounded-xl border border-slate-200 bg-blue-50 px-4 py-3 text-base outline-none transition placeholder:text-slate-400 focus:border-teal-600 focus:bg-white focus:ring-2 focus:ring-teal-100">
                            </div>
                        </div>

                        <div>
                            <div class="mb-2 flex items-center justify-between">
                                <label for="identity_file" class="block text-sm font-semibold text-slate-700">
                                    Upload ID of the Group Leader (ID / Passport) <span class="text-rose-500">*</span>
                                </label>
                                <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-bold text-amber-700 border border-amber-200">
                                    Required for Group Leader
                                </span>
                            </div>

                            <div class="rounded-xl border border-dashed border-teal-300 bg-teal-50/40 p-6 text-center sm:p-8">
                                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-white text-teal-700 shadow-xs">
                                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M12 16V8"/>
                                        <path d="m8 12 4-4 4 4"/>
                                        <path d="M20 16.5a4.5 4.5 0 0 0-1.8-8.6A6.5 6.5 0 0 0 5.5 9.5 3.5 3.5 0 0 0 6 16.5h2"/>
                                    </svg>
                                </span>

                                <label for="identity_file" class="mt-3 block cursor-pointer font-bold text-slate-900">
                                    Click or Drag an ID / Passport Photo
                                </label>

                                <div class="mt-4 flex justify-center">
                                    <input id="identity_file" name="identity_file" type="file" accept="image/jpeg,image/png,application/pdf" required class="block w-fit max-w-full cursor-pointer text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-teal-700 file:px-4 file:py-2 file:font-semibold file:text-white hover:file:bg-teal-800">
                                </div>

                                <p class="mt-3 text-xs leading-5 text-slate-600">
                                    JPG, PNG, or PDF, maximum 2 MB. Required only for the group leader (at least 1 person).
                                </p>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- ADDITIONAL GROUP MEMBERS (PARTICIPANTS 2 TO X) --}}
                <div id="additionalParticipantsContainer" class="space-y-6">
                    @for ($i = 2; $i <= $pax; $i++)
                        <section class="participant-card rounded-2xl border border-slate-100 bg-white p-5 shadow-sm sm:p-7 lg:p-8" data-participant-index="{{ $i }}">
                            <div class="mb-5 flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                                <div class="flex items-center gap-2.5">
                                    <span class="grid h-8 w-8 place-items-center rounded-full bg-teal-100 text-xs font-bold text-teal-800">
                                        {{ $i }}
                                    </span>
                                    <div>
                                        <h3 class="text-base font-bold text-slate-900">
                                            Participant {{ $i }} Details
                                        </h3>
                                        <p class="text-xs text-slate-500">Group tour member</p>
                                    </div>
                                </div>
                                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                                    Personal Data Only (No File Required)
                                </span>
                            </div>

                            <div class="space-y-4">
                                <div>
                                    <label class="mb-1.5 block text-sm font-semibold text-slate-700">
                                        Full Name Participant {{ $i }} (As on ID / Passport) <span class="text-rose-500">*</span>
                                    </label>
                                    <input 
                                        type="text" 
                                        name="participants[{{ $i }}][name]" 
                                        value="{{ old("participants.{$i}.name") }}" 
                                        required 
                                        maxlength="150" 
                                        placeholder="Enter participant {{ $i }} full name" 
                                        class="w-full rounded-xl border border-slate-200 bg-blue-50 px-4 py-3 text-base outline-none transition placeholder:text-slate-400 focus:border-teal-600 focus:bg-white focus:ring-2 focus:ring-teal-100"
                                    >
                                </div>

                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1.5 block text-sm font-semibold text-slate-700">
                                            WhatsApp / Phone Number (Optional)
                                        </label>
                                        <input 
                                            type="tel" 
                                            name="participants[{{ $i }}][phone]" 
                                            value="{{ old("participants.{$i}.phone") }}" 
                                            maxlength="50" 
                                            placeholder="+62 812-XXXX-XXXX" 
                                            class="w-full rounded-xl border border-slate-200 bg-blue-50 px-4 py-3 text-base outline-none transition placeholder:text-slate-400 focus:border-teal-600 focus:bg-white focus:ring-2 focus:ring-teal-100"
                                        >
                                    </div>

                                    <div>
                                        <label class="mb-1.5 block text-sm font-semibold text-slate-700">
                                            Special Notes / Dietary (Optional)
                                        </label>
                                        <input 
                                            type="text" 
                                            name="participants[{{ $i }}][email]" 
                                            value="{{ old("participants.{$i}.email") }}" 
                                            maxlength="150" 
                                            placeholder="E.g.: Vegetarian / wheelchair" 
                                            class="w-full rounded-xl border border-slate-200 bg-blue-50 px-4 py-3 text-base outline-none transition placeholder:text-slate-400 focus:border-teal-600 focus:bg-white focus:ring-2 focus:ring-teal-100"
                                        >
                                    </div>
                                </div>

                                <div class="rounded-lg bg-slate-50 p-3 text-xs text-slate-500 flex items-center gap-2">
                                    <svg class="h-4 w-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                    </svg>
                                    <span>Personal details only. Group members are not required to upload identification files.</span>
                                </div>
                            </div>
                        </section>
                    @endfor
                </div>

                {{-- SPECIAL NOTES --}}
                <section class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm sm:p-7 lg:p-8">
                    <div>
                        <label for="notes" class="mb-2 block text-sm font-semibold text-slate-700">
                            Special Notes / Additional Requests (Optional)
                        </label>

                        <textarea id="notes" name="notes" rows="3" maxlength="500" placeholder="Example: Bring a baby seat, prefer an English-speaking driver, or add a Malang Batu route." class="w-full rounded-xl border border-slate-200 bg-blue-50 px-4 py-3 text-base outline-none transition placeholder:text-slate-400 focus:border-teal-600 focus:bg-white focus:ring-2 focus:ring-teal-100">{{ old('notes') }}</textarea>
                    </div>
                </section>
            </div>

            <aside class="lg:col-span-5">
                <section class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm sm:p-7 lg:sticky lg:top-6 lg:p-8">
                    <div class="mb-5 flex items-start justify-between gap-4">
                        <div>
                            <p class="text-xs font-extrabold uppercase tracking-wider text-teal-700">
                                Cost Summary
                            </p>

                            <h2 class="mt-1 text-xl font-bold text-slate-900 sm:text-2xl">
                                Your Booking Details
                            </h2>
                        </div>

                        <span class="shrink-0 rounded-full bg-blue-50 px-3 py-2 text-xs font-bold text-teal-800">
                            {{ $durationText }}
                        </span>
                    </div>

                    <div class="rounded-2xl bg-blue-50 p-4 sm:p-5">
                        <div class="mb-4 flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="mb-1 flex items-center gap-2">
                                    <span class="rounded-full px-2 py-0.5 text-[11px] font-extrabold {{ $isPrivateTrip ? 'bg-teal-700 text-white' : 'bg-white text-teal-800 border border-teal-200' }}">
                                        {{ $isPrivateTrip ? 'Private Trip' : 'Sharing Trip' }}
                                    </span>
                                </div>
                                <p class="font-bold text-slate-900">
                                    {{ $package->name }}
                                </p>

                                <p class="mt-1 text-sm text-slate-600">
                                    {{ $pax }} participants · {{ $departureDate }}@if($isPrivateTrip && $returnDate) – {{ $returnDate }}@endif
                                </p>

                                <p class="mt-1 text-sm text-slate-600">
                                    Vehicle: {{ $vehicleName }}
                                </p>

                                @if ($isPrivateTrip)
                                    <p class="mt-1 text-xs font-semibold text-teal-800">
                                        Driver: Included · Tour Guide: {{ $includeTourGuide ? 'Added (+ ' . $formatRupiah($tourGuideFee) . ')' : 'Not added' }}
                                    </p>
                                @endif
                            </div>

                            <div class="text-right shrink-0">
                                <p class="text-xs font-semibold text-slate-500">
                                    Total Package
                                </p>

                                <p class="text-lg font-extrabold text-slate-900 sm:text-2xl">
                                    {{ $formatRupiah($totalPrice) }}
                                </p>

                                @if ($isPrivateTrip && $includeTourGuide)
                                    <p class="mt-0.5 text-[11px] text-slate-500">
                                        Package {{ $formatRupiah($packageSubtotal) }} + Guide {{ $formatRupiah($tourGuideFee) }}
                                    </p>
                                @endif
                            </div>
                        </div>

                        <div class="space-y-3 rounded-xl border border-slate-200 bg-white p-4">
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <p class="text-sm font-bold text-teal-700">
                                        Down Payment (DP 30%)
                                    </p>

                                    <p class="mt-1 text-xs text-slate-500">
                                        Paid according to payment instructions
                                    </p>
                                </div>

                                <p class="text-base font-extrabold text-teal-700 sm:text-xl">
                                    {{ $formatRupiah($downPayment) }}
                                </p>
                            </div>

                            <div class="border-t border-slate-100"></div>

                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <p class="text-sm font-bold text-slate-700">
                                        Remaining Balance (70%)
                                    </p>

                                    <p class="mt-1 text-xs text-slate-500">
                                        Paid according to package terms
                                    </p>
                                </div>

                                <p class="text-base font-extrabold text-slate-900 sm:text-xl">
                                    {{ $formatRupiah($remainingPayment) }}
                                </p>
                            </div>
                        </div>

                        <x-promo.hidden-cost-breakdown
                            :total-price="$totalPrice"
                            :tour-guide-fee="$tourGuideFee"
                            :is-private-trip="$isPrivateTrip"
                            :include-tour-guide="$includeTourGuide"
                            :package-subtotal="$packageSubtotal"
                        />
                    </div>

                    {{-- Komponen Metode Pembayaran dihilangkan sesuai permintaan. --}}

                    <p class="mt-4 rounded-lg bg-slate-50 p-3 text-xs leading-5 text-slate-600">
                        A booking is not considered paid until the down payment is verified. Do not send payment to an account that has not been verified by D'Java Tour &amp; Travel.
                    </p>

                    <button type="submit" class="mt-5 flex w-full items-center justify-center gap-2 rounded-xl bg-green-500 px-5 py-4 text-base font-bold text-white shadow-sm transition hover:bg-green-600 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2">
                        Book Now
                    </button>

                    <div class="mt-5 grid grid-cols-3 gap-3 text-center text-xs font-semibold text-slate-600">
                        <div>
                            <span class="mb-2 flex justify-center text-teal-700" aria-hidden="true">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="4" width="18" height="17" rx="2"/>
                                    <path d="M16 2v4M8 2v4M3 10h18"/>
                                    <path d="m9 15 2 2 4-4"/>
                                </svg>
                            </span>
                            Reschedule H-3
                        </div>

                        <div>
                            <span class="mb-2 flex justify-center text-teal-700" aria-hidden="true">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="m13 2-3 8h7l-6 12 2-9H6l7-11Z"/>
                                </svg>
                            </span>
                            Fast Confirmation
                        </div>

                        <div>
                            <span class="mb-2 flex justify-center text-teal-700" aria-hidden="true">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 3 14.5 5l3.2-.1.8 3.1 2.5 2-1.2 3 1.2 3-2.5 2-.8 3.1-3.2-.1L12 23l-2.5-2-3.2.1-.8-3.1-2.5-2 1.2-3-1.2-3 2.5-2 .8-3.1 3.2.1L12 3Z"/>
                                    <path d="m8.5 12 2.2 2.2 4.8-4.8"/>
                                </svg>
                            </span>
                            Verified Vehicles
                        </div>
                    </div>
                </section>
            </div>
        </form>
    </main>

    @includeIf('components.footer.footer')
</body>
</html>
