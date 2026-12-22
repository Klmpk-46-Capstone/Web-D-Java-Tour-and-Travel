<div class="flex flex-col gap-4 border-b border-slate-200 pb-5 lg:flex-row lg:items-center lg:justify-between">
    <div class="flex flex-wrap items-center gap-2">
        @php
            $filterItems = [
                'all' => ['label' => 'All', 'count' => $counts['all'] ?? 0],
                'waiting_dp' => ['label' => 'Waiting for DP', 'count' => $counts['waiting_dp'] ?? 0],
                'confirmed' => ['label' => 'Confirmed', 'count' => $counts['confirmed'] ?? 0],
                'completed' => ['label' => 'Completed', 'count' => $counts['completed'] ?? 0],
            ];
        @endphp

        @foreach ($filterItems as $key => $item)
            <a
                href="{{ localized_route('customer.bookings.index', array_filter([
                    'status' => $key === 'all' ? null : $key,
                    'search' => $search ?: null,
                ])) }}"
                @class([
                    'inline-flex min-h-10 items-center gap-2.5 rounded-xl px-4 py-2 text-xs sm:text-sm font-bold transition no-underline',
                    'bg-teal-700 text-white shadow-2xs' => $activeStatus === $key,
                    'border border-slate-200 bg-white text-slate-700 hover:border-teal-700 hover:text-teal-700' => $activeStatus !== $key,
                ])
            >
                <span>{{ $item['label'] }}</span>
                <span
                    @class([
                        'rounded-md px-2 py-0.5 font-mono text-xs font-bold tabular-nums',
                        'bg-white/20 text-white' => $activeStatus === $key,
                        'bg-slate-100 text-slate-700' => $activeStatus !== $key,
                    ])
                >
                    {{ $item['count'] }}
                </span>
            </a>
        @endforeach
    </div>

    <form
        action="{{ localized_route('customer.bookings.index') }}"
        method="GET"
        class="flex w-full gap-2 lg:max-w-sm"
        role="search"
    >
        @if ($activeStatus !== 'all')
            <input type="hidden" name="status" value="{{ $activeStatus }}">
        @endif

        <label for="bookingSearch" class="sr-only">Search booking code or package</label>

        <div class="flex min-h-10 flex-1 items-center gap-2.5 rounded-xl border border-slate-300 bg-white px-3.5 focus-within:border-teal-700">
            <svg
                class="h-4 w-4 shrink-0 text-slate-500"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                aria-hidden="true"
            >
                <circle cx="11" cy="11" r="7"></circle>
                <path d="m20 20-4-4"></path>
            </svg>

            <input
                id="bookingSearch"
                name="search"
                type="search"
                value="{{ $search }}"
                placeholder="Search booking code or package..."
                maxlength="100"
                class="w-full border-0 bg-transparent text-xs sm:text-sm text-slate-900 outline-none placeholder:text-slate-400 focus:ring-0"
            >
        </div>

        <button
            type="submit"
            class="rounded-xl bg-slate-900 px-4 py-2 text-xs sm:text-sm font-bold text-white transition hover:bg-slate-800 cursor-pointer"
        >
            Search
        </button>
    </form>
</div>
