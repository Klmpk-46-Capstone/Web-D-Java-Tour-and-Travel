@php
    $sharingBase = (int) old('price', $package->price ?? 1250000);
    $defaultTiers = isset($package)
        ? $package->getPrivatePriceTiers()
        : \App\Models\Package::defaultPrivatePriceTiers($sharingBase);

    $tiersInput = old('private_pricing', $defaultTiers);
    if (! is_array($tiersInput) || empty($tiersInput)) {
        $tiersInput = \App\Models\Package::defaultPrivatePriceTiers($sharingBase);
    }

    $tourGuideFeeValue = (int) old(
        'tour_guide_fee',
        isset($package) ? $package->getEffectiveTourGuideFee() : 350000
    );
@endphp

<div class="p-5 rounded-2xl bg-slate-50/80 border border-slate-200 space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3 border-b border-slate-200/80">
        <div>
            <h2 class="text-sm font-extrabold text-slate-900">
                Konfigurasi Harga Private Trip &amp; Add-on Tour Guide
            </h2>
            <p class="text-xs text-slate-500 mt-0.5">
                Atur skema harga berjenjang Private Trip (lebih mahal dari Sharing; semakin banyak peserta semakin murah per orang) serta biaya add-on Tour Guide.
            </p>
        </div>

        <button
            type="button"
            onclick="autoSuggestPrivateTiers()"
            class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-teal-200 text-teal-800 hover:bg-teal-50 text-xs font-bold rounded-xl transition cursor-pointer shadow-2xs"
        >
            Auto-Hitung Saran Harga
        </button>
    </div>

    {{-- TIERED PRIVATE PRICING TABLE --}}
    <div class="space-y-3">
        <div class="flex items-center justify-between">
            <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-700">
                Tier Harga Private Trip (Per Orang / Pax)
            </label>
            <button
                type="button"
                onclick="addPrivateTierRow()"
                class="px-3 py-1.5 bg-teal-50 text-teal-800 hover:bg-teal-100 text-xs font-bold rounded-xl transition cursor-pointer"
            >
                + Tambah Tier Pax
            </button>
        </div>

        <div id="privateTierContainer" class="space-y-2.5">
            @foreach ($tiersInput as $tIdx => $tier)
                <div class="private-tier-row grid grid-cols-12 gap-2.5 items-center bg-white p-3 rounded-xl border border-slate-200">
                    <div class="col-span-4 sm:col-span-3">
                        <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Min Pax</label>
                        <input
                            type="number"
                            name="private_pricing[{{ $tIdx }}][min_pax]"
                            value="{{ $tier['min_pax'] ?? 1 }}"
                            min="1"
                            required
                            class="tier-min-input w-full bg-slate-50 border border-slate-300 rounded-lg px-2.5 py-2 text-xs font-semibold text-slate-800 focus:bg-white focus:outline-none focus:border-teal-600"
                        >
                    </div>
                    <div class="col-span-4 sm:col-span-3">
                        <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Maks Pax</label>
                        <input
                            type="number"
                            name="private_pricing[{{ $tIdx }}][max_pax]"
                            value="{{ $tier['max_pax'] ?? '' }}"
                            min="1"
                            placeholder="Tak terbatas"
                            class="tier-max-input w-full bg-slate-50 border border-slate-300 rounded-lg px-2.5 py-2 text-xs font-semibold text-slate-800 focus:bg-white focus:outline-none focus:border-teal-600"
                        >
                    </div>
                    <div class="col-span-10 sm:col-span-5">
                        <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Harga Private / Orang (IDR)</label>
                        <input
                            type="number"
                            name="private_pricing[{{ $tIdx }}][price]"
                            value="{{ $tier['price'] ?? 0 }}"
                            min="0"
                            required
                            class="tier-price-input w-full bg-slate-50 border border-slate-300 rounded-lg px-2.5 py-2 text-xs font-bold text-teal-800 focus:bg-white focus:outline-none focus:border-teal-600"
                        >
                    </div>
                    <div class="col-span-2 sm:col-span-1 flex justify-end pt-4">
                        @if ($tIdx > 0)
                            <button
                                type="button"
                                onclick="removePrivateTierRow(this)"
                                class="text-xs font-bold text-rose-500 hover:text-rose-700 cursor-pointer"
                                title="Hapus Tier"
                            >
                                Hapus
                            </button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <p class="text-[11px] text-slate-500 leading-relaxed">
            Aturan: Setiap tier Private Trip wajib <strong>lebih mahal</strong> dari harga Sharing Trip, dan semakin banyak jumlah pax maka harga per orang harus <strong>semakin murah</strong>.
        </p>
    </div>

    {{-- ADD-ON TOUR GUIDE --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-3 border-t border-slate-200/80 items-start">
        <div>
            <label for="tour_guide_fee" class="block text-xs font-bold text-slate-700 mb-1">
                Harga Add-on Tour Guide (IDR / Trip)
            </label>
            <input
                id="tour_guide_fee"
                type="number"
                name="tour_guide_fee"
                value="{{ $tourGuideFeeValue }}"
                min="0"
                required
                class="w-full bg-white border border-slate-300 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm font-bold text-slate-900 focus:outline-none focus:border-teal-600"
            >
            <p class="mt-1 text-[11px] text-slate-500">
                Biaya opsional tambahan jika customer Private Trip memilih menggunakan Tour Guide.
            </p>
        </div>

        <div class="rounded-xl bg-teal-50/80 border border-teal-200 p-3.5 text-xs text-teal-900 space-y-1">
            <p class="font-extrabold text-teal-800">Ketentuan Driver &amp; Tour Guide:</p>
            <p class="leading-relaxed text-teal-900/90">
                &check; <strong>Biaya Driver sudah termasuk (Include)</strong> dalam harga paket (baik Sharing maupun Private).
                <br>
                + <strong>Tour Guide</strong> dipisahkan sebagai biaya tambahan (<em>add-on</em>) opsional khusus untuk Private Trip.
            </p>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function reindexPrivateTiers() {
        const container = document.getElementById('privateTierContainer');
        if (!container) return;
        const rows = container.querySelectorAll('.private-tier-row');
        rows.forEach((row, index) => {
            const minInput = row.querySelector('.tier-min-input');
            const maxInput = row.querySelector('.tier-max-input');
            const priceInput = row.querySelector('.tier-price-input');
            if (minInput) minInput.name = `private_pricing[${index}][min_pax]`;
            if (maxInput) maxInput.name = `private_pricing[${index}][max_pax]`;
            if (priceInput) priceInput.name = `private_pricing[${index}][price]`;
        });
    }

    function addPrivateTierRow() {
        const container = document.getElementById('privateTierContainer');
        if (!container) return;
        const idx = container.querySelectorAll('.private-tier-row').length;
        const row = document.createElement('div');
        row.className = 'private-tier-row grid grid-cols-12 gap-2.5 items-center bg-white p-3 rounded-xl border border-slate-200';
        row.innerHTML = `
            <div class="col-span-4 sm:col-span-3">
                <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Min Pax</label>
                <input type="number" name="private_pricing[${idx}][min_pax]" value="" min="1" required class="tier-min-input w-full bg-slate-50 border border-slate-300 rounded-lg px-2.5 py-2 text-xs font-semibold text-slate-800 focus:bg-white focus:outline-none focus:border-teal-600">
            </div>
            <div class="col-span-4 sm:col-span-3">
                <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Maks Pax</label>
                <input type="number" name="private_pricing[${idx}][max_pax]" value="" min="1" placeholder="Tak terbatas" class="tier-max-input w-full bg-slate-50 border border-slate-300 rounded-lg px-2.5 py-2 text-xs font-semibold text-slate-800 focus:bg-white focus:outline-none focus:border-teal-600">
            </div>
            <div class="col-span-10 sm:col-span-5">
                <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Harga Private / Orang (IDR)</label>
                <input type="number" name="private_pricing[${idx}][price]" value="" min="0" required class="tier-price-input w-full bg-slate-50 border border-slate-300 rounded-lg px-2.5 py-2 text-xs font-bold text-teal-800 focus:bg-white focus:outline-none focus:border-teal-600">
            </div>
            <div class="col-span-2 sm:col-span-1 flex justify-end pt-4">
                <button type="button" onclick="removePrivateTierRow(this)" class="text-xs font-bold text-rose-500 hover:text-rose-700 cursor-pointer" title="Hapus Tier">Hapus</button>
            </div>
        `;
        container.appendChild(row);
        reindexPrivateTiers();
    }

    function removePrivateTierRow(button) {
        const container = document.getElementById('privateTierContainer');
        if (!container || container.querySelectorAll('.private-tier-row').length <= 1) {
            return;
        }
        button.closest('.private-tier-row').remove();
        reindexPrivateTiers();
    }

    function autoSuggestPrivateTiers() {
        const sharingInput = document.querySelector('input[name="price"]');
        const sharingPrice = Math.max(0, parseInt(sharingInput?.value || '0', 10) || 0);
        const rows = document.querySelectorAll('#privateTierContainer .private-tier-row');
        const multipliers = [2.20, 1.75, 1.45, 1.25];
        const minIncrements = [300000, 200000, 125000, 50000];

        rows.forEach((row, index) => {
            const priceInput = row.querySelector('.tier-price-input');
            if (!priceInput) return;
            const mult = multipliers[index] ?? Math.max(1.10, 1.25 - (index - 3) * 0.05);
            const inc = minIncrements[index] ?? 50000;
            const rounded = Math.round((sharingPrice * mult) / 1000) * 1000;
            priceInput.value = sharingPrice > 0 ? Math.max(sharingPrice + inc, rounded) : 0;
        });
    }
</script>
@endpush
