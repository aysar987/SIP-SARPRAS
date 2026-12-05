<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Bukti Peminjaman {{ $booking->code }}</title>
<style>
    @page { margin: 28mm 22mm; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 11pt; color: #0f172a; }
    .kop { border-bottom: 1px solid #94a3b8; padding-bottom: 8px; margin-bottom: 16px; font-size: 10pt; }
    h1 { font-size: 16pt; margin: 0; }
    .muted { color: #475569; }
    .code { font-size: 20pt; font-weight: bold; letter-spacing: 1px; }
    table { width: 100%; border-collapse: collapse; }
    .info td { padding: 3px 0; vertical-align: top; }
    .info td:first-child { width: 120px; color: #475569; }
    .items th, .items td { border-bottom: 1px solid #cbd5e1; padding: 6px 4px; text-align: left; font-size: 10pt; }
    .note { margin-top: 18px; padding: 10px; background: #f1f5f9; font-size: 9.5pt; }
</style>
</head>
<body>
    <div class="kop"><img src="{{ public_path('images/logo-blue.png') }}" alt="" style="height:28px; vertical-align:middle; margin-right:8px"><strong>Fakultas Teknik</strong> · Unit Sarana dan Prasarana</div>
    <table>
        <tr>
            <td>
                <h1>BUKTI PEMINJAMAN</h1>
                <div class="muted">Sarana dan Prasarana</div>
                <div style="margin-top:10px" class="muted">Kode booking</div>
                <div class="code">{{ $booking->code }}</div>
            </td>
            <td style="width:120px; text-align:right"><img src="{{ $qr }}" alt="QR kode booking" style="width:110px; height:110px"></td>
        </tr>
    </table>

    <table class="info" style="margin-top:14px">
        <tr><td>Peminjam</td><td>{{ $booking->user->name }} ({{ $booking->user->identifier }})</td></tr>
        <tr><td>Organisasi</td><td>{{ $booking->user->organization ?? '-' }}</td></tr>
        <tr><td>Kegiatan</td><td>{{ $booking->activity_name }}</td></tr>
        <tr><td>Waktu</td><td>{{ $booking->start_at->translatedFormat('l, d F Y, H.i') }}–{{ $booking->end_at->format('H.i') }}</td></tr>
    </table>

    <table class="items" style="margin-top:14px">
        <thead><tr><th>Kode aset</th><th>Nama aset</th><th>Jumlah</th></tr></thead>
        <tbody>
        @foreach ($booking->details as $d)
            <tr><td>{{ $d->asset->code }}</td><td>{{ $d->asset->name }}</td><td>{{ $d->quantity }}</td></tr>
        @endforeach
        </tbody>
    </table>

    <p style="margin-top:14px">Disetujui oleh <strong>{{ $booking->approver?->name }}</strong> (Admin Sarpras), {{ $booking->approved_at?->translatedFormat('d F Y, H.i') }}</p>

    <div class="note">Tunjukkan bukti ini saat pengambilan, paling cepat {{ config('sarpras.pickup_window_minutes') / 60 }} jam sebelum waktu mulai. Kembalikan aset sebelum waktu selesai.</div>
</body>
</html>
