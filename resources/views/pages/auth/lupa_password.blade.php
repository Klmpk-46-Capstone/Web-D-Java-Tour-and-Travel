@extends('layouts.auth')

@section('title', app()->getLocale() === 'en' ? 'Forgot Password' : 'Lupa Password')

@section('content')
    @php
        $isEnglish = app()->getLocale() === 'en';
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
                <rect x="3" y="5" width="18" height="14" rx="2"/>
                <path d="m3 7 9 6 9-6"/>
                <path d="M16 3v4"/>
                <path d="M14 5h4"/>
            </svg>
        </div>

        <h1 class="mt-4 text-2xl font-extrabold tracking-tight text-slate-950 sm:text-3xl">
            {{ $isEnglish ? 'Forgot Password?' : 'Lupa Password?' }}
        </h1>

        <p class="mt-2 text-sm leading-relaxed text-slate-600 sm:text-base">
            {{ $isEnglish
                ? 'Enter your registered email address. We will send you a secure link to reset your password.'
                : 'Masukkan alamat email yang terdaftar. Kami akan mengirimkan tautan aman untuk mengatur ulang kata sandi Anda.' }}
        </p>
    </div>

    @if (session('status'))
        <div
            role="status"
            class="mt-5 flex items-start gap-2.5 rounded-xl border border-teal-200 bg-teal-50 p-3.5 text-sm leading-relaxed text-teal-800"
        >
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-teal-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    <form
        action="{{ localized_route('password.email') }}"
        method="POST"
        class="mt-6 space-y-4 sm:mt-7 sm:space-y-5"
    >
        @csrf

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
                    value="{{ old('email') }}"
                    placeholder="{{ $isEnglish ? 'name@email.com' : 'nama@email.com' }}"
                    autocomplete="email"
                    maxlength="255"
                    required
                    autofocus
                    class="min-w-0 w-full border-0 bg-transparent py-3 text-sm text-slate-900 outline-none placeholder:text-slate-400 focus:ring-0 sm:py-3.5 sm:text-base"
                >
            </div>

            @error('email')
                <p class="mt-1.5 text-xs font-medium text-red-600 sm:text-sm">
                    {{ $message }}
                </p>
            @enderror
        </div>

        <button
            type="submit"
            class="flex w-full items-center justify-center gap-2 rounded-xl bg-teal-800 px-5 py-3 text-sm font-bold text-white shadow-md transition hover:bg-teal-900 focus:outline-none focus:ring-4 focus:ring-teal-200 cursor-pointer sm:py-3.5 sm:text-base"
        >
            {{ $isEnglish ? 'Send Reset Link' : 'Kirim Tautan Reset' }}
        </button>
    </form>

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
