@extends('layouts.app')
@section('title', 'Notifikasi')
@section('content')
<div class="flex flex-wrap items-end justify-between gap-3 mb-5">
    <h1 class="text-3xl font-extrabold">Notifikasi</h1>
    <form method="POST" action="{{ route('notifications.readAll') }}">
        @csrf
        <button class="min-h-11 px-4 rounded-xl border border-slate-300 font-semibold">Tandai semua dibaca</button>
    </form>
</div>
<div class="bg-white border border-slate-200 rounded-2xl divide-y divide-slate-100">
    @forelse ($notifications as $n)
        @php
            $link = null;
            if ($n->booking_id) {
                $link = auth()->user()->isAdmin() ? route('admin.bookings.show', $n->booking_id) : route('bookings.show', $n->booking_id);
            }
        @endphp
        <div class="p-4 flex gap-3 {{ $n->read_at ? '' : 'bg-blue-50' }}">
            <span class="mt-1.5 w-2 h-2 rounded-full flex-none {{ $n->read_at ? 'bg-transparent' : 'bg-blue-700' }}" aria-hidden="true"></span>
            <div class="text-sm">
                @if ($link)<a href="{{ $link }}" class="font-bold hover:text-blue-700">{{ $n->title }}</a>@else<span class="font-bold">{{ $n->title }}</span>@endif
                @if ($n->body)<div class="text-slate-700">{{ $n->body }}</div>@endif
                <div class="text-slate-500 text-xs mt-0.5">{{ $n->created_at->translatedFormat('d M Y, H.i') }}{{ $n->read_at ? '' : ' · belum dibaca' }}</div>
            </div>
        </div>
    @empty
        <p class="p-6 text-slate-600">Belum ada notifikasi.</p>
    @endforelse
</div>
<div class="mt-5">{{ $notifications->links() }}</div>
@endsection
