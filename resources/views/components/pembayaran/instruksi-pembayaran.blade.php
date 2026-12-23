{{-- resources/views/components/pembayaran/instruksi-pembayaran.blade.php --}}

@php
    $isEnglish = app()->getLocale() === 'en';

    /*
    |----------------------------------------------------------
    | Data Tampilan Pembayaran
    |----------------------------------------------------------
    | Menyiapkan variabel utama dari $booking, $transaction, dan $payment
    | dengan fallback default yang aman.
    */

    $bookingCode = $booking->booking_code
        ?? $bookingCode
        ?? '-';

    $paymentMethod = $transaction->payment_method
        ?? $payment->payment_method
        ?? $paymentMethod
        ?? '-';

    $paymentMethodLabels = [];

    foreach (config('payment_methods.groups', []) as $group) {
        foreach (($group['methods'] ?? []) as $code => $label) {
            $paymentMethodLabels[$code] = $label;
        }
    }

    $paymentMethodLabel = $paymentMethodLabels[$paymentMethod]
        ?? ucwords(strtolower(str_replace('_', ' ', $paymentMethod)));

    $paymentStatus = strtoupper(
        $transaction->status
        ?? $payment->status
        ?? $paymentStatus
        ?? 'PENDING'
    );

    $paymentAmount = $transaction->amount
        ?? $payment->amount
        ?? $paymentAmount
        ?? 0;

    /*
    |----------------------------------------------------------
    | Status Pembayaran
    |----------------------------------------------------------
    */
    $isPaid = in_array($paymentStatus, [
        'PAID',
        'SETTLED',
        'SUCCESS',
        'COMPLETED',
    ], true);

    $isExpired = in_array($paymentStatus, [
        'EXPIRED',
        'CANCELLED',
        'CANCELED',
    ], true);

    /*
    |----------------------------------------------------------
    | Batas Waktu Pembayaran (Logika Baru)
    |----------------------------------------------------------
    | DANA, OVO, ShopeePay, dan LinkAja menggunakan fallback 24 jam
    | jika aplikasi memang menetapkan masa berlaku tersebut.
    */
    $paymentInstruction = $transaction->payment_instruction ?? [];

    if (is_string($paymentInstruction)) {
        $paymentInstruction = json_decode($paymentInstruction, true) ?? [];
    }

    $createdAt = \Illuminate\Support\Carbon::parse(
        $transaction->created_at ?? now()
    );

    $expiresAt = $transaction->expires_at
        ?? data_get($paymentInstruction, 'expiry_date')
        ?? data_get($paymentInstruction, 'expires_at')
        ?? data_get($paymentInstruction, 'channel_properties.expires_at')
        ?? null;

    $longExpiryMethods = [
        'DANA',
        'OVO',
        'SHOPEEPAY',
        'LINKAJA',
    ];

    if (!$isPaid && !$isExpired) {
        if (in_array($paymentMethod, $longExpiryMethods, true)) {
            $expiresAt = $createdAt->copy()
                ->addHours(24)
                ->toIso8601String();
        } elseif (!$expiresAt && (
            $paymentMethod === 'QRIS'
            || str_ends_with($paymentMethod, '_VIRTUAL_ACCOUNT')
        )) {
            $expiresAt = $createdAt->copy()
                ->addHours(24)
                ->toIso8601String();
        }
    }

    $expiresAtTimestamp = $expiresAt
        ? \Illuminate\Support\Carbon::parse($expiresAt)->timestamp * 1000
        : null;

    /*
    |----------------------------------------------------------
    | Ekstraksi Instruksi Pembayaran (VA, QR, Redirect URL)
    |----------------------------------------------------------
    */
    $paymentActions = $paymentInstruction['actions'] ?? [];

    $qrString = data_get($paymentInstruction, 'qr_string')
        ?? collect($paymentActions)->first(
            fn ($action) =>
                ($action['type'] ?? '') === 'PRESENT_TO_CUSTOMER'
                && ($action['descriptor'] ?? '') === 'QR_STRING'
        )['value'] ?? null;

    $redirectAction = collect($paymentActions)->first(
        fn ($action) =>
            ($action['type'] ?? '') === 'REDIRECT_CUSTOMER'
            && !empty($action['value'])
    );

    $paymentUrl = $transaction->payment_url
        ?? $payment->payment_url
        ?? $redirectAction['value']
        ?? null;

    $presentActions = collect($paymentActions)
        ->filter(function ($action) {
            $descriptor = $action['descriptor'] ?? '';
            $value = trim((string) ($action['value'] ?? ''));

            return ($action['type'] ?? '') === 'PRESENT_TO_CUSTOMER'
                && $descriptor !== 'QR_STRING'
                && $value !== ''
                && !in_array($value, [
                    'test-qr-string',
                    'some-random-qr-string',
                ], true);
        });

    $paymentDetails = $presentActions
        ->map(fn ($action) => [
            'label' => ucwords(strtolower(str_replace(
                '_',
                ' ',
                $action['descriptor'] ?? 'Payment Instruction'
            ))),
            'value' => $action['value'] ?? '',
        ])
        ->filter(fn ($item) => $item['value'] !== '');
