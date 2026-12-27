
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manifest Peserta Perjalanan - {{ $sheet['kode_trip_booking'] }} | D'Java Tour &amp; Travel</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .doc-sheet {
            position: relative;
            font-family: "Times New Roman", Times, Georgia, serif;
            color: #000000;
        }
        .doc-watermark {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            pointer-events: none;
            z-index: 0;
            overflow: hidden;
        }
        .doc-watermark img {
            width: 340px;
            max-width: 65%;
            height: auto;
            opacity: 0.08;
            user-select: none;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .doc-content {
            position: relative;
            z-index: 1;
        }
        .doc-meta-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11.5px;
        }
        .doc-meta-table td {
            padding: 3px 4px;
            vertical-align: bottom;
        }
        .doc-meta-label {
            font-weight: 700;
            white-space: nowrap;
            width: 1%;
        }
        .doc-meta-value {
            border-bottom: 1px dotted #1e293b;
            padding-left: 6px;
            padding-right: 14px;
            width: 32%;
        }
        .doc-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11.5px;
        }
        .doc-table th,
        .doc-table td {
            border: 1px solid #000000;
            padding: 5px 7px;
            vertical-align: middle;
        }
        .doc-table th {
            font-weight: 700;
            text-align: center;
            background-color: transparent;
        }
        .doc-checkbox {
            display: inline-block;
            width: 9px;
            height: 9px;
            border: 1px solid #000000;
            vertical-align: middle;
            margin-right: 3px;
            margin-top: -1px;
        }
        .doc-dotline {
            display: inline-block;
            border-bottom: 1px dotted #000000;
            min-width: 72px;
            text-align: center;
            padding: 0 4px;
        }

        /* Format catatan rombongan */
        .doc-notes {
            white-space: pre-line;
            line-height: 1.5;
            text-align: left;
        }

        .print-page-shell {
            width: 100%;
            border-collapse: collapse;
        }
        .print-page-shell > thead > tr > td,
        .print-page-shell > tfoot > tr > td,
        .print-page-shell > tbody > tr > td {
            padding: 0;
            border: none;
        }
        .print-page-gap {
            display: none;
        }
        @media print {
            @page {
                size: A4 portrait;
                margin: 0;
            }
            body {
                background: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .doc-sheet {
                box-shadow: none !important;
                border: none !important;
                padding: 0 16mm !important;
                margin: 0 !important;
                max-width: 100% !important;
                width: 100% !important;
            }
            .print-page-gap {
                display: block !important;
                height: 14mm;
            }
            .doc-watermark {
                position: fixed !important;
                inset: 0 !important;
            }
            .doc-table tr {
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 antialiased p-4 sm:p-6 print:p-0 print:bg-white">

    {{-- Toolbar Layar --}}
    <div class="max-w-[210mm] mx-auto mb-4 flex flex-wrap items-center justify-between gap-3 print:hidden">
        <a href="{{ $sheet['back_url'] }}"
           class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50 no-underline">
            &larr; Kembali ke Manifes
        </a>
        <button type="button" onclick="window.print()"
                class="inline-flex items-center gap-2 rounded-xl bg-teal-700 px-4 py-2 text-xs font-bold text-white hover:bg-teal-800 cursor-pointer">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4H7v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
            Cetak / Simpan PDF
        </button>
    </div>

    {{-- Lembar Surat Jalan / Manifest --}}
    <main class="doc-sheet max-w-[210mm] mx-auto bg-white rounded-xl border border-slate-200 px-10 py-9 shadow-sm">
        <div class="doc-watermark" aria-hidden="true">
            <img src="{{ asset('images/logo.png') }}" alt="">
        </div>
        <div class="doc-content">
        <table class="print-page-shell">
            <thead>
                <tr><td><div class="print-page-gap"></div></td></tr>
            </thead>
            <tfoot>
                <tr><td><div class="print-page-gap"></div></td></tr>
            </tfoot>
            <tbody>
                <tr>
                    <td>

        {{-- Kop Judul --}}
        <header class="text-center mb-5">
            <h1 class="text-[19px] font-bold tracking-wide uppercase leading-tight">
                MANIFEST PESERTA PERJALANAN
            </h1>
            <p class="text-[13px] uppercase tracking-wider mt-1">
                DAFTAR PESERTA DAN ABSENSI
            </p>
        </header>

        {{-- Informasi Perjalanan --}}
        <section class="mb-4">
            <table class="doc-meta-table">
                <tr>
                    <td class="doc-meta-label">Nama Perjalanan</td>
                    <td class="doc-meta-value">{{ $sheet['nama_perjalanan'] }}</td>
                    <td class="doc-meta-label pl-4">Tanggal Keberangkatan</td>
                    <td class="doc-meta-value">{{ $sheet['tanggal_keberangkatan'] }}</td>
                </tr>
                <tr>
                    <td class="doc-meta-label">Paket / Destinasi</td>
                    <td class="doc-meta-value">{{ $sheet['paket_destinasi'] }}</td>
                    <td class="doc-meta-label pl-4">Kode Trip / Booking</td>
                    <td class="doc-meta-value">{{ $sheet['kode_trip_booking'] }}</td>
                </tr>
                <tr>
                    <td class="doc-meta-label">Titik Kumpul</td>
                    <td class="doc-meta-value">{{ $sheet['titik_kumpul'] }}</td>
                    <td class="doc-meta-label pl-4">Jam Kumpul</td>
                    <td class="doc-meta-value">{{ $sheet['jam_kumpul'] }}</td>
                </tr>
                <tr>
                    <td class="doc-meta-label">Armada / No. Polisi</td>
                    <td class="doc-meta-value">{{ $sheet['armada_nopol'] }}</td>
                    <td class="doc-meta-label pl-4">Driver / Tour Leader</td>
                    <td class="doc-meta-value">{{ $sheet['driver_tour_leader'] }}</td>
                </tr>
            </table>
        </section>

        {{-- Daftar Peserta --}}
        <section class="mb-5">
            <h2 class="text-[13px] font-bold uppercase tracking-wide mb-2">DAFTAR PESERTA</h2>
            <table class="doc-table">
                <thead>
                    <tr>
                        <th style="width: 34px;">No.</th>
                        <th>Nama Customer / Peserta</th>
                        <th style="width: 125px;">No. WhatsApp</th>
                        <th style="width: 120px;">Absensi</th>
                        <th style="width: 125px;">Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($passengers as $i => $p)
                        @php
                            $rowNo = str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT);

                            // Mengambil informasi rombongan dan nama PJ/Pemesan
                            $noteText = trim((string) ($p->notes ?? ''));

                            $paxCount = null;
                            $pjName = null;

                            if ($noteText !== '') {
                                $pattern = '/Rombongan\s*\(\s*(\d+)\s*Pax\s*\)\s*:\s*(?:\d+\.\s*)?(.*?)\s*\(PJ\s*\/\s*Pemesan\)/isu';

                                if (preg_match($pattern, $noteText, $matches)) {
                                    $paxCount = $matches[1];
                                    $pjName = trim($matches[2]);
                                }
                            }
                        @endphp

                        <tr>
                            <td class="text-center">{{ $rowNo }}</td>

                            <td>{{ $p->name }}</td>

                            <td>{{ $p->phone ?: '-' }}</td>

                            <td class="text-center whitespace-nowrap">
                                <span class="doc-checkbox"></span>Hadir
                                <span class="inline-block w-2"></span>
                                <span class="doc-checkbox"></span>Tidak
                            </td>

                            {{-- Catatan: hanya menampilkan PJ/Pemesan --}}
                            <td>
                                @if ($paxCount !== null && $pjName !== null && $pjName !== '')
                                    <div class="doc-notes">Daftar Peserta
Rombongan ({{ $paxCount }} Pax):
{{ $pjName }}
(PJ/Pemesan)</div>
                                @else
                                    -
                                @endif
                            </td>
                        </tr>

                    @empty
                        <tr>
                            <td class="text-center">01</td>
                            <td colspan="4" class="text-center">Belum ada peserta terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        {{-- Rekap Absensi --}}
        <section class="text-[11.5px] space-y-3" style="page-break-inside: avoid;">
            <div>
                <h3 class="text-[13px] font-bold uppercase tracking-wide mb-1.5">REKAP ABSENSI</h3>
                <div class="flex flex-wrap items-baseline gap-x-4 gap-y-1">
                    <span>Total Peserta: <span class="doc-dotline">{{ $passengers->count() }}</span></span>
                    <span>Hadir: <span class="doc-dotline">&nbsp;</span></span>
                    <span>Tidak Hadir: <span class="doc-dotline">&nbsp;</span></span>
                    <span>Belum Check-in: <span class="doc-dotline">&nbsp;</span></span>
                </div>
            </div>

            <div class="pt-1">
                <p class="font-bold mb-2">Catatan:</p>
                <div class="border-b border-dotted border-black h-4 w-full mb-2"></div>
                <div class="border-b border-dotted border-black h-4 w-full"></div>
            </div>

            <div style="padding-top: 16px;">
                <p class="font-bold">Tour Leader / Petugas Check-in</p>
                <div style="margin-top: 72px;">
                    <span>(........................................)</span>
                </div>
            </div>
        </section>

        {{-- Footer Dokumen --}}
        <footer class="mt-8 text-center text-[11px]">
            D'JavaTour
        </footer>
                    </td>
                </tr>
            </tbody>
        </table>
        </div>

    </main>

    @if (request()->boolean('autoprint'))
        <script>
            window.addEventListener('load', function () {
                window.print();
            });
        </script>
    @endif

</body>
</html>
