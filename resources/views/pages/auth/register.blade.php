@extends('layouts.auth')

@section('title', app()->getLocale() === 'en' ? 'Register' : 'Daftar')

@section('content')
    @php
        $isEnglish = app()->getLocale() === 'en';
    @endphp

    {{-- Judul --}}
    <div class="text-center">
        <h1 class="text-3xl font-extrabold tracking-tight text-slate-950 sm:text-4xl">
            {{ $isEnglish ? 'Create a New Account' : 'Buat Akun Baru' }}
        </h1>

        <p class="mt-2 text-base leading-relaxed text-slate-600">
            {{ $isEnglish
                ? 'Start your journey and explore the best experiences with us today.'
                : 'Mulai eksplorasi terbaik Anda bersama kami hari ini.' }}
        </p>
    </div>

    {{-- Register Google --}}
    <a
        href="{{ localized_route('google.register.redirect') }}"
        class="mt-6 flex w-full items-center justify-center gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 text-base font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-teal-600 focus:ring-offset-2"
        aria-label="{{ $isEnglish ? 'Sign up with Google' : 'Daftar dengan Google' }}"
    >
        <svg
            class="h-5 w-5"
            viewBox="0 0 48 48"
            aria-hidden="true"
        >
            <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5Z"/>
            <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.73 7.18l7.64 5.93c4.46-4.13 7.13-10.22 7.13-17.58Z"/>
            <path fill="#FBBC05" d="M10.53 28.59a14.4 14.4 0 0 1 0-9.18l-7.98-6.19a24 24 0 0 0 0 21.56l7.98-6.19Z"/>
            <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.9-5.87l-7.65-5.93c-2.12 1.42-4.84 2.26-8.25 2.26-6.26 0-11.57-4.22-13.46-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48Z"/>
        </svg>

        {{ $isEnglish ? 'Sign Up with Google' : 'Daftar dengan Google' }}
    </a>

    {{-- Pemisah --}}
    <div class="my-6 flex items-center gap-3">
        <span class="h-px flex-1 bg-slate-200"></span>

        <span class="whitespace-nowrap text-xs font-semibold uppercase tracking-wide text-slate-500">
            {{ $isEnglish ? 'Or sign up with email' : 'Atau daftar dengan email' }}
        </span>

        <span class="h-px flex-1 bg-slate-200"></span>
    </div>

    {{-- Form Register --}}
    <form
        action="{{ localized_route('register.store') }}"
        method="POST"
        class="space-y-4"
    >
        @csrf

        {{-- Nama Lengkap --}}
        <div>
            <label
                for="name"
                class="mb-2 block text-sm font-semibold text-slate-900 sm:text-base"
            >
                {{ $isEnglish ? 'Full Name' : 'Nama Lengkap' }}
            </label>

            <input
                id="name"
                name="name"
                type="text"
                value="{{ old('name') }}"
                placeholder="{{ $isEnglish ? 'Your full name' : 'Nama lengkap Anda' }}"
                autocomplete="name"
                required
                maxlength="100"
                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3.5 text-base text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-teal-600 focus:ring-2 focus:ring-teal-100"
            >

            @error('name')
                <p class="mt-2 text-sm text-red-600">
                    {{ $message }}
                </p>
            @enderror
        </div>

        {{-- Nomor WhatsApp --}}
        <div>
            <label
                for="whatsapp"
                class="mb-2 block text-sm font-semibold text-slate-900 sm:text-base"
            >
                {{ $isEnglish ? 'WhatsApp Number' : 'Nomor WhatsApp' }}
            </label>

            <input
                id="whatsapp"
                name="whatsapp"
                type="tel"
                value="{{ old('whatsapp') }}"
                placeholder="081234567890"
                autocomplete="tel"
                inputmode="tel"
                required
                maxlength="20"
                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3.5 text-base text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-teal-600 focus:ring-2 focus:ring-teal-100"
            >

            @error('whatsapp')
                <p class="mt-2 text-sm text-red-600">
                    {{ $message }}
                </p>
            @enderror
        </div>

        {{-- Email --}}
        <div>
            <label
                for="email"
                class="mb-2 block text-sm font-semibold text-slate-900 sm:text-base"
            >
                Email
            </label>

            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                placeholder="nama@email.com"
                autocomplete="email"
                pattern="^[^\s@]+@[^\s@]+\.[^\s@]{2,}$"
                title="{{ $isEnglish ? 'Use a complete email address with a valid domain, e.g. name@gmail.com' : 'Gunakan alamat email yang lengkap, misalnya nama@gmail.com' }}"
                required
                maxlength="255"
                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3.5 text-base text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-teal-600 focus:ring-2 focus:ring-teal-100"
            >

            <p id="email-client-error" class="mt-2 hidden text-sm text-red-600"></p>

            @error('email')
                <p class="mt-2 text-sm text-red-600">
                    {{ $message }}
                </p>
            @enderror
        </div>

        {{-- Kata Sandi --}}
        <div>
            <label
                for="password"
                class="mb-2 block text-sm font-semibold text-slate-900 sm:text-base"
            >
                {{ $isEnglish ? 'Password' : 'Kata Sandi' }}
            </label>

            <div class="flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 transition focus-within:border-teal-600 focus-within:ring-2 focus-within:ring-teal-100">
                <input
                    id="password"
                    name="password"
                    type="password"
                    placeholder="{{ $isEnglish ? 'At least 8 characters' : 'Minimal 8 karakter' }}"
                    autocomplete="new-password"
                    required
                    minlength="8"
                    class="min-w-0 w-full border-0 bg-transparent py-3.5 text-base text-slate-900 outline-none placeholder:text-slate-400 focus:ring-0"
                >

                <button
                    type="button"
                    data-toggle-password="password"
                    data-show-password="{{ $isEnglish ? 'Show password' : 'Tampilkan kata sandi' }}"
                    data-hide-password="{{ $isEnglish ? 'Hide password' : 'Sembunyikan kata sandi' }}"
                    aria-label="{{ $isEnglish ? 'Show password' : 'Tampilkan kata sandi' }}"
                    aria-pressed="false"
                    class="shrink-0 rounded-lg p-1 text-slate-700 transition hover:bg-slate-200 focus:outline-none focus:ring-2 focus:ring-teal-600 cursor-pointer"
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

            <p class="mt-2 text-xs text-slate-500">
                {{ $isEnglish
                    ? 'At least 8 characters, including letters and numbers.'
                    : 'Minimal 8 karakter, dengan huruf dan angka.' }}
            </p>

            @error('password')
                <p class="mt-2 text-sm text-red-600">
                    {{ $message }}
                </p>
            @enderror
        </div>

        {{-- Konfirmasi Kata Sandi --}}
        <div>
            <label
                for="password_confirmation"
                class="mb-2 block text-sm font-semibold text-slate-900 sm:text-base"
            >
                {{ $isEnglish ? 'Confirm Password' : 'Konfirmasi Kata Sandi' }}
            </label>

            <div class="flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 transition focus-within:border-teal-600 focus-within:ring-2 focus-within:ring-teal-100">
                <input
                    id="password_confirmation"
                    name="password_confirmation"
                    type="password"
                    placeholder="{{ $isEnglish ? 'Re-enter your password' : 'Ulangi kata sandi' }}"
                    autocomplete="new-password"
                    required
                    minlength="8"
                    class="min-w-0 w-full border-0 bg-transparent py-3.5 text-base text-slate-900 outline-none placeholder:text-slate-400 focus:ring-0"
                >

                <button
                    type="button"
                    data-toggle-password="password_confirmation"
                    data-show-password="{{ $isEnglish ? 'Show password' : 'Tampilkan kata sandi' }}"
                    data-hide-password="{{ $isEnglish ? 'Hide password' : 'Sembunyikan kata sandi' }}"
                    aria-label="{{ $isEnglish ? 'Show password' : 'Tampilkan kata sandi' }}"
                    aria-pressed="false"
                    class="shrink-0 rounded-lg p-1 text-slate-700 transition hover:bg-slate-200 focus:outline-none focus:ring-2 focus:ring-teal-600 cursor-pointer"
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

        {{-- Persetujuan --}}
        <label class="flex cursor-pointer items-start gap-2 pt-1 text-sm leading-relaxed text-slate-600">
            <input
                id="terms"
                name="terms"
                type="checkbox"
                value="1"
                required
                class="mt-1 h-4 w-4 shrink-0 rounded border-slate-300 text-teal-700 focus:ring-teal-600"
            >

            <span>
                {{ $isEnglish ? 'I agree to the' : 'Saya menyetujui' }}

                <a
                    href="{{ localized_route('home') }}"
                    class="font-semibold text-teal-700 transition hover:text-teal-900"
                >
                    {{ $isEnglish ? 'Terms & Conditions' : 'Syarat & Ketentuan' }}
                </a>
            </span>
        </label>

        {{-- Tombol Daftar --}}
        <button
            type="submit"
            class="flex w-full items-center justify-center gap-2 rounded-xl bg-teal-700 px-5 py-3.5 text-base font-bold text-white shadow-md transition hover:bg-teal-800 focus:outline-none focus:ring-4 focus:ring-teal-200"
        >
            {{ $isEnglish ? 'Create Account' : 'Daftar Sekarang' }}
        </button>
    </form>

    {{-- Navigasi Login --}}
    <p class="mt-6 text-center text-base text-slate-600">
        {{ $isEnglish ? 'Already have an account?' : 'Sudah punya akun?' }}

        <a
            href="{{ localized_route('login') }}"
            class="font-bold text-teal-700 transition hover:text-teal-900"
        >
            {{ $isEnglish ? 'Sign In Here' : 'Masuk di sini' }}
        </a>
    </p>

    <script>
        (function () {
            const emailInput = document.getElementById('email');
            const emailError = document.getElementById('email-client-error');
            const form = emailInput?.closest('form');
            const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
            const invalidMessage = @json($isEnglish
                ? 'Invalid email format. Please use a complete and active email address, e.g. name@gmail.com.'
                : 'Format email tidak valid. Gunakan alamat email yang lengkap dan aktif, misalnya nama@gmail.com.');

            if (!emailInput || !emailError) {
                return;
            }

            function validateEmailField(showError) {
                const value = emailInput.value.trim();

                if (value === '') {
                    emailInput.setCustomValidity('');
                    emailError.textContent = '';
                    emailError.classList.add('hidden');
                    return true;
                }

                const isValid = emailPattern.test(value);

                if (!isValid) {
                    emailInput.setCustomValidity(invalidMessage);
                    if (showError) {
                        emailError.textContent = invalidMessage;
                        emailError.classList.remove('hidden');
                    }
                    return false;
                }

                emailInput.setCustomValidity('');
                emailError.textContent = '';
                emailError.classList.add('hidden');
                return true;
            }

            emailInput.addEventListener('blur', function () {
                validateEmailField(true);
            });

            emailInput.addEventListener('input', function () {
                if (emailPattern.test(emailInput.value.trim()) || emailInput.value.trim() === '') {
                    validateEmailField(false);
                }
            });

            form?.addEventListener('submit', function (event) {
                if (!validateEmailField(true)) {
                    event.preventDefault();
                    emailInput.reportValidity();
                }
            });
        })();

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
@endsection
