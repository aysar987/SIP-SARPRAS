@extends('layouts.app')
@section('title', 'Serah Terima')
@push('head')
    <script src="https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
@endpush
@section('content')
<h1 class="text-3xl font-extrabold mb-5">Serah Terima dan Pengembalian</h1>

<form id="code-form" method="GET" class="bg-white border border-slate-200 rounded-2xl p-4 flex flex-wrap gap-2 items-center mb-5">
    <label for="code" class="font-bold text-sm">Kode booking</label>
    <input id="code" name="code" value="{{ $code }}" placeholder="SRP-2612-0001" class="min-h-11 flex-1 min-w-[200px] rounded-xl border border-slate-300 px-3 font-bold tracking-wide uppercase">
    <x-button>Cari</x-button>
    <x-button type="button" variant="secondary" id="scan-toggle" aria-controls="qr-reader" aria-expanded="false">Pindai QR</x-button>
    <div id="qr-panel" class="hidden w-full">
        <div id="qr-reader" class="w-full max-w-sm mx-auto mt-2"></div>
        <p id="qr-status" class="text-sm text-slate-600 text-center mt-2" role="status">Arahkan kamera ke QR pada bukti peminjaman.</p>
    </div>
</form>

@if ($notFound)
    <div role="alert" class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $notFound }}</div>
@endif

@if ($booking)
    <section class="bg-white border border-slate-200 rounded-2xl p-5 flex flex-wrap gap-x-8 gap-y-3 items-center mb-5">
        <div><div class="text-xs font-semibold text-slate-600">KEGIATAN</div><div class="font-extrabold">{{ $booking->activity_name }}</div></div>
        <div><div class="text-xs font-semibold text-slate-600">PEMINJAM</div><div class="font-semibold">{{ $booking->user->name }} · {{ $booking->user->organization }}</div></div>
        <div><div class="text-xs font-semibold text-slate-600">JADWAL</div><div class="font-semibold">{{ $booking->start_at->translatedFormat('D, d M · H.i') }}–{{ $booking->end_at->format('H.i') }}</div></div>
        <div class="ml-auto flex gap-2">
            @include('partials.status')
            @if ($booking->status === 'ongoing' && now()->gt($booking->end_at))
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-orange-100 text-orange-800">Terlambat {{ $booking->end_at->diffForHumans(now(), true) }}</span>
            @endif
        </div>
    </section>

    @if ($booking->status === 'approved')
        <form method="POST" action="{{ route('admin.handover.checkout', $booking) }}" class="bg-white border border-slate-200 rounded-2xl p-5 flex flex-col gap-4">
            @csrf
            <h2 class="text-lg font-extrabold">Kondisi saat diambil</h2>
            @foreach ($booking->details as $d)
                <fieldset class="flex flex-wrap items-center gap-3 border-t border-slate-100 pt-3">
                    <legend class="sr-only">Kondisi {{ $d->asset->name }}</legend>
                    <div class="flex-1 min-w-[220px]"><div class="font-bold">{{ $d->asset->name }}</div><div class="text-sm text-slate-600">{{ $d->asset->code }} · {{ $d->quantity }} unit</div></div>
                    @foreach (['baik' => 'Baik', 'rusak_ringan' => 'Rusak Ringan', 'rusak_berat' => 'Rusak Berat'] as $v => $l)
                        <label class="min-h-11 inline-flex items-center gap-2 px-3 rounded-xl border border-slate-300 text-sm has-[:checked]:bg-blue-50 has-[:checked]:border-blue-700">
                            <input type="radio" name="conditions[{{ $d->id }}]" value="{{ $v }}" @checked(old("conditions.{$d->id}", 'baik') === $v)> {{ $l }}
                        </label>
                    @endforeach
                </fieldset>
            @endforeach
            <div class="flex justify-end"><button class="min-h-11 px-5 rounded-xl bg-blue-700 text-white font-bold">Konfirmasi Serah Terima</button></div>
        </form>
    @elseif ($booking->status === 'ongoing')
        <form method="POST" action="{{ route('admin.handover.checkin', $booking) }}" enctype="multipart/form-data" class="bg-white border border-slate-200 rounded-2xl p-5 flex flex-col gap-4">
            @csrf
            <h2 class="text-lg font-extrabold">Kondisi saat dikembalikan</h2>
            @foreach ($booking->details as $d)
                <fieldset class="flex flex-col gap-3 border-t border-slate-100 pt-3">
                    <legend class="sr-only">Kondisi kembali {{ $d->asset->name }}</legend>
                    <div class="flex flex-wrap items-center gap-3">
                        <div class="flex-1 min-w-[220px]"><div class="font-bold">{{ $d->asset->name }}</div><div class="text-sm text-slate-600">{{ $d->asset->code }} · {{ $d->quantity }} unit · saat diambil: {{ \App\Models\BookingDetail::conditionLabel($d->condition_out) }}</div></div>
                        @foreach (\App\Models\BookingDetail::CONDITION_LABELS as $v => $l)
                            <label class="min-h-11 inline-flex items-center gap-2 px-3 rounded-xl border border-slate-300 text-sm has-[:checked]:bg-blue-50 has-[:checked]:border-blue-700">
                                <input type="radio" name="conditions[{{ $d->id }}]" value="{{ $v }}" @checked(old("conditions.{$d->id}", 'baik') === $v)> {{ $l }}
                            </label>
                        @endforeach
                    </div>
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label for="note-{{ $d->id }}" class="block text-sm font-semibold mb-1">Catatan kondisi (wajib selain Baik)</label>
                            <textarea id="note-{{ $d->id }}" name="notes[{{ $d->id }}]" rows="2" class="w-full rounded-xl border px-3 py-2 {{ $errors->has("notes.{$d->id}") ? 'border-red-600' : 'border-slate-300' }}">{{ old("notes.{$d->id}") }}</textarea>
                            @error("notes.{$d->id}")<p class="text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="photo-{{ $d->id }}" class="block text-sm font-semibold mb-1">Foto kondisi (wajib untuk rusak) · JPG/PNG maks. {{ config('sarpras.return_photo_max_kilobytes') / 1024 }} MB</label>
                            <input id="photo-{{ $d->id }}" type="file" name="photos[{{ $d->id }}]" accept="image/jpeg,image/png" class="block w-full text-sm">
                            @error("photos.{$d->id}")<p class="text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </fieldset>
            @endforeach
            <div class="flex justify-end"><button class="min-h-11 px-5 rounded-xl bg-blue-700 text-white font-bold">Konfirmasi Pengembalian</button></div>
        </form>
    @else
        <p class="text-slate-700">Pengajuan berstatus {{ $booking->statusLabel() }}. Tidak ada serah terima yang perlu dicatat.</p>
    @endif
