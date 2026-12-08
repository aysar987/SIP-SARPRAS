<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #0f172a; }
        h1 { font-size: 16px; margin: 0; } h2 { font-size: 12px; margin: 16px 0 6px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 4px 6px; text-align: left; vertical-align: top; }
        th { background: #f1f5f9; }
        .bar { height: 8px; background: #e2e8f0; } .bar div { height: 8px; background: #1d4ed8; }
        .muted { color: #475569; }
    </style>
</head>
<body>
<img src="{{ public_path('images/logo-blue.png') }}" alt="" style="height:34px; float:left; margin-right:10px">
<h1>Laporan Peminjaman Sarana dan Prasarana</h1>
<div class="muted">Fakultas Teknik · Periode {{ $periodLabel }} · dicetak {{ now()->translatedFormat('d M Y, H.i') }}</div>

<h2>Ringkasan</h2>
<table>
    <tr><th>Total pengajuan</th><th>Disetujui</th><th>Rata-rata waktu proses</th><th>Terlambat kembali</th><th>Aset rusak/hilang</th></tr>
    <tr>
        <td>{{ $summary['total'] }}</td>
        <td>{{ $summary['approved'] }} ({{ $summary['approved_pct'] }}%)</td>
        <td>{{ $summary['avg_hours'] === null ? '–' : $summary['avg_hours'] . ' jam' }}</td>
        <td>{{ $summary['late'] }}</td>
        <td>{{ $summary['damaged'] }}</td>
    </tr>
</table>

<h2>Utilisasi aset (jam terpakai ÷ {{ $utilization->first()['capacity'] ?? 0 }} jam layanan)</h2>
<table>
    <tr><th style="width:35%">Aset</th><th>Utilisasi</th><th style="width:15%">Persen</th><th style="width:15%">Jam</th></tr>
    @foreach ($utilization as $row)
        <tr>
            <td>{{ $row['asset']->name }}</td>
            <td><div class="bar"><div style="width: {{ $row['pct'] }}%"></div></div></td>
            <td>{{ $row['pct'] }}%</td>
            <td>{{ $row['hours'] }}</td>
        </tr>
    @endforeach
</table>

<h2>Riwayat kondisi per aset</h2>
<table>
    <tr><th>Aset</th><th>Tanggal</th><th>Kode</th><th>Diambil</th><th>Kembali</th><th>Catatan</th><th>Pemegang terakhir</th></tr>
    @forelse ($history as $h)
        @foreach ($h['items'] as $i => $d)
            <tr>
                <td>{{ $i === 0 ? $h['asset']->name : '' }}</td>
                <td>{{ $d->booking->start_at->format('d/m/Y') }}</td>
                <td>{{ $d->booking->code }}</td>
                <td>{{ \App\Models\BookingDetail::conditionLabel($d->condition_out) }}</td>
                <td>{{ \App\Models\BookingDetail::conditionLabel($d->condition_in) }}</td>
                <td>{{ $d->note_in ?: '–' }}</td>
                <td>{{ $i === 0 ? $h['last_holder'] : '' }}</td>
            </tr>
        @endforeach
    @empty
        <tr><td colspan="7">Belum ada peminjaman yang diambil pada periode ini.</td></tr>
    @endforelse
</table>
</body>
</html>
