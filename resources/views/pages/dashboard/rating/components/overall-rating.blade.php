<section class="rounded-2xl bg-slate-50 p-5 sm:p-6">
    <h2 class="text-xl font-bold text-slate-900">
        Skor Kepuasan Keseluruhan
    </h2>

    <p class="mt-2 text-sm text-slate-600">
        Klik bintang untuk memberikan penilaian perjalanan Anda.
    </p>

    <div class="mt-4 flex flex-wrap items-center gap-4">
        <div class="flex gap-2" role="group" aria-label="Rating keseluruhan">
            @foreach (range(1, 5) as $star)
                <button
                    type="button"
                    data-overall-star="{{ $star }}"
                    class="text-4xl leading-none text-slate-300 transition hover:text-orange-400 focus:outline-none focus:ring-2 focus:ring-teal-600"
                    aria-label="Beri nilai {{ $star }}"
                    aria-pressed="false"
                >
                    ★
                </button>
            @endforeach
        </div>

        <span
            id="overall-rating-label"
            class="rounded-full border border-slate-200 bg-white px-4 py-2 text-sm font-bold text-slate-700"
        >
            Belum dinilai
        </span>
    </div>

    <input
        type="hidden"
        name="rating"
        id="overall-rating-value"
        value="{{ old('rating', '') }}"
    >

    @error('rating')
        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
    @enderror
</section>
