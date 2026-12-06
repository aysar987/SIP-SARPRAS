@extends('layouts.app')
@section('title', 'Periksa ' . $booking->code)
@section('content')
<div class="text-sm text-slate-600"><a href="{{ route('admin.bookings.index') }}" class="text-blue-700">Pengajuan</a> / {{ $booking->code }}</div>
<div class="flex flex-wrap items-center gap-3 mt-1 mb-6">
    <h1 class="text-3xl font-extrabold">{{ $booking->activity_name }}</h1>
    @include('partials.status')
</div>

<div class="flex flex-wrap gap-6 items-start">
    <div class="flex-[2_1_480px] min-w-0 flex flex-col gap-5">
        <section class="bg-white border border-slate-200 rounded-2xl p-5 flex flex-col gap-4">
            <div class="grid sm:grid-cols-2 gap-4 text-sm">
                <div>
                    <div class="font-bold">{{ $booking->user->name }}</div>
                    <div class="text-slate-600">{{ $booking->user->identifier }} · {{ $booking->user->organization }}</div>
                    <div class="text-slate-600">{{ $booking->user->email }} {{ $booking->user->phone ? '· ' . $booking->user->phone : '' }}</div>
                </div>
                <div>
                    <div class="text-xs font-semibold text-slate-600">JADWAL</div>
                    <div class="font-bold">{{ $booking->start_at->translatedFormat('D, d M Y · H.i') }}–{{ $booking->end_at->format('H.i') }}</div>
                    <div class="text-slate-600">Diajukan {{ $booking->created_at->translatedFormat('d M, H.i') }}</div>
                </div>
            </div>
            <div class="border border-slate-200 rounded-xl overflow-hidden">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs text-slate-600"><tr><th class="p-3">Aset</th><th class="p-3">Jenis</th><th class="p-3">Jumlah</th><th class="p-3">Kondisi aset</th></tr></thead>
                    <tbody>
                    @foreach ($booking->details as $d)
                        <tr class="border-t border-slate-100"><td class="p-3 font-semibold">{{ $d->asset->name }}</td><td class="p-3">{{ ucfirst($d->asset->type) }}</td><td class="p-3">{{ $d->quantity }}</td><td class="p-3">{{ $d->asset->conditionLabel() }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>
        <section class="bg-white border border-slate-200 rounded-2xl p-5 flex flex-col gap-3">
            <div class="flex flex-wrap justify-between items-center gap-2">
                <h2 class="font-extrabold">Surat pengantar</h2>
                <a href="{{ route('admin.bookings.letter', $booking) }}" target="_blank" class="min-h-11 inline-flex items-center px-4 rounded-xl border border-slate-300 font-semibold">Buka di tab baru</a>
            </div>
            <iframe src="{{ route('admin.bookings.letter', $booking) }}" title="Pratinjau surat pengantar" class="w-full h-96 rounded-xl border border-slate-200"></iframe>
        </section>
    </div>

    <aside class="flex-[1_1_300px] flex flex-col gap-5">
        <section class="bg-white border border-slate-200 rounded-2xl p-5 flex flex-col gap-3">
            <h2 class="font-extrabold">Keputusan</h2>
            @if ($booking->status === 'pending')
                @if ($issues)
                    <div class="rounded-xl bg-red-50 text-red-800 text-sm px-3 py-2">
                        <strong>Cek jadwal dan stok: tidak lolos.</strong>
                        @foreach ($issues as $i)<div>{{ $i['message'] }}</div>@endforeach
                    </div>
                @else
                    <div class="rounded-xl bg-green-50 text-green-800 text-sm px-3 py-2">Cek jadwal dan stok: lolos (dicek ulang saat Setujui).</div>
                @endif
                <form method="POST" action="{{ route('admin.bookings.approve', $booking) }}">
                    @csrf
                    <button class="w-full min-h-11 rounded-xl bg-blue-700 hover:bg-blue-800 text-white font-bold">Setujui pengajuan</button>
                </form>
                <details class="rounded-xl border border-red-200" @if ($errors->has('reason')) open @endif>
                    <summary class="min-h-11 flex items-center justify-center font-semibold text-red-700 cursor-pointer">Tolak…</summary>
                    <form method="POST" action="{{ route('admin.bookings.reject', $booking) }}" class="p-3 flex flex-col gap-2">
                        @csrf
                        <label for="reason" class="text-sm font-semibold">Alasan penolakan * (dikirim ke peminjam)</label>
                        <textarea id="reason" name="reason" rows="4" class="rounded-xl border px-3 py-2 {{ $errors->has('reason') ? 'border-red-600' : 'border-slate-300' }}">{{ old('reason') }}</textarea>
                        @error('reason')<p class="text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
                        <button class="min-h-11 rounded-xl bg-red-700 text-white font-bold">Tolak pengajuan</button>
                    </form>
                </details>
            @else
                <p class="text-sm text-slate-700">Pengajuan ini sudah berstatus {{ $booking->statusLabel() }}.</p>
                @if ($booking->reject_reason)<p class="text-sm"><strong>Alasan:</strong> {{ $booking->reject_reason }}</p>@endif
                @if (in_array($booking->status, ['approved', 'ongoing']))
                    <a href="{{ route('admin.handover.index', ['code' => $booking->code]) }}" class="min-h-11 inline-flex items-center justify-center rounded-xl border border-slate-300 font-semibold">Buka serah terima</a>
                @endif
                @if ($booking->canDownloadProof())
                    <a href="{{ route('bookings.proof', $booking) }}" class="min-h-11 inline-flex items-center justify-center rounded-xl border border-slate-300 font-semibold">Unduh bukti</a>
                @endif
            @endif
        </section>
        <section class="bg-white border border-slate-200 rounded-2xl p-5">
            <h2 class="font-extrabold mb-3">Riwayat aktivitas</h2>
            <ol class="flex flex-col gap-2 text-sm">
                @foreach ($booking->logs as $log)
                    <li><strong>{{ $log->created_at->translatedFormat('d M, H.i') }}</strong> · {{ $log->description }}</li>
                @endforeach
            </ol>
        </section>
    </aside>
</div>
@endsection
