{{-- Included and excluded --}}
<section class="rounded-2xl border border-slate-200 bg-slate-50 p-4 sm:p-6">
    <h2 class="mb-5 text-xl font-bold text-slate-900 sm:text-2xl">
        Included &amp; Not Included
    </h2>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h3 class="mb-3 flex items-center gap-2 font-bold text-slate-900">
                <span class="grid h-6 w-6 place-items-center rounded-md bg-teal-700 text-xs font-black text-white" aria-hidden="true">✓</span>
                Included
            </h3>

            <ul class="space-y-3 text-sm leading-6 text-slate-700">
                @foreach ($includes as $item)
                    <li class="flex gap-2">
                        <span class="font-bold text-teal-700" aria-hidden="true">✓</span>
                        <span>{{ $item }}</span>
                    </li>
                @endforeach
            </ul>

            <p class="mt-4 text-xs leading-5 text-slate-500">
                Final details follow the official information from the package operator.
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h3 class="mb-3 flex items-center gap-2 font-bold text-slate-900">
                <span class="grid h-6 w-6 place-items-center rounded-md bg-slate-800 text-xs font-black text-white" aria-hidden="true">×</span>
                Not Included
            </h3>

            <ul class="space-y-3 text-sm leading-6 text-slate-700">
                @foreach ($excludes as $item)
                    <li class="flex gap-2">
                        <span class="font-bold text-slate-600" aria-hidden="true">×</span>
                        <span>{{ $item }}</span>
                    </li>
                @endforeach
            </ul>

            <p class="mt-4 text-xs leading-5 text-slate-500">
                Check the package details before completing your booking.
            </p>
        </div>
    </div>
</section>
