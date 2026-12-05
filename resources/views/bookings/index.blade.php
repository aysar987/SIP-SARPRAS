@extends('layouts.app')
@section('title', 'Status Pengajuan')
@section('content')
<div class="flex flex-wrap items-end justify-between gap-3 mb-5">
    <h1 class="text-3xl font-extrabold">Status Pengajuan</h1>
    <a href="{{ route('bookings.create') }}" class="min-h-11 inline-flex items-center px-5 rounded-xl bg-blue-700 hover:bg-blue-800 text-white font-bold">+ Ajukan baru</a>
</div>

<nav class="flex flex-wrap gap-1 border-b border-slate-200 mb-5" aria-label="Filter status">
    @php $tabs = ['' => 'Semua'] + \App\Models\Booking::LABELS; @endphp
    @foreach ($tabs as $key => $label)
        @php $n = $key === '' ? $counts->sum() : ($counts[$key] ?? 0); @endphp
        <a href="{{ route('bookings.index', $key ? ['status' => $key] : []) }}"
           class="min-h-11 inline-flex items-center px-3 text-sm font-semibold {{ (string) $status === (string) $key ? 'border-b-[3px] border-blue-700 text-blue-700' : 'text-slate-600' }}">{{ $label }} · {{ $n }}</a>
    @endforeach
</nav>

<div class="flex flex-col gap-3">
    @forelse ($bookings as $b)
        <article class="bg-white border border-slate-200 rounded-2xl p-5 flex flex-col gap-3">
            <div class="flex flex-wrap justify-between gap-2 items-start">
                <div>
                    <a href="{{ route('bookings.show', $b) }}" class="font-extrabold hover:text-blue-700">{{ $b->activity_name }}</a>
                    <div class="text-sm text-slate-600 mt-0.5">{{ $b->code }} · {{ $b->start_at->translatedFormat('D, d M Y, H.i') }}–{{ $b->end_at->format('H.i') }}</div>
                    <div class="text-sm text-slate-600">{{ $b->details->map(fn ($d) => $d->asset->name . ($d->asset->isPrasarana() ? '' : ' × ' . $d->quantity))->join(', ') }}</div>
                </div>
                @include('partials.status', ['booking' => $b])
            </div>
            @if ($b->status === 'rejected')
                <div class="text-sm bg-slate-50 rounded-xl px-3 py-2"><strong>Alasan admin:</strong> {{ $b->reject_reason }}</div>
            @endif
            <div class="flex flex-wrap gap-2">
                @if ($b->canDownloadProof())
                    <a href="{{ route('bookings.proof', $b) }}" class="min-h-11 inline-flex items-center px-4 rounded-xl bg-blue-700 text-white font-semibold">Unduh Bukti</a>
                @elseif ($b->status === 'pending')
                    <span class="text-sm text-amber-900 bg-amber-50 rounded-xl px-3 py-2">Bukti hanya tersedia untuk pengajuan yang sudah disetujui. Status pengajuan Anda: Pending.</span>
                @endif
                @if ($b->status === 'pending')
                    <form method="POST" action="{{ route('bookings.cancel', $b) }}" onsubmit="return confirm('Batalkan pengajuan ini? Slot akan dilepas dan tidak bisa dikembalikan.')">
                        @csrf
                        <button class="min-h-11 px-4 rounded-xl border border-red-200 text-red-700 font-semibold">Batalkan</button>
                    </form>
                @endif
                <a href="{{ route('bookings.show', $b) }}" class="min-h-11 inline-flex items-center px-4 rounded-xl border border-slate-300 font-semibold">Detail</a>
            </div>
        </article>
    @empty
        <p class="text-slate-600">Belum ada pengajuan. <a class="text-blue-700 font-semibold" href="{{ route('catalog.index') }}">Cek katalog</a> untuk mulai.</p>
    @endforelse
</div>
<div class="mt-5">{{ $bookings->links() }}</div>
@endsection
