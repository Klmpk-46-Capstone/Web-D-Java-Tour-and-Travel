<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Buku Besar — {{ $scopeLabel }}</title>
<style>
    *{box-sizing:border-box}
    body{margin:0;padding:16px;font-family:Arial,Helvetica,sans-serif;font-size:11px;color:#111;background:#fff}
    .top{display:flex;justify-content:space-between;font-size:10px;margin-bottom:6px}
    .head{position:relative;text-align:center;margin-bottom:10px;min-height:54px}
    .head img{position:absolute;left:0;top:0;height:54px;width:auto}
    .head h1{margin:0;font-size:15px;letter-spacing:.3px}
    .head h2{margin:2px 0;font-size:13px}
    .head p{margin:0;font-weight:700;font-size:11px}
    .wrap{overflow-x:auto}
    table{width:100%;border-collapse:collapse;min-width:760px}
    th{border-top:1px solid #000;border-bottom:1px solid #000;padding:4px 5px;font-weight:700;text-align:left}
    td{padding:3px 5px;vertical-align:top;border-bottom:1px solid #eee}
    .r{text-align:right;white-space:nowrap}
    .sum td{font-weight:700;border-top:1px solid #000;border-bottom:1px solid #000;padding:6px 5px}
    .acct td{font-weight:700;padding-top:8px;border-bottom:0}
    .bar{margin-bottom:12px}
    .bar button{padding:8px 14px;font-weight:700;cursor:pointer}
    @media (max-width:600px){.head img{height:38px}.head h1{font-size:13px}.head h2{font-size:11px}body{padding:10px}}
    @page{size:A4 landscape;margin:10mm}
    @media print{.bar{display:none}body{padding:0}.wrap{overflow:visible}table{min-width:0}}
</style>
</head>
<body>
@php
    $rp = fn ($n) => number_format((float) $n, 2, ',', '.');
    $first = $entries->first();
    $last = $entries->last();
    $totDebit = $entries->sum('debit');
    $totCredit = $entries->sum('credit');
    $balance = $last->balance ?? 0;
@endphp
<div class="bar"><button onclick="window.print()">Cetak / Simpan PDF</button></div>
<div class="top"><span>{{ now()->timezone('Asia/Jakarta')->translatedFormat('l, d F Y') }}</span><span>Halaman 1</span></div>
<div class="head">
    <img src="{{ asset('images/logo.png') }}" alt="D'Java Tour &amp; Travel">
    <h1>D'JAVA TOUR &amp; TRAVEL</h1>
    <h2>Buku Besar</h2>
    <p>Periode: {{ $scopeLabel }}</p>
</div>
<div class="wrap">
<table>
    <thead>
        <tr>
            <th>No.</th><th>No. Bukti</th><th>Tgl. Trm</th><th>KS</th><th>Keterangan</th>
            <th class="r">Jumlah Debit</th><th class="r">Jumlah Kredit</th><th class="r">Saldo</th>
        </tr>
    </thead>
    <tbody>
        <tr class="acct"><td></td><td>100001</td><td></td><td></td><td>Kas &amp; Pembayaran Online (IDR)</td><td></td><td class="r">Saldo Awal</td><td class="r">0,00</td></tr>
        @forelse ($entries as $i => $e)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $e->code }}</td>
                <td>{{ $e->date->format('d/m/Y') }}</td>
                <td>{{ $e->credit ? 'RF' : 'PU' }}</td>
                <td>{{ $e->type }} — {{ $e->customer }} ({{ \Illuminate\Support\Str::limit($e->service, 40) }}) #{{ $e->booking_code }}</td>
                <td class="r">{{ $rp($e->debit) }}</td>
                <td class="r">{{ $rp($e->credit) }}</td>
                <td class="r">{{ $rp($e->balance) }}</td>
            </tr>
        @empty
            <tr><td colspan="8" style="text-align:center;padding:20px">Belum ada transaksi pada periode ini.</td></tr>
        @endforelse
        <tr class="sum"><td colspan="5">Total Mutasi Per Kode Akun :</td><td class="r">{{ $rp($totDebit) }}</td><td class="r">{{ $rp($totCredit) }}</td><td class="r">{{ $rp($balance) }}</td></tr>
    </tbody>
</table>
</div>
</body>
</html>
