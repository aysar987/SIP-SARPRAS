@extends('layouts.app')
@section('title', 'Kelola Akun')
@section('content')
<h1 class="text-3xl font-extrabold mb-5">Kelola Akun</h1>

@if (session('temporary_password'))
    <div role="status" class="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
        Kata sandi sementara: <strong class="font-mono text-base select-all">{{ session('temporary_password') }}</strong>.
        Sampaikan ke pemilik akun dan minta segera menggantinya. Kata sandi ini tidak akan ditampilkan lagi.
    </div>
@endif

<details class="mb-5 bg-white border border-slate-200 rounded-2xl p-5" @if ($errors->any()) open @endif>
    <summary class="cursor-pointer font-extrabold text-lg min-h-11 flex items-center">+ Tambah akun</summary>
    <form method="POST" action="{{ route('admin.accounts.store') }}" class="grid sm:grid-cols-2 gap-4 mt-4" novalidate>
        @csrf
        <x-input name="name" label="Nama" required maxlength="100" />
        <x-input name="identifier" label="NIM/NIP" required maxlength="30" />
        <x-input name="email" label="Email" type="email" required />
        <x-input name="role" label="Role" type="select" required>
            @foreach (\App\Models\User::ROLE_LABELS as $v => $l)
                <option value="{{ $v }}" @selected(old('role') === $v)>{{ $l }}</option>
            @endforeach
        </x-input>
        <x-input name="organization" label="Unit/organisasi" maxlength="100" />
        <x-input name="phone" label="Nomor HP" maxlength="20" />
        <div class="sm:col-span-2 flex justify-end"><x-button>Buat akun</x-button></div>
    </form>
    <p class="text-xs text-slate-600 mt-2">Kata sandi sementara dibuat otomatis dan ditampilkan sekali setelah akun dibuat.</p>
</details>

<form method="GET" class="bg-white border border-slate-200 rounded-2xl p-4 flex flex-wrap gap-2 items-end mb-5">
    <div class="flex-1 min-w-[200px]">
        <label for="q" class="block text-sm font-semibold mb-1.5">Cari nama, NIM/NIP, email</label>
        <input id="q" name="q" value="{{ request('q') }}" class="w-full min-h-11 rounded-xl border border-slate-300 px-4">
    </div>
    <div>
        <label for="f-role" class="block text-sm font-semibold mb-1.5">Role</label>
        <select id="f-role" name="role" class="min-h-11 rounded-xl border border-slate-300 bg-white px-3">
            <option value="">Semua</option>
            @foreach (\App\Models\User::ROLE_LABELS as $v => $l)<option value="{{ $v }}" @selected(request('role') === $v)>{{ $l }}</option>@endforeach
        </select>
    </div>
    <div>
        <label for="f-status" class="block text-sm font-semibold mb-1.5">Status</label>
        <select id="f-status" name="status" class="min-h-11 rounded-xl border border-slate-300 bg-white px-3">
            <option value="">Semua</option>
            @foreach (['active' => 'Aktif', 'inactive' => 'Nonaktif', 'locked' => 'Terkunci'] as $v => $l)<option value="{{ $v }}" @selected(request('status') === $v)>{{ $l }}</option>@endforeach
        </select>
    </div>
    <x-button variant="secondary">Terapkan</x-button>
</form>

<div class="flex flex-col gap-3">
    @forelse ($users as $u)
        <x-card class="!p-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <div class="font-bold">{{ $u->name }} @if (auth()->user()->is($u)) <span class="text-xs text-slate-500">(Anda)</span> @endif</div>
                    <div class="text-sm text-slate-600 break-all">{{ $u->identifier }} · {{ $u->email }}{{ $u->organization ? ' · ' . $u->organization : '' }}</div>
                    <div class="mt-1 flex flex-wrap gap-1">
                        <x-badge tone="blue">{{ $u->roleLabel() }}</x-badge>
                        @if ($u->is_active)<x-badge tone="green">Aktif</x-badge>@else<x-badge tone="slate">Nonaktif</x-badge>@endif
                        @if ($u->isLocked())<x-badge tone="red">Terkunci s.d. {{ $u->locked_until->format('H.i') }}</x-badge>@endif
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    @if ($u->isLocked())
                        <form method="POST" action="{{ route('admin.accounts.unlock', $u) }}">@csrf @method('PATCH')<x-button variant="secondary">Buka kunci</x-button></form>
                    @endif
                    @unless (auth()->user()->is($u) && $u->is_active)
                        <form method="POST" action="{{ route('admin.accounts.toggleActive', $u) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="is_active" value="{{ $u->is_active ? 0 : 1 }}">
                            <x-button :variant="$u->is_active ? 'danger' : 'secondary'">{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</x-button>
                        </form>
                    @endunless
                    <form method="POST" action="{{ route('admin.accounts.resetPassword', $u) }}" onsubmit="return confirm('Reset kata sandi {{ $u->identifier }}?')">@csrf<x-button variant="secondary">Reset kata sandi</x-button></form>
                </div>
            </div>
            <details class="mt-3">
                <summary class="cursor-pointer text-sm font-semibold text-blue-700 min-h-11 flex items-center">Ubah data dan role</summary>
                <form method="POST" action="{{ route('admin.accounts.update', $u) }}" class="grid sm:grid-cols-3 gap-3 mt-2">
                    @csrf @method('PUT')
                    @foreach (['name' => 'Nama', 'identifier' => 'NIM/NIP', 'email' => 'Email', 'organization' => 'Unit/organisasi', 'phone' => 'Nomor HP'] as $field => $label)
                        <div>
                            <label for="{{ $field }}-{{ $u->id }}" class="block text-sm font-semibold mb-1">{{ $label }}</label>
                            <input id="{{ $field }}-{{ $u->id }}" name="{{ $field }}" value="{{ $u->$field }}" class="w-full min-h-11 rounded-xl border border-slate-300 px-3">
                        </div>
                    @endforeach
                    <div>
                        <label for="role-{{ $u->id }}" class="block text-sm font-semibold mb-1">Role</label>
                        <select id="role-{{ $u->id }}" name="role" class="w-full min-h-11 rounded-xl border border-slate-300 bg-white px-3">
                            @foreach (\App\Models\User::ROLE_LABELS as $v => $l)<option value="{{ $v }}" @selected($u->role === $v)>{{ $l }}</option>@endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-3 flex justify-end"><x-button>Simpan perubahan</x-button></div>
                </form>
            </details>
        </x-card>
    @empty
        <p class="text-slate-600">Tidak ada akun yang cocok.</p>
    @endforelse
</div>
<div class="mt-4">{{ $users->links() }}</div>
@endsection
