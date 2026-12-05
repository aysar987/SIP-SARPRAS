@extends('layouts.app')
@section('title', $booking->code)
@section('content')
@php
    $steps = [
        ['Diajukan', true],
        ['Disetujui', in_array($booking->status, ['approved', 'ongoing', 'completed'])],
        ['Diambil', in_array($booking->status, ['ongoing', 'completed'])],
        ['Dikembalikan', $booking->status === 'completed'],
    ];
@endphp
<div class="text-sm text-slate-600">
    <a href="{{ auth()->user()->isAdmin() ? route('admin.bookings.index') : route('bookings.index') }}" class="text-blue-700">Pengajuan</a> / {{ $booking->code }}
</div>
<div class="flex flex-wrap items-center gap-3 mt-1 mb-6">
    <h1 class="text-3xl font-extrabold">{{ $booking->activity_name }}</h1>
    @include('partials.status')
</div>

<div class="flex flex-wrap gap-6 items-start">
    <section class="flex-[2_1_480px] min-w-0 bg-white border border-slate-200 rounded-2xl p-5 flex flex-col gap-5">
        @if (! in_array($booking->status, ['rejected', 'cancelled', 'expired']))
            <div class="grid grid-cols-4 gap-2 text-xs font-semibold">
                @foreach ($steps as [$label, $done])
                    <div><div class="h-1.5 rounded {{ $done ? 'bg-blue-700' : 'bg-slate-200' }}"></div><div class="mt-1.5 {{ $done ? '' : 'text-slate-500' }}">{{ $label }}</div></div>
                @endforeach
            </div>
        @endif
        <dl class="grid grid-cols-[140px_1fr] gap-y-2 text-sm">
            <dt class="text-slate-600">Kode booking</dt><dd class="font-bold tracking-wide">{{ $booking->code }}</dd>
            <dt class="text-slate-600">Waktu</dt><dd>{{ $booking->start_at->translatedFormat('l, d F Y, H.i') }}–{{ $booking->end_at->format('H.i') }}</dd>
            <dt class="text-slate-600">Diajukan</dt><dd>{{ $booking->created_at->translatedFormat('d M Y, H.i') }}</dd>
            @if ($booking->approver)
                <dt class="text-slate-600">{{ $booking->status === 'rejected' ? 'Ditolak oleh' : 'Disetujui oleh' }}</dt>
                <dd>{{ $booking->approver->name }}, {{ $booking->approved_at?->translatedFormat('d M Y, H.i') }}</dd>
            @endif
            @if ($booking->reject_reason)
                <dt class="text-slate-600">Alasan penolakan</dt><dd>{{ $booking->reject_reason }}</dd>
            @endif
            @if ($booking->is_late)
                <dt class="text-slate-600">Catatan</dt><dd class="text-orange-800 font-semibold">Dikembalikan terlambat</dd>
            @endif
        </dl>
        <div class="border border-slate-200 rounded-xl overflow-hidden">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs text-slate-600"><tr><th class="p-3">Aset</th><th class="p-3">Jumlah</th><th class="p-3">Kondisi ambil</th><th class="p-3">Kondisi kembali</th></tr></thead>
                <tbody>
                @foreach ($booking->details as $d)
                    <tr class="border-t border-slate-100">
                        <td class="p-3 font-semibold">{{ $d->asset->name }}</td>
                        <td class="p-3">{{ $d->quantity }}</td>
                        <td class="p-3">{{ \App\Models\BookingDetail::conditionLabel($d->condition_out) }}</td>
                        <td class="p-3">{{ \App\Models\BookingDetail::conditionLabel($d->condition_in) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <aside class="flex-[1_1_280px] flex flex-col gap-4">
        <section class="bg-white border border-slate-200 rounded-2xl p-5 flex flex-col gap-3">
            <h2 class="font-extrabold">Tindakan</h2>
            @if ($booking->canDownloadProof())
                <a href="{{ route('bookings.proof', $booking) }}" class="min-h-11 inline-flex items-center justify-center rounded-xl bg-blue-700 text-white font-bold">Unduh Bukti PDF</a>
            @else
                <p class="text-sm text-amber-900 bg-amber-50 rounded-xl px-3 py-2">Bukti hanya tersedia untuk pengajuan yang sudah disetujui. Status pengajuan Anda: {{ $booking->statusLabel() }}.</p>
            @endif
            @if ($booking->status === 'pending' && $booking->user_id === auth()->id())
                <form method="POST" action="{{ route('bookings.cancel', $booking) }}" onsubmit="return confirm('Batalkan pengajuan ini? Slot akan dilepas dan tidak bisa dikembalikan.')">
                    @csrf
                    <button class="w-full min-h-11 rounded-xl border border-red-200 text-red-700 font-semibold">Batalkan pengajuan</button>
                </form>
            @endif
        </section>
        <section class="bg-white border border-slate-200 rounded-2xl p-5">
            <h2 class="font-extrabold mb-3">Riwayat</h2>
            <ol class="flex flex-col gap-2 text-sm">
                @foreach ($booking->logs as $log)
                    <li><strong>{{ $log->created_at->translatedFormat('d M, H.i') }}</strong> · {{ $log->description }}</li>
                @endforeach
            </ol>
        </section>
    </aside>
</div>
@endsection
