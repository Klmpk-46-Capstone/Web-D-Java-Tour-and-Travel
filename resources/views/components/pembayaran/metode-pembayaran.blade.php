
<!DOCTYPE html>
<html lang="{{ app()->getLocale() === 'en' ? 'en' : 'id' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ app()->getLocale() === 'en' ? 'Payment Method' : 'Metode Pembayaran' }} - D'Java Tour &amp; Travel</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-slate-50 text-slate-800 antialiased">
    @include('components.navbar.navbar')

    @php
        $isEnglish = app()->getLocale() === 'en';
        $paymentGroups = config('payment_methods.groups', []);

        $paymentGroupLogos = [
            'bank' => [
                'BCA' => 'BCA',
                'BNI' => 'BNI',
                'BRI' => 'BRI',
                'MANDIRI' => 'mandiri',
                'PERMATA' => 'PERMATA',
                'BSI' => 'BSI',
                'CIMB' => 'CIMB',
                'SAHABAT_SAMPOERNA' => 'Sampoerna',
                'BNC' => 'BNC',
                'OTHER' => $isEnglish ? 'Others' : 'Lainnya',
            ],
            'qr' => [
                'QRIS' => 'QRIS',
            ],
            'wallet' => [
                'DANA' => 'DANA',
                'OVO' => 'OVO',
                'SHOPEEPAY' => 'ShopeePay',
                'LINKAJA' => 'LinkAja',
                'GOPAY' => 'GoPay',
                'ASTRAPAY' => 'AstraPay',
            ],
            'card' => [
                'CARDS' => $isEnglish ? 'Card' : 'Kartu',
            ],
            'retail' => [
                'ALFAMART' => 'Alfamart',
                'INDOMARET' => 'Indomaret',
            ],
        ];
    @endphp

    <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:py-12">

        {{-- BREADCRUMB --}}
        <nav aria-label="Breadcrumb" class="mb-6 flex flex-wrap items-center gap-2 text-xs font-medium text-slate-500">
            <a href="{{ localized_route('home') }}" class="hover:text-teal-700 no-underline transition">
                {{ $isEnglish ? 'Home' : 'Beranda' }}
            </a>
            <span aria-hidden="true">/</span>
            <a href="{{ localized_route('customer.bookings.index') }}" class="hover:text-teal-700 no-underline transition">
                {{ $isEnglish ? 'Transaction History' : 'Riwayat Transaksi' }}
            </a>
            <span aria-hidden="true">/</span>
            <span class="font-bold text-slate-900">
                {{ $isEnglish ? 'Payment Method' : 'Metode Pembayaran' }}
            </span>
        </nav>

        {{-- NOTIFIKASI --}}
        @if (session('success'))
            <div role="status" class="mb-6 rounded-xl border border-emerald-200 bg-white p-4 text-sm font-semibold text-emerald-800 shadow-xs">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div role="alert" class="mb-6 rounded-xl border border-rose-200 bg-white p-4 text-sm font-semibold text-rose-800 shadow-xs">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="mb-6 rounded-xl border border-rose-200 bg-white p-4 text-sm text-rose-800 shadow-xs">
                <p class="font-bold">{{ $isEnglish ? 'Please check the payment details:' : 'Periksa kembali data pembayaran:' }}</p>
                <ul class="mt-2 list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- HEADER HALAMAN --}}
        <header class="mb-6 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 border-b border-slate-200 pb-6">
            <div>
                <div class="flex flex-wrap items-center gap-2.5 mb-2">
                    <span class="inline-flex items-center rounded-md px-2.5 py-1 text-xs font-bold uppercase tracking-wider text-white bg-teal-700">
                        {{ $stage === 'dp' ? ($isEnglish ? '30% Down Payment' : 'DP 30%') : ($isEnglish ? '70% Final Balance' : 'Pelunasan 70%') }}
                    </span>
                    <span class="rounded-md border border-slate-300 bg-white px-2.5 py-1 font-mono text-xs font-bold text-slate-800">
                        {{ $booking->booking_code }}
                    </span>
                </div>
                <h1 class="m-0 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">
                    {{ $isEnglish ? 'Continue Payment' : 'Lanjutkan Pembayaran' }}
                </h1>
            </div>

            <a href="{{ localized_route('customer.bookings.index') }}"
               class="inline-flex items-center gap-1.5 self-start sm:self-auto text-xs font-bold text-slate-600 hover:text-teal-700 no-underline transition">
                <span>←</span>
                <span>{{ $isEnglish ? 'Back to Transaction History' : 'Kembali ke Riwayat Transaksi' }}</span>
            </a>
        </header>

        {{-- LAYOUT ASIMETRIS 12 KOLOM (7 KIRI METODE PEMBAYARAN + 5 KANAN RINGKASAN & CATATAN) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            {{-- KOLOM KANAN ATAS: RINGKASAN TAGIHAN (TAMPIL DI ATAS PADA MOBILE) --}}
            <section
                aria-label="{{ $isEnglish ? 'Payment summary' : 'Ringkasan pembayaran' }}"
                class="order-1 lg:order-2 lg:col-span-5 rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden"
            >
                <div
                    class="border-b border-slate-200 p-5 sm:p-6"
                    style="background-image: radial-gradient(#e2e8f0 1px, transparent 1px); background-size: 18px 18px;"
                >
                    <div class="rounded-xl bg-white/95 border border-slate-200 p-5">
                        <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-200">
                            <span class="text-xs font-extrabold uppercase tracking-wider text-slate-500">
                                {{ $isEnglish ? 'Payment Summary' : 'Ringkasan Tagihan' }}
                            </span>
                            <span class="text-xs font-semibold text-slate-600 tabular-nums">
                                {{ $isEnglish ? 'Total:' : 'Total:' }}
                                <span class="font-bold text-slate-900">
                                    Rp {{ $isEnglish ? number_format((int) $booking->total_price, 0, '.', ',') : number_format((int) $booking->total_price, 0, ',', '.') }}
                                </span>
                            </span>
                        </div>

                        <p class="mt-4 mb-0 text-xs font-bold uppercase tracking-wider text-slate-500">
                            {{ $stage === 'dp' ? ($isEnglish ? '30% DP Payment' : 'Pembayaran DP 30%') : ($isEnglish ? 'Balance Payment' : 'Pelunasan') }}
                        </p>

                        <p class="mt-1.5 mb-0 text-3xl font-black tracking-tight text-teal-700 tabular-nums sm:text-4xl">
                            Rp {{ $isEnglish ? number_format((int) $amount, 0, '.', ',') : number_format((int) $amount, 0, ',', '.') }}
                        </p>

                        <p class="mt-2 mb-0 text-xs leading-relaxed text-slate-600">
                            {{ $stage === 'dp'
                                ? ($isEnglish ? 'Pay the down payment to lock in your reservation.' : 'Bayar uang muka untuk mengunci jadwal reservasi Anda.')
                                : ($isEnglish ? 'Pay the remaining balance after the DP has been verified.' : 'Bayar sisa tagihan setelah pembayaran DP terverifikasi.') }}
                        </p>

                        @if ($booking->package_id)
                            <x-promo.hidden-cost-breakdown
                                :total-price="(int) $booking->total_price"
                                :tour-guide-fee="(int) ($booking->tour_guide_fee ?? 0)"
                                :is-private-trip="$booking->isPrivateTrip()"
                                :include-tour-guide="(bool) ($booking->include_tour_guide ?? false)"
                            />
                        @endif
                    </div>
                </div>
            </section>

            {{-- KOLOM KIRI: PILIHAN METODE PEMBAYARAN (7 KOLOM) --}}
            <section class="order-2 lg:order-1 lg:col-span-7 lg:row-span-2 rounded-2xl border border-slate-200 bg-white p-5 sm:p-7 shadow-sm">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-4 border-b border-slate-200">
                    <div>
                        <h2 class="m-0 text-base font-extrabold tracking-tight text-slate-900 sm:text-lg">
                            {{ $isEnglish ? 'Select Payment Method' : 'Pilih Metode Pembayaran' }}
                        </h2>
                        <p class="mt-1 mb-0 text-xs text-slate-500">
                            {{ $isEnglish ? 'Choose one available payment channel below.' : 'Pilih salah satu kanal pembayaran yang tersedia di bawah ini.' }}
                        </p>
                    </div>
                </div>

                <form
                    action="{{ localized_route('pembayaran.buat', ['bookingCode' => $booking->booking_code]) }}"
                    method="POST"
                    id="payment-form"
                    class="mt-5"
                >
                    @csrf

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white divide-y divide-slate-200">
                        @forelse ($paymentGroups as $groupKey => $group)
                            @php
                                $methods = $group['methods'] ?? [];
                                $groupLabel = $isEnglish
                                    ? ($group['label_en'] ?? $group['label'] ?? 'Payment Method')
                                    : ($group['label'] ?? 'Metode Pembayaran');
                                $normalizedLabel = strtolower($groupLabel);

                                $groupType = match (true) {
                                    str_contains($normalizedLabel, 'virtual'),
                                    str_contains($normalizedLabel, 'bank'),
                                    str_contains($normalizedLabel, 'transfer') => 'bank',

                                    str_contains($normalizedLabel, 'qris'),
                                    str_contains($normalizedLabel, 'qr') => 'qr',

                                    str_contains($normalizedLabel, 'wallet'),
                                    str_contains($normalizedLabel, 'ewallet'),
                                    str_contains($normalizedLabel, 'e-wallet') => 'wallet',

                                    str_contains($normalizedLabel, 'card'),
                                    str_contains($normalizedLabel, 'kartu') => 'card',

                                    str_contains($normalizedLabel, 'counter'),
                                    str_contains($normalizedLabel, 'ritel'),
                                    str_contains($normalizedLabel, 'retail') => 'retail',

                                    default => 'other',
                                };

                                $methodCodes = array_map(
                                    'strtoupper',
                                    array_map('strval', array_keys($methods))
                                );

                                $logoCodes = [];

                                foreach ($methodCodes as $methodCode) {
                                    if (isset($paymentGroupLogos[$groupType][$methodCode])) {
                                        $logoCodes[] = $methodCode;
                                    }
                                }

                                if ($groupType === 'other') {
                                    foreach ($methodCodes as $methodCode) {
                                        foreach ($paymentGroupLogos as $logoGroup) {
                                            if (isset($logoGroup[$methodCode])) {
                                                $logoCodes[] = $methodCode;
                                                break;
                                            }
                                        }
                                    }
                                }

                                $logoCodes = array_values(array_unique($logoCodes));
                                $visibleLogos = array_slice($logoCodes, 0, 3);
                                $remainingLogos = max(0, count($logoCodes) - count($visibleLogos));

                                $isCardGroup = $groupType === 'card'
                                    || in_array('CARDS', $methodCodes, true);
                            @endphp

                            <details class="group">
                                <summary
                                    class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-4 transition-colors hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-teal-700 sm:px-5"
                                >
                                    <span class="flex min-w-0 items-center gap-3.5">
                                        <span
                                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-700 transition-colors group-open:bg-teal-700 group-open:text-white"
                                            aria-hidden="true"
                                        >
                                            @if ($groupType === 'bank')
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 9h18L12 3 3 9Z M5 10v8m4-8v8m6-8v8m4-8v8M3 20h18M2 22h20" />
                                                </svg>
                                            @elseif ($groupType === 'qr')
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h3v3h-3zM19 14v2m-2 3h4v2h-4zM19 19v-2" />
                                                </svg>
                                            @elseif ($groupType === 'wallet')
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6.5h15a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h13" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 11h5v5h-5a2.5 2.5 0 0 1 0-5Z" />
                                                    <circle cx="17" cy="13.5" r=".6" fill="currentColor" />
                                                </svg>
                                            @elseif ($groupType === 'card')
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5">
                                                    <rect x="2.5" y="5" width="19" height="14" rx="2" />
                                                    <path stroke-linecap="round" d="M3 9h18M6 14h5" />
                                                </svg>
                                            @elseif ($groupType === 'retail')
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18v11H3zM2 10l2-6h16l2 6M8 21v-6h8v6M7 7h.01M12 7h.01M17 7h.01" />
                                                </svg>
                                            @else
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5">
                                                    <rect x="3" y="4" width="18" height="16" rx="2" />
                                                    <path stroke-linecap="round" d="M7 9h10M7 13h6" />
                                                </svg>
                                            @endif
                                        </span>

                                        <span class="text-sm font-bold text-slate-900 sm:text-base">
                                            {{ $groupLabel }}
                                        </span>
                                    </span>

                                    <span class="flex shrink-0 items-center gap-1.5">
                                        @foreach ($visibleLogos as $logoCode)
                                            @php
                                                $logoLabel = $paymentGroupLogos[$groupType][$logoCode] ?? $logoCode;
                                            @endphp

                                            <span
                                                class="hidden sm:inline-flex h-6 items-center justify-center rounded border border-slate-200 bg-slate-50 px-2 text-xs font-bold text-slate-700"
                                                title="{{ $logoLabel }}"
                                                aria-label="{{ $logoLabel }}"
                                            >
                                                {{ $logoLabel }}
                                            </span>
                                        @endforeach

                                        @if ($remainingLogos > 0)
                                            <span class="hidden sm:inline-flex h-6 items-center justify-center rounded border border-slate-200 bg-slate-50 px-1.5 text-xs font-semibold text-slate-500">
                                                +{{ $remainingLogos }}
                                            </span>
                                        @endif

                                        <svg
                                            viewBox="0 0 20 20"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.8"
                                            class="ml-1 h-4 w-4 text-slate-500 transition-transform group-open:rotate-180"
                                            aria-hidden="true"
                                        >
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m5 7.5 5 5 5-5" />
                                        </svg>
                                    </span>
                                </summary>

                                <div class="border-t border-slate-200 bg-slate-50 p-4 sm:p-5">
                                    @if (count($methods) > 0)
                                        <div class="grid gap-2.5 sm:grid-cols-2">
                                            @foreach ($methods as $code => $label)
                                                @php
                                                    $normalizedCode = strtoupper((string) $code);
                                                    $isUnsupportedCard = $normalizedCode === 'CARDS';
                                                @endphp

                                                <label
                                                    class="flex items-center gap-3 rounded-xl border border-slate-200 bg-white p-3.5 transition-colors
                                                        {{ $isUnsupportedCard ? 'cursor-not-allowed opacity-60' : 'cursor-pointer hover:border-teal-600' }}"
                                                >
                                                    <input
                                                        type="radio"
                                                        name="channel_code"
                                                        value="{{ $code }}"
                                                        class="peer h-4 w-4 shrink-0 accent-teal-700 focus:ring-teal-700"
                                                        @checked(old('channel_code') === (string) $code)
                                                        @disabled($isUnsupportedCard)
                                                        required
                                                    >

                                                    <span class="min-w-0 flex-1 text-sm font-medium text-slate-700 peer-checked:font-bold peer-checked:text-teal-800">
                                                        {{ $label }}
                                                    </span>

                                                    @if ($isUnsupportedCard)
                                                        <span class="text-xs font-medium text-slate-500">
                                                            {{ $isEnglish ? 'Not active' : 'Belum aktif' }}
                                                        </span>
                                                    @endif
                                                </label>
                                            @endforeach
                                        </div>

                                        @if ($isCardGroup)
                                            <p class="mt-3 mb-0 text-xs leading-5 text-slate-500">
                                                {{ $isEnglish
                                                    ? 'Card payments are not enabled in the system yet.'
                                                    : 'Pembayaran kartu belum diaktifkan pada sistem saat ini.' }}
                                            </p>
                                        @endif
                                    @else
                                        <p class="m-0 text-sm leading-6 text-slate-600">
                                            {{ $isEnglish
                                                ? 'This method is not enabled yet. The channel must be configured in your Xendit account first.'
                                                : 'Metode ini belum diaktifkan. Channel perlu dikonfigurasi di akun Xendit terlebih dahulu.' }}
                                        </p>
                                    @endif
                                </div>
                            </details>
                        @empty
                            <p class="p-5 m-0 text-sm leading-6 text-slate-600">
                                {{ $isEnglish
                                    ? 'No payment methods are available yet. Please contact customer service.'
                                    : 'Belum ada metode pembayaran yang tersedia. Silakan hubungi layanan pelanggan.' }}
                            </p>
                        @endforelse
                    </div>

                    <button
                        type="submit"
                        class="mt-6 flex w-full items-center justify-center gap-2 rounded-xl bg-teal-700 px-5 py-4 text-sm sm:text-base font-bold text-white transition-colors hover:bg-teal-800 focus:outline-none focus:ring-2 focus:ring-teal-700 focus:ring-offset-2 cursor-pointer"
                    >
                        <span>
                            {{ $stage === 'dp'
                                ? ($isEnglish ? 'Pay 30% DP' : 'Bayar DP 30%')
                                : ($isEnglish ? 'Pay 70% Balance' : 'Bayar Pelunasan 70%') }}
                        </span>
                        <span aria-hidden="true">→</span>
                    </button>
                </form>
            </section>

            {{-- KOLOM KANAN BAWAH: INFORMASI VERIFIKASI --}}
            <aside class="order-3 lg:order-3 lg:col-span-5 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-sm">
                <h2 class="m-0 pb-3 border-b border-slate-200 text-xs font-extrabold uppercase tracking-wider text-slate-500">
                    {{ $isEnglish ? 'Verification & Security' : 'Informasi Verifikasi' }}
                </h2>

                <ol class="mt-4 mb-0 space-y-3 pl-0 list-none text-xs sm:text-sm text-slate-600">
                    <li class="flex items-start gap-3">
                        <span class="font-mono text-xs font-extrabold text-teal-700 mt-0.5">01</span>
                        <span>{{ $isEnglish
                            ? 'Payment is automatically confirmed once verified via Xendit.'
                            : 'Pembayaran dikonfirmasi setelah statusnya diverifikasi melalui Xendit.' }}</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="font-mono text-xs font-extrabold text-teal-700 mt-0.5">02</span>
                        <span>{{ $isEnglish
                            ? 'Double-check the payment amount and selected channel before proceeding.'
                            : 'Pastikan nominal dan kanal pembayaran sudah sesuai sebelum melanjutkan.' }}</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="font-mono text-xs font-extrabold text-teal-700 mt-0.5">03</span>
                        <span>{{ $isEnglish
                            ? 'Never share sensitive payment credentials with unknown parties.'
                            : 'Jangan membagikan kode atau informasi pembayaran kepada pihak yang tidak dikenal.' }}</span>
                    </li>
                </ol>
            </aside>
        </div>
    </main>

    @includeIf('components.footer.footer')
</body>
</html>
