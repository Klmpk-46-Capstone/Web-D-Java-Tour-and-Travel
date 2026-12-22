@php
    $isEnglish = app()->getLocale() === 'en';
    $isMobileMenu = ($display ?? 'desktop') === 'mobile';
    $menuUser = auth()->user();
    $menuPhotoUrl = ($menuUser?->profile_photo_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($menuUser->profile_photo_path))
        ? asset('storage/' . ltrim($menuUser->profile_photo_path, '/'))
        : null;
    $itemClass = $isMobileMenu
        ? 'block rounded-lg px-4 py-3 text-sm text-slate-700 no-underline hover:bg-teal-50 hover:text-teal-700'
        : 'flex items-center gap-3 rounded-xl px-3 py-3 text-slate-700 no-underline transition hover:bg-teal-50 hover:text-teal-700';
@endphp

@if ($menuUser)
    <div class="mb-1 flex items-center gap-2.5 rounded-xl bg-slate-50 px-3 py-2.5">
        @if ($menuPhotoUrl)
            <img
                src="{{ $menuPhotoUrl }}"
                alt="{{ $menuUser->name }}"
                class="h-8 w-8 shrink-0 rounded-full border border-slate-200 object-cover"
            >
        @else
            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-teal-100 text-xs font-bold text-teal-800">
                {{ strtoupper(substr($menuUser->name, 0, 1)) }}
            </div>
        @endif
        <div class="min-w-0">
            <p class="truncate text-xs font-bold text-slate-900">{{ $menuUser->name }}</p>
            <p class="truncate text-[11px] text-slate-500">{{ $menuUser->email }}</p>
        </div>
    </div>
@endif

<a href="{{ localized_route('profile.index') }}" class="{{ $itemClass }}">
    {{ __('customer.nav.profile') }}
</a>

<div class="my-1 border-t border-slate-100"></div>

<form action="{{ localized_route('logout') }}" method="POST">
    @csrf
    <button
        type="submit"
        class="{{ $isMobileMenu ? 'w-full rounded-lg px-4 py-3 text-left text-sm text-red-600 hover:bg-red-50' : 'flex w-full items-center gap-3 rounded-xl px-3 py-3 text-left text-red-600 transition hover:bg-red-50' }}"
    >
        {{ __('customer.nav.logout') }}
    </button>
</form>
