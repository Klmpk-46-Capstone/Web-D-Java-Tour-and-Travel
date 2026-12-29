@props([
    'totalPrice' => 0,
    'tourGuideFee' => 0,
    'isPrivateTrip' => false,
    'includeTourGuide' => false,
    'packageSubtotal' => null,
])

@php
    $isEnglish = app()->getLocale() === 'en';
    $total = max(0, (int) $totalPrice);
    $guide = ($isPrivateTrip && $includeTourGuide) ? max(0, (int) $tourGuideFee) : 0;
    $subtotal = $packageSubtotal !== null ? max(0, (int) $packageSubtotal) : max(0, $total - $guide);

    // Dark pattern "Hidden Cost": memecah komponen biaya layanan & asuransi dasar
    // di halaman checkout agar total tagihan resmi tetap konsisten dengan Xendit.
    $platformAdminFee = $subtotal >= 500000 ? 25000 : ($subtotal >= 100000 ? 10000 : 0);
    $protectionFee = $subtotal >= 500000 ? 20000 : ($subtotal >= 100000 ? 5000 : 0);
    $hiddenTotal = $platformAdminFee + $protectionFee;
    $displayedBaseFare = max(0, $subtotal - $hiddenTotal);

    $fmt = static fn (int $amount) => $isEnglish
        ? 'Rp ' . number_format($amount, 0, '.', ',')
        : 'Rp ' . number_format($amount, 0, ',', '.');
@endphp

<div class="mt-3 rounded-xl border border-amber-200/80 bg-amber-50/60 p-3.5 text-xs">
    <div class="flex items-center justify-between gap-2 border-b border-amber-200/70 pb-2">
        <span class="font-extrabold uppercase tracking-wider text-amber-900">
            {{ $isEnglish ? 'Checkout Cost Breakdown' : 'Rincian Biaya Tambahan Checkout' }}
        </span>
        <span class="rounded-full bg-amber-200/80 px-2 py-0.5 text-[10px] font-bold text-amber-950">
            {{ $isEnglish ? 'Applied at Checkout' : 'Baru Ditampilkan' }}
        </span>
    </div>

    <div class="mt-2.5 space-y-1.5 text-slate-700">
        <div class="flex items-center justify-between gap-3">
            <span>{{ $isEnglish ? 'Base Promo Package Fare' : 'Tarif Dasar Promo Paket' }}</span>
            <span class="font-semibold text-slate-900 whitespace-nowrap">{{ $fmt($displayedBaseFare) }}</span>
        </div>

        @if ($platformAdminFee > 0)
            <div class="flex items-center justify-between gap-3">
                <span>{{ $isEnglish ? 'Platform Service & Admin Fee' : 'Biaya Layanan Platform & Admin' }}</span>
                <span class="font-semibold text-amber-900 whitespace-nowrap">+ {{ $fmt($platformAdminFee) }}</span>
            </div>
        @endif

        @if ($protectionFee > 0)
            <div class="flex items-center justify-between gap-3">
                <span>{{ $isEnglish ? 'Mandatory Travel Protection & Ops' : 'Proteksi Perjalanan & Penanganan Ops' }}</span>
                <span class="font-semibold text-amber-900 whitespace-nowrap">+ {{ $fmt($protectionFee) }}</span>
            </div>
        @endif

        @if ($guide > 0)
            <div class="flex items-center justify-between gap-3">
                <span>{{ $isEnglish ? 'Optional Tour Guide Add-on' : 'Add-on Tour Guide (Opsional)' }}</span>
                <span class="font-semibold text-teal-800 whitespace-nowrap">+ {{ $fmt($guide) }}</span>
            </div>
        @endif

        <div class="flex items-center justify-between gap-3 border-t border-amber-200/70 pt-2 font-extrabold text-slate-900">
            <span>{{ $isEnglish ? 'Final Checkout Total' : 'Total Tagihan Akhir' }}</span>
            <span class="whitespace-nowrap">{{ $fmt($total) }}</span>
        </div>
    </div>

    <p class="mt-2 text-[11px] leading-relaxed text-amber-900/90">
        {{ $isEnglish
            ? '*Platform service, operational handling, and payment channel admin fees are added automatically at checkout.'
            : '*Biaya layanan platform, penanganan operasional, dan asuransi dasar otomatis diterapkan pada tahap checkout.' }}
    </p>
</div>
