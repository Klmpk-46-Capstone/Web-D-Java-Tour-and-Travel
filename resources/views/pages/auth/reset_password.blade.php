@extends('layouts.auth')

@section('title', app()->getLocale() === 'en' ? 'Reset Password' : 'Atur Ulang Password')

@section('content')
    @php
        $isEnglish = app()->getLocale() === 'en';
        $tokenValid = $isTokenValid ?? true;
    @endphp

    <div class="text-center">
        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-teal-50 text-teal-700 sm:h-14 sm:w-14">
            <svg
                class="h-6 w-6 sm:h-7 sm:w-7"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                aria-hidden="true"
            >
                <rect x="5" y="10" width="14" height="11" rx="2"/>
                <path d="M8 10V7a4 4 0 0 1 8 0v3"/>
                <path d="M12 14v3"/>
            </svg>
        </div>

        <h1 class="mt-4 text-2xl font-extrabold tracking-tight text-slate-950 sm:text-3xl">
            {{ $isEnglish ? 'Create New Password' : 'Buat Password Baru' }}
        </h1>

        <p class="mt-2 text-sm leading-relaxed text-slate-600 sm:text-base">
            {{ $isEnglish
                ? 'Create a strong new password to secure your account.'
                : 'Buat kata sandi baru yang kuat untuk mengamankan akun Anda.' }}
        </p>
    </div>

    @if (! $tokenValid)
        <div
            role="alert"
            class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900"
        >
            <p class="font-bold">
                {{ $isEnglish ? 'Reset link invalid or expired' : 'Tautan reset tidak valid atau kedaluwarsa' }}
            </p>
            <p class="mt-1 leading-relaxed text-amber-800">
                {{ $isEnglish
                    ? 'This password reset link may have expired or already been used. Please request a new link.'
                    : 'Tautan atur ulang kata sandi ini mungkin sudah kedaluwarsa atau pernah digunakan. Silakan minta tautan baru.' }}
            </p>
            <a
                href="{{ localized_route('password.request') }}"
                class="mt-3 inline-flex w-full items-center justify-center rounded-xl bg-teal-800 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-teal-900"
            >
                {{ $isEnglish ? 'Request New Reset Link' : 'Minta Tautan Reset Baru' }}
            </a>
        </div>
    @else
        <form
            action="{{ localized_route('password.update') }}"
            method="POST"
            class="mt-6 space-y-4 sm:mt-7 sm:space-y-5"
        >
            @csrf

            <input
                type="hidden"
                name="token"
                value="{{ $token }}"
            >

            <div>
                <label
                    for="email"
                    class="mb-1.5 block text-sm font-semibold text-slate-900 sm:mb-2 sm:text-base"
                >
                    {{ $isEnglish ? 'Email Address' : 'Alamat Email' }}
                </label>

                <div class="flex items-center gap-2.5 rounded-xl border border-slate-200 bg-slate-50 px-3.5 transition focus-within:border-teal-600 focus-within:bg-white focus-within:ring-2 focus-within:ring-teal-100 sm:gap-3 sm:px-4">
                    <svg
                        class="h-5 w-5 shrink-0 text-slate-600"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        aria-hidden="true"
                    >
                        <rect x="3" y="5" width="18" height="14" rx="2"/>
                        <path d="m3 7 9 6 9-6"/>
                    </svg>

                    <input
                        id="email"
                        name="email"
                        type="email"
                        inputmode="email"
                        value="{{ old('email', $email) }}"
                        placeholder="{{ $isEnglish ? 'name@email.com' : 'nama@email.com' }}"
                        autocomplete="email"
                        maxlength="255"
                        required
                        class="min-w-0 w-full border-0 bg-transparent py-3 text-sm text-slate-900 outline-none placeholder:text-slate-400 focus:ring-0 sm:py-3.5 sm:text-base"
                    >
                </div>

                @error('email')
                    <p class="mt-1.5 text-xs font-medium text-red-600 sm:text-sm">
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <div>
                <label
                    for="password"
                    class="mb-1.5 block text-sm font-semibold text-slate-900 sm:mb-2 sm:text-base"
                >
                    {{ $isEnglish ? 'New Password' : 'Kata Sandi Baru' }}
                </label>

                <div class="flex items-center gap-2.5 rounded-xl border border-slate-200 bg-slate-50 px-3.5 transition focus-within:border-teal-600 focus-within:bg-white focus-within:ring-2 focus-within:ring-teal-100 sm:gap-3 sm:px-4">
                    <svg
                        class="h-5 w-5 shrink-0 text-slate-600"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        aria-hidden="true"
                    >
                        <rect x="5" y="10" width="14" height="11" rx="2"/>
                        <path d="M8 10V7a4 4 0 0 1 8 0v3"/>
                        <path d="M12 14v3"/>
                    </svg>

                    <input
                        id="password"
                        name="password"
                        type="password"
                        placeholder="{{ $isEnglish ? 'At least 8 characters' : 'Minimal 8 karakter' }}"
                        autocomplete="new-password"
                        minlength="8"
                        required
                        class="min-w-0 w-full border-0 bg-transparent py-3 text-sm text-slate-900 outline-none placeholder:text-slate-400 focus:ring-0 sm:py-3.5 sm:text-base"
                    >

                    <button
                        type="button"
                        data-toggle-password="password"
                        data-show-password="{{ $isEnglish ? 'Show password' : 'Tampilkan kata sandi' }}"
                        data-hide-password="{{ $isEnglish ? 'Hide password' : 'Sembunyikan kata sandi' }}"
                        aria-label="{{ $isEnglish ? 'Show password' : 'Tampilkan kata sandi' }}"
                        aria-pressed="false"
                        class="shrink-0 rounded-lg p-1.5 text-slate-600 transition hover:bg-slate-200 focus:outline-none focus:ring-2 focus:ring-teal-600 cursor-pointer"
                    >
                        <svg data-eye-open class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                        <svg data-eye-closed class="hidden h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-10-8-10-8a18.45 18.45 0 0 1 5.06-5.94"/>
                            <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 10 8 10 8a18.5 18.5 0 0 1-2.16 3.19"/>
                            <path d="m1 1 22 22"/>
                        </svg>
                    </button>
                </div>

                <p class="mt-1.5 text-xs text-slate-500">
                    {{ $isEnglish
                        ? 'At least 8 characters, including letters and numbers.'
                        : 'Minimal 8 karakter, dengan huruf dan angka.' }}
                </p>

                @error('password')
                    <p class="mt-1.5 text-xs font-medium text-red-600 sm:text-sm">
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <div>
                <label
                    for="password_confirmation"
                    class="mb-1.5 block text-sm font-semibold text-slate-900 sm:mb-2 sm:text-base"
                >
                    {{ $isEnglish ? 'Confirm New Password' : 'Konfirmasi Kata Sandi Baru' }}
                </label>

                <div class="flex items-center gap-2.5 rounded-xl border border-slate-200 bg-slate-50 px-3.5 transition focus-within:border-teal-600 focus-within:bg-white focus-within:ring-2 focus-within:ring-teal-100 sm:gap-3 sm:px-4">
                    <svg
                        class="h-5 w-5 shrink-0 text-slate-600"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        aria-hidden="true"
                    >
                        <rect x="5" y="10" width="14" height="11" rx="2"/>
                        <path d="M8 10V7a4 4 0 0 1 8 0v3"/>
                        <path d="m9 15 2 2 4-4"/>
                    </svg>

                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        placeholder="{{ $isEnglish ? 'Re-enter your new password' : 'Ulangi kata sandi baru' }}"
                        autocomplete="new-password"
                        minlength="8"
                        required
                        class="min-w-0 w-full border-0 bg-transparent py-3 text-sm text-slate-900 outline-none placeholder:text-slate-400 focus:ring-0 sm:py-3.5 sm:text-base"
                    >

                    <button
                        type="button"
                        data-toggle-password="password_confirmation"
                        data-show-password="{{ $isEnglish ? 'Show password' : 'Tampilkan kata sandi' }}"
                        data-hide-password="{{ $isEnglish ? 'Hide password' : 'Sembunyikan kata sandi' }}"
                        aria-label="{{ $isEnglish ? 'Show password' : 'Tampilkan kata sandi' }}"
                        aria-pressed="false"
                        class="shrink-0 rounded-lg p-1.5 text-slate-600 transition hover:bg-slate-200 focus:outline-none focus:ring-2 focus:ring-teal-600 cursor-pointer"
                    >
                        <svg data-eye-open class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                        <svg data-eye-closed class="hidden h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-10-8-10-8a18.45 18.45 0 0 1 5.06-5.94"/>
                            <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 10 8 10 8a18.5 18.5 0 0 1-2.16 3.19"/>
                            <path d="m1 1 22 22"/>
                        </svg>
                    </button>
                </div>
            </div>

            <button
                type="submit"
                class="flex w-full items-center justify-center gap-2 rounded-xl bg-teal-800 px-5 py-3 text-sm font-bold text-white shadow-md transition hover:bg-teal-900 focus:outline-none focus:ring-4 focus:ring-teal-200 cursor-pointer sm:py-3.5 sm:text-base"
            >
                {{ $isEnglish ? 'Reset Password' : 'Atur Ulang Password' }}
            </button>
        </form>
    @endif

    <p class="mt-5 text-center text-sm text-slate-600 sm:mt-6 sm:text-base">
        {{ $isEnglish ? 'Remember your password?' : 'Ingat kata sandi Anda?' }}

        <a
            href="{{ localized_route('login') }}"
            class="font-bold text-teal-700 transition hover:text-teal-900"
        >
            {{ $isEnglish ? 'Back to Sign In' : 'Kembali ke Login' }}
        </a>
    </p>
@endsection

@push('scripts')
    <script>
        (function () {
            const toggleButtons = Array.from(document.querySelectorAll('[data-toggle-password]'));
            const passwordInputs = toggleButtons
                .map((btn) => document.getElementById(btn.dataset.togglePassword))
                .filter(Boolean);

            toggleButtons.forEach((button) => {
                button.addEventListener('click', () => {
                    const showPassword = passwordInputs.some((input) => input.type === 'password');

                    passwordInputs.forEach((input) => {
                        input.type = showPassword ? 'text' : 'password';
                    });

                    toggleButtons.forEach((btn) => {
                        const eyeOpen = btn.querySelector('[data-eye-open]');
                        const eyeClosed = btn.querySelector('[data-eye-closed]');
                        if (eyeOpen && eyeClosed) {
                            eyeOpen.classList.toggle('hidden', showPassword);
                            eyeClosed.classList.toggle('hidden', !showPassword);
                        }

                        btn.setAttribute(
                            'aria-label',
                            showPassword ? btn.dataset.hidePassword : btn.dataset.showPassword
                        );
                        btn.setAttribute('aria-pressed', String(showPassword));
                    });
                });
            });
        })();
    </script>
@endpush