@endphp

<!DOCTYPE html>
<html lang="{{ $isEnglish ? 'en' : 'id' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $isEnglish ? 'Payment Instructions' : 'Instruksi Pembayaran' }} | D'Java Tour &amp; Travel</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-slate-50 text-slate-800 antialiased">

    {{-- Navbar --}}
    @include('components.navbar.navbar')

    {{-- KONTEN UTAMA --}}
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
                {{ $isEnglish ? 'Payment Instructions' : 'Instruksi Pembayaran' }}
            </span>
        </nav>

        {{-- NOTIFIKASI --}}
        @if (session('success'))
            <div class="mb-6 rounded-xl border border-emerald-200 bg-white p-4 text-sm font-semibold text-emerald-800 shadow-xs">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="mb-6 rounded-xl border border-rose-200 bg-white p-4 text-sm font-semibold text-rose-800 shadow-xs">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6 rounded-xl border border-rose-200 bg-white p-4 text-sm text-rose-800 shadow-xs">
                <p class="font-bold">{{ $isEnglish ? 'An error occurred:' : 'Terjadi kesalahan:' }}</p>
                <ul class="mt-2 list-inside list-disc">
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
                    <span class="inline-flex items-center rounded-md px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider text-white {{ $isPaid ? 'bg-emerald-600' : ($isExpired ? 'bg-rose-600' : 'bg-amber-600') }}">
                        @if ($isPaid)
                            {{ $isEnglish ? 'Payment Confirmed' : 'Pembayaran Lunas' }}
                        @elseif ($isExpired)
                            {{ $isEnglish ? 'Expired' : 'Kedaluwarsa' }}
                        @else
                            {{ $isEnglish ? 'Awaiting Payment' : 'Menunggu Pembayaran' }}
                        @endif
                    </span>
                    <span class="rounded-md border border-slate-300 bg-white px-2.5 py-1 font-mono text-xs font-bold text-slate-800">
                        {{ $bookingCode }}
                    </span>
                </div>
                <h1 class="m-0 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">
                    {{ $isEnglish ? 'Payment Instructions' : 'Instruksi Pembayaran' }}
                </h1>
            </div>

            <a href="{{ localized_route('customer.bookings.index') }}"
               class="inline-flex items-center gap-1.5 self-start sm:self-auto text-xs font-bold text-slate-600 hover:text-teal-700 no-underline transition">
                <span>←</span>
                <span>{{ $isEnglish ? 'Back to Transaction History' : 'Kembali ke Riwayat Transaksi' }}</span>
            </a>
        </header>

        {{-- LAYOUT ASIMETRIS 12 KOLOM (7 KIRI UTAMA + 5 KANAN WAKTU & PANDUAN) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            {{-- KOLOM KIRI: NOMINAL, DETAIL PEMBAYARAN, & AKSI (7 KOLOM) --}}
            <section class="order-2 lg:order-1 lg:col-span-7 lg:row-span-2 rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">

                {{-- NOMINAL & METODE (Dengan tekstur titik halus) --}}
                <div
                    class="border-b border-slate-200 p-5 sm:p-7"
                    style="background-image: radial-gradient(#e2e8f0 1px, transparent 1px); background-size: 18px 18px;"
                >
                    <div class="rounded-xl bg-white/95 border border-slate-200 p-5">
                        <p class="m-0 text-xs font-bold uppercase tracking-wider text-slate-500">
                            {{ $isEnglish ? 'Total Amount to Pay' : 'Nominal Pembayaran' }}
                        </p>

                        <p class="mt-2 mb-0 text-3xl font-black tracking-tight text-teal-700 tabular-nums sm:text-4xl">
                            Rp {{ $isEnglish ? number_format((float) $paymentAmount, 0, '.', ',') : number_format((float) $paymentAmount, 0, ',', '.') }}
                        </p>

                        <div class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-4 border-t border-slate-200 pt-4">
                            <div>
                                <p class="m-0 text-xs text-slate-500">
                                    {{ $isEnglish ? 'Payment method' : 'Metode pembayaran' }}
                                </p>
                                <p class="mt-1 mb-0 text-sm font-extrabold text-slate-900">
                                    {{ $paymentMethodLabel }}
                                </p>
                            </div>

                            <div>
                                <p class="m-0 text-xs text-slate-500">
                                    {{ $isEnglish ? 'Transaction status' : 'Status transaksi' }}
                                </p>
                                <p class="mt-1 mb-0 text-sm font-extrabold {{ $isPaid ? 'text-emerald-700' : ($isExpired ? 'text-rose-700' : 'text-amber-700') }}">
                                    {{ $isPaid ? ($isEnglish ? 'Successful' : 'Berhasil') : ($isExpired ? ($isEnglish ? 'Expired' : 'Kedaluwarsa') : ($isEnglish ? 'Awaiting Payment' : 'Menunggu Pembayaran')) }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="p-5 sm:p-7 space-y-5">
                    {{-- STATUS BANNER RINGKAS --}}
                    <div class="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <span class="mt-0.5 grid h-8 w-8 shrink-0 place-items-center rounded-lg text-white {{ $isPaid ? 'bg-emerald-600' : ($isExpired ? 'bg-rose-600' : 'bg-teal-700') }}">
                            @if ($isPaid)
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            @elseif ($isExpired)
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                            @else
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            @endif
                        </span>
                        <div class="min-w-0">
                            <p class="m-0 text-sm font-bold text-slate-900">
                                @if ($isPaid)
                                    {{ $isEnglish ? 'Payment Confirmed' : 'Pembayaran Sudah Dikonfirmasi' }}
                                @elseif ($isExpired)
                                    {{ $isEnglish ? 'Payment Deadline Passed' : 'Batas Waktu Pembayaran Berakhir' }}
                                @else
                                    {{ $isEnglish ? 'Complete Payment Before Deadline' : 'Selesaikan Sebelum Batas Waktu' }}
                                @endif
                            </p>
                            <p class="mt-0.5 mb-0 text-xs leading-relaxed text-slate-600">
                                @if ($isPaid)
                                    {{ $isEnglish ? 'Your booking is confirmed. You can view your invoice in transaction history.' : 'Pemesanan Anda sudah tercatat. Invoice dapat diakses melalui halaman riwayat transaksi.' }}
                                @elseif ($isExpired)
                                    {{ $isEnglish ? 'This payment link has expired. Check your transaction status or choose another method.' : 'Tautan pembayaran sudah kedaluwarsa. Periksa status atau pilih metode pembayaran lain.' }}
                                @else
                                    {{ $isEnglish ? 'Make sure the amount and payment channel match before confirming.' : 'Pastikan nominal dan kanal pembayaran sudah sesuai sebelum menyelesaikan transaksi.' }}
                                @endif
                            </p>
                        </div>
                    </div>

                    {{-- QRIS --}}
                    @if (
                        $paymentMethod === 'QRIS'
                        && filled($qrString)
                        && !in_array($qrString, ['some-random-qr-string', 'test-qr-string'], true)
                        && !$isPaid
                        && !$isExpired
                    )
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-5 text-center">
                            <h2 class="m-0 text-sm font-extrabold uppercase tracking-wider text-slate-900">
                                {{ $isEnglish ? 'Scan QRIS Code' : 'Pindai Kode QRIS' }}
                            </h2>

                            <p class="mt-1.5 text-xs text-slate-600">
                                {{ $isEnglish
                                    ? 'Open your mobile banking or e-wallet app, then scan the QR code below.'
                                    : 'Buka aplikasi mobile banking atau e-wallet, lalu pindai kode QR di bawah ini.' }}
                            </p>

                            <div class="mt-4 flex justify-center">
                                <div id="qris-code"
                                     class="rounded-xl border border-slate-200 bg-white p-3"
                                     data-qr-string="{{ e($qrString) }}"
                                     data-empty-message="{{ $isEnglish ? 'The original QRIS code is not available yet.' : 'Kode QRIS asli belum tersedia.' }}">
                                </div>
                            </div>

                            @if (data_get($paymentInstruction, 'test_mode') && !$isPaid)
                                <form method="POST" action="{{ route('pembayaran.simulasi', $booking->booking_code) }}" class="mt-4">
                                    @csrf
                                    <input type="hidden" name="transaction_id" value="{{ $transaction->id }}">
                                    <p class="mb-2 text-[11px] text-amber-700">
                                        {{ $isEnglish ? 'Test mode: QR is a dummy. Use the button to simulate payment.' : 'Mode uji: QR hanya tiruan. Gunakan tombol untuk mensimulasikan pembayaran.' }}
                                    </p>
                                    <button type="submit" class="w-full rounded-xl bg-amber-500 px-4 py-2.5 text-sm font-bold text-white hover:bg-amber-600">
                                        {{ $isEnglish ? 'Simulate Payment (Test)' : 'Simulasikan Pembayaran (Uji)' }}
                                    </button>
                                </form>
                            @endif

                            <p class="mt-3 mb-0 text-[11px] text-slate-500">
                                {{ $isEnglish
                                    ? 'Verify the merchant name and exact amount before confirming.'
                                    : 'Pastikan nama merchant dan nominal sudah sesuai sebelum konfirmasi.' }}
                            </p>
                        </div>
                    @endif

                    {{-- DETAIL PEMBAYARAN (VA / KODE RITEL) --}}
                    @if ($paymentDetails->isNotEmpty())
                        <div class="space-y-3 rounded-xl border border-slate-200 bg-slate-50 p-5">
                            <h2 class="m-0 text-xs font-extrabold uppercase tracking-wider text-slate-500">
                                {{ $isEnglish ? 'Payment Details' : 'Detail Pembayaran' }}
                            </h2>

                            <div class="divide-y divide-slate-200">
                                @foreach ($paymentDetails as $detail)
                                    <div class="py-2.5 first:pt-0 last:pb-0">
                                        <p class="m-0 text-xs text-slate-500">
                                            {{ $detail['label'] }}
                                        </p>
                                        <p class="mt-1 mb-0 break-all font-mono text-lg font-extrabold text-slate-900">
                                            {{ $detail['value'] }}
                                        </p>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- TOMBOL LANJUTKAN PEMBAYARAN --}}
                    @if (!$isPaid && !$isExpired)
                        @if ($paymentUrl)
                            <a href="{{ $paymentUrl }}"
                               id="continue-payment-button"
                               class="flex w-full items-center justify-center gap-2 rounded-xl bg-teal-700 px-5 py-4 text-center text-sm font-bold text-white transition hover:bg-teal-800 focus:outline-none focus:ring-2 focus:ring-teal-700 focus:ring-offset-2 no-underline sm:text-base">
                                <span>{{ $isEnglish ? 'Continue Payment' : 'Lanjutkan Pembayaran' }}</span>
                                <span aria-hidden="true">→</span>
                            </a>
                        @else
                            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm leading-6 text-slate-600">
                                {{ $isEnglish
                                    ? 'Payment instructions are not available yet. Please press Check Payment Status or contact customer service.'
                                    : 'Instruksi pembayaran belum tersedia. Silakan tekan tombol Cek Status Pembayaran atau hubungi tim kami.' }}
                            </div>
                        @endif
                    @endif

                    {{-- AKSI SEKUNDER (CEK STATUS & GANTI METODE) --}}
                    <div class="grid grid-cols-1 {{ !$isPaid ? 'sm:grid-cols-2' : '' }} gap-3 pt-1">
                        <form method="POST" action="{{ localized_route('pembayaran.cek-status', ['bookingCode' => $bookingCode]) }}">
                            @csrf
                            <input type="hidden" name="transaction_id" value="{{ $transaction->id ?? '' }}">
                            <button type="submit"
                                    class="w-full rounded-xl border border-teal-700 bg-white px-4 py-3 text-xs sm:text-sm font-bold text-teal-700 transition hover:bg-teal-700 hover:text-white focus:outline-none focus:ring-2 focus:ring-teal-700 focus:ring-offset-2 cursor-pointer">
                                {{ $isEnglish ? 'Check Payment Status' : 'Cek Status Pembayaran' }}
                            </button>
                        </form>

                        @if (!$isPaid)
                            <a href="{{ localized_route('pembayaran.mulai', ['bookingCode' => $bookingCode, 'ganti_metode' => 1]) }}"
                               class="flex w-full items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-3 text-center text-xs sm:text-sm font-bold text-slate-700 transition hover:bg-slate-50 hover:text-slate-900 no-underline">
                                {{ $isEnglish ? 'Change Payment Method' : 'Ganti Metode Pembayaran' }}
                            </a>
                        @endif
                    </div>
                </div>
            </section>

            {{-- KOLOM KANAN ATAS: BATAS WAKTU (DI ATAS PADA MOBILE) --}}
            @if (!$isPaid && !$isExpired && $expiresAtTimestamp)
                <div id="countdown-card"
                     data-expires-at="{{ (int) $expiresAtTimestamp }}"
                     data-expired-message="{{ $isEnglish ? 'Payment time has expired. Please check your transaction status.' : 'Waktu pembayaran telah berakhir. Silakan cek status transaksi Anda.' }}"
                     class="order-1 lg:order-2 lg:col-span-5 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-sm">

                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-200">
                        <span class="text-xs font-extrabold uppercase tracking-wider text-slate-500">
                            {{ $isEnglish ? 'Payment Deadline' : 'Batas Waktu' }}
                        </span>
                        <span class="rounded bg-amber-600 px-2 py-0.5 text-[10px] font-bold uppercase text-white">
                            {{ $isEnglish ? 'Active' : 'Aktif' }}
                        </span>
                    </div>

                    <p class="mt-4 mb-0 text-xs text-slate-500">
                        {{ $isEnglish ? 'Complete payment before' : 'Selesaikan pembayaran sebelum' }}
                    </p>
                    <p class="mt-1 mb-0 text-sm font-bold text-slate-900">
                        {{ \Illuminate\Support\Carbon::parse($expiresAt)->timezone(config('app.timezone'))->translatedFormat('d F Y, H:i:s') }} WIB
                    </p>

                    <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-4 flex items-center gap-3.5">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-lg bg-slate-900 text-white">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </span>
                        <div>
                            <p id="countdown"
                               class="m-0 font-mono text-2xl font-extrabold tabular-nums text-slate-900 sm:text-3xl"
                               aria-live="polite">
                                {{ $isEnglish ? 'Calculating...' : 'Menghitung...' }}
                            </p>
                            <p class="mt-0.5 mb-0 text-[11px] font-medium text-slate-500">
                                {{ $isEnglish ? 'Remaining payment time' : 'Sisa waktu pembayaran' }}
                            </p>
                        </div>
                    </div>
                </div>
            @elseif (!$isPaid && !$isExpired)
                <div class="order-1 lg:order-2 lg:col-span-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm text-sm leading-6 text-slate-700">
                    <p class="m-0 font-bold text-slate-900">{{ $isEnglish ? 'Payment Deadline' : 'Batas Waktu Pembayaran' }}</p>
                    <p class="mt-1.5 mb-0 text-xs text-slate-600">
                        {{ $isEnglish
                            ? 'The payment deadline is not available yet. Please continue the payment or check the transaction status again.'
                            : 'Batas waktu pembayaran belum tersedia. Silakan lanjutkan pembayaran atau periksa kembali status transaksi.' }}
                    </p>
                </div>
            @endif

            {{-- KOLOM KANAN BAWAH: PANDUAN PEMBAYARAN --}}
            <div class="order-3 lg:order-3 lg:col-span-5 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-sm">
                <h2 class="m-0 pb-3 border-b border-slate-200 text-xs font-extrabold uppercase tracking-wider text-slate-500">
                    {{ $isEnglish ? 'Payment Notes' : 'Catatan Pembayaran' }}
                </h2>

                <ol class="mt-4 mb-0 space-y-3 pl-0 list-none text-xs sm:text-sm text-slate-600">
                        <li class="flex items-start gap-3">
                            <span class="font-mono text-xs font-extrabold text-teal-700 mt-0.5">01</span>
                            <span>{{ $isEnglish ? 'Transfer or pay the exact amount shown above.' : 'Bayar sesuai nominal yang tertera hingga digit terakhir.' }}</span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="font-mono text-xs font-extrabold text-teal-700 mt-0.5">02</span>
                            <span>{{ $isEnglish ? 'Keep your payment receipt until verification completes.' : 'Simpan bukti transfer atau tangkapan layar pembayaran hingga status terverifikasi.' }}</span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="font-mono text-xs font-extrabold text-teal-700 mt-0.5">03</span>
                            <span>{{ $isEnglish ? 'Do not pay twice if the transaction status is already successful.' : 'Jangan melakukan pembayaran ulang apabila status transaksi sudah berhasil.' }}</span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="font-mono text-xs font-extrabold text-teal-700 mt-0.5">04</span>
                            <span>{{ $isEnglish ? 'Contact customer service if the status does not update after payment.' : 'Hubungi tim kami jika status belum berubah setelah Anda menyelesaikan pembayaran.' }}</span>
                        </li>
                    </ol>
                </div>
        </div>
    </main>

    {{-- Footer --}}
    @include('components.footer.footer')

    {{-- HITUNG MUNDUR --}}
    @if (!$isPaid && !$isExpired && $expiresAtTimestamp)
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const countdown = document.getElementById('countdown');
                const countdownCard = document.getElementById('countdown-card');
                const paymentButton = document.getElementById('continue-payment-button');

                if (!countdown || !countdownCard) {
                    return;
                }

                const expiresAt = Number(countdownCard.dataset.expiresAt || 0);

                function updateCountdown() {
                    const remaining = expiresAt - Date.now();

                    if (remaining <= 0) {
                        countdown.textContent = '00:00:00';
                        countdownCard.classList.remove('border-amber-200', 'bg-amber-50');
                        countdownCard.classList.add('border-red-200', 'bg-red-50');

                        countdown.classList.remove('text-amber-900');
                        countdown.classList.add('text-red-700');

                        const message = document.createElement('p');
                        message.className = 'mt-3 text-sm font-semibold text-red-700';
                        message.textContent = countdownCard.dataset.expiredMessage || '';

                        if (!countdownCard.querySelector('[data-expired-message]')) {
                            message.dataset.expiredMessage = 'true';
                            countdownCard.appendChild(message);
                        }

                        if (paymentButton) {
                            paymentButton.classList.add('pointer-events-none', 'opacity-50');
                            paymentButton.setAttribute('aria-disabled', 'true');
                        }

                        return;
                    }

                    const totalSeconds = Math.floor(remaining / 1000);
                    const hours = Math.floor(totalSeconds / 3600);
                    const minutes = Math.floor((totalSeconds % 3600) / 60);
                    const seconds = totalSeconds % 60;

                    countdown.textContent = [
                        String(hours).padStart(2, '0'),
                        String(minutes).padStart(2, '0'),
                        String(seconds).padStart(2, '0')
                    ].join(':');
                }

                updateCountdown();
                setInterval(updateCountdown, 1000);
            });
        </script>
    @endif

    {{-- SCRIPT GENERATE QRIS --}}
    @if (
        $paymentMethod === 'QRIS'
        && filled($qrString)
        && !in_array($qrString, ['some-random-qr-string', 'test-qr-string'], true)
        && !$isPaid
        && !$isExpired
    )
        <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const element = document.getElementById('qris-code');

                if (!element || typeof QRCode === 'undefined') {
                    return;
                }

                const qrString = element.dataset.qrString;

                if (!qrString || ['some-random-qr-string', 'test-qr-string'].includes(qrString)) {
                    element.textContent = element.dataset.emptyMessage || '';
                    return;
                }

                new QRCode(element, {
                    text: qrString,
                    width: 240,
                    height: 240,
                    correctLevel: QRCode.CorrectLevel.M
                });
            });
        </script>
    @endif

</body>
</html>
