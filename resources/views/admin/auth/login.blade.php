<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Gateway Otentikasi Tersembunyi - D'Java Tour CMS OPS CONSOLE</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif; }
    </style>
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 flex items-center justify-center p-4 sm:p-6 antialiased">
    <main class="w-full max-w-4xl">
        <div class="grid grid-cols-1 lg:grid-cols-12 rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">

            {{-- PANEL KIRI (5 KOLOM): IDENTITAS & RUANG LINGKUP OPERASIONAL --}}
            <aside class="lg:col-span-5 bg-slate-900 text-white p-7 sm:p-9 flex flex-col justify-between border-t-4 border-teal-700 lg:border-t-0 lg:border-l-4">
                <div>
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <img
                                src="{{ asset('images/logo.png') }}"
                                alt="Logo D'Java Tour &amp; Travel"
                                class="h-10 w-10 shrink-0 rounded-xl object-cover border border-slate-700 bg-white"
                            >
                            <div>
                                <p class="m-0 text-base font-extrabold tracking-tight text-white leading-tight">D'Java Tour</p>
                                <p class="m-0 text-[10px] font-bold tracking-widest text-teal-400 uppercase">CMS Ops Console</p>
                            </div>
                        </div>

                        <span class="rounded-md bg-rose-600 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">
                            Restricted
                        </span>
                    </div>

                    <h1 class="mt-8 mb-0 text-2xl font-extrabold tracking-tight text-white leading-snug">
                        Portal Operasional Internal
                    </h1>
                    <p class="mt-2.5 mb-0 text-xs sm:text-sm leading-relaxed text-slate-300">
                        Akses khusus tim operasional untuk mengelola jadwal perjalanan, penugasan armada, dan verifikasi transaksi.
                    </p>

                    <ol class="mt-7 mb-0 space-y-3 pl-0 list-none border-t border-slate-800 pt-6 text-xs text-slate-300">
                        <li class="flex items-start gap-3">
                            <span class="font-mono font-extrabold text-teal-400">01</span>
                            <span>Penjadwalan trip wisata, unit armada, dan penugasan supir.</span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="font-mono font-extrabold text-teal-400">02</span>
                            <span>Manifes penumpang, titik kumpul, dan validasi check-in.</span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="font-mono font-extrabold text-teal-400">03</span>
                            <span>Pemantauan pembayaran dan pengajuan refund pelanggan.</span>
                        </li>
                    </ol>
                </div>

                <div class="mt-8 pt-5 border-t border-slate-800 flex items-center justify-between gap-2 text-xs">
                    <span class="font-mono text-slate-400">NODE: JKT-01</span>
                    <a href="{{ route('home') }}" class="font-semibold text-slate-300 hover:text-white no-underline transition">
                        &larr; Beranda Customer
                    </a>
                </div>
            </aside>

            {{-- PANEL KANAN (7 KOLOM): FORM OTENTIKASI --}}
            <section class="lg:col-span-7 p-7 sm:p-10 bg-white">
                <div class="border-b border-slate-200 pb-5 mb-6">
                    <p class="m-0 text-xs font-extrabold uppercase tracking-wider text-teal-700">
                        Otentikasi Staf
                    </p>
                    <h2 class="mt-1 mb-0 text-xl sm:text-2xl font-extrabold tracking-tight text-slate-900">
                        Masuk ke Konsol
                    </h2>
                    <p class="mt-1 mb-0 text-xs text-slate-500">
                        Gunakan email staf terdaftar dan kata sandi akun operasional Anda.
                    </p>
                </div>

                {{-- Flash Messages --}}
                @if (session('warning'))
                    <div role="alert" class="mb-5 rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-xs font-semibold text-amber-800">
                        {{ session('warning') }}
                    </div>
                @endif

                @if (session('info'))
                    <div role="status" class="mb-5 rounded-xl border border-teal-200 bg-teal-50 p-3.5 text-xs font-semibold text-teal-800">
                        {{ session('info') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-xs font-semibold text-rose-800">
                        {{ $errors->first() }}
                    </div>
                @endif

                {{-- Form Login --}}
                <form action="{{ route('admin.login.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label for="admin-email" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Email Staf Operasional
                        </label>
                        <input
                            id="admin-email"
                            type="email"
                            name="email"
                            value="{{ old('email', 'bambang@djavatour.com') }}"
                            required
                            autocomplete="email"
                            class="w-full rounded-xl border border-slate-300 bg-slate-50 px-4 py-3 text-sm text-slate-900 placeholder-slate-400 focus:bg-white focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20 transition"
                            placeholder="admin@djavatour.com"
                        >
                    </div>

                    <div>
                        <label for="admin-password" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Kata Sandi
                        </label>
                        <input
                            id="admin-password"
                            type="password"
                            name="password"
                            value="password123"
                            required
                            class="w-full rounded-xl border border-slate-300 bg-slate-50 px-4 py-3 text-sm text-slate-900 placeholder-slate-400 focus:bg-white focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20 transition"
                            placeholder="••••••••"
                        >
                    </div>

                    <div class="flex items-center justify-between pt-1">
                        <label class="flex items-center gap-2 cursor-pointer text-xs font-medium text-slate-600 hover:text-slate-900">
                            <input type="checkbox" name="remember" checked class="h-4 w-4 rounded border-slate-300 accent-teal-700 focus:ring-teal-700">
                            <span>Ingat sesi di perangkat ini</span>
                        </label>
                    </div>

                    <button
                        type="submit"
                        class="w-full mt-2 py-3.5 px-5 bg-teal-700 hover:bg-teal-800 text-white text-sm font-bold rounded-xl transition flex items-center justify-center gap-2 cursor-pointer focus:outline-none focus:ring-2 focus:ring-teal-700 focus:ring-offset-2"
                    >
                        <span>Masuk ke Konsol</span>
                        <span aria-hidden="true">&rarr;</span>
                    </button>
                </form>

                {{-- Referensi Kredensial Bawaan --}}
                <div class="mt-6 pt-5 border-t border-slate-200">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs mb-2">
                        <span class="font-bold text-slate-700">Kredensial Super Admin Bawaan</span>
                        <span class="text-slate-500">Akun Resmi (Bambang S.)</span>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 font-mono text-xs text-slate-700 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                        <span>User: <strong class="text-slate-900">bambang@djavatour.com</strong></span>
                        <span>Pass: <strong class="text-slate-900">password123</strong></span>
                    </div>
                </div>
            </section>
        </div>
    </main>
</body>
</html>