@endif

<section class="mt-8">
    <h2 class="text-lg font-extrabold mb-3">Jadwal ambil dan kembali hari ini</h2>
    <div class="bg-white border border-slate-200 rounded-2xl overflow-x-auto">
        <table class="w-full text-sm min-w-[600px]">
            <thead class="bg-slate-50 text-left text-xs text-slate-600"><tr><th class="p-3">Kode</th><th class="p-3">Kegiatan</th><th class="p-3">Jadwal</th><th class="p-3">Status</th></tr></thead>
            <tbody>
            @forelse ($today as $b)
                <tr class="border-t border-slate-100">
                    <td class="p-3"><a class="font-semibold text-blue-700" href="{{ route('admin.handover.index', ['code' => $b->code]) }}">{{ $b->code }}</a></td>
                    <td class="p-3">{{ $b->activity_name }}</td>
                    <td class="p-3 whitespace-nowrap">{{ $b->start_at->translatedFormat('d M, H.i') }}–{{ $b->end_at->format('H.i') }}</td>
                    <td class="p-3">@include('partials.status', ['booking' => $b])</td>
                </tr>
            @empty
                <tr><td colspan="4" class="p-6 text-center text-slate-600">Belum ada jadwal hari ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
@push('scripts')
<script>
(function () {
    const btn = document.getElementById('scan-toggle');
    const panel = document.getElementById('qr-panel');
    const status = document.getElementById('qr-status');
    let scanner = null;

    async function stop() {
        if (scanner) { try { await scanner.stop(); } catch (e) {} scanner.clear(); scanner = null; }
        panel.classList.add('hidden');
        btn.textContent = 'Pindai QR';
        btn.setAttribute('aria-expanded', 'false');
    }

    btn.addEventListener('click', async () => {
        if (scanner) return stop();
        if (typeof Html5Qrcode === 'undefined') { alert('Pemindai QR gagal dimuat. Ketik kode booking secara manual.'); return; }
        panel.classList.remove('hidden');
        btn.textContent = 'Tutup pemindai';
        btn.setAttribute('aria-expanded', 'true');
        scanner = new Html5Qrcode('qr-reader');
        try {
            // QR hanya berisi kode booking (FR-09.4).
            await scanner.start({ facingMode: 'environment' }, { fps: 10, qrbox: 220 }, async text => {
                document.getElementById('code').value = text.trim().toUpperCase();
                status.textContent = 'Kode terbaca: ' + text;
                await stop();
                document.getElementById('code-form').submit();
            });
        } catch (e) {
            status.textContent = 'Kamera tidak dapat dibuka. Izinkan akses kamera atau ketik kode secara manual.';
            scanner = null;
        }
    });
})();
</script>
@endpush
