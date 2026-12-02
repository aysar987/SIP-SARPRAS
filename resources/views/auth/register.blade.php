@extends('layouts.guest')
@section('title', 'Daftar')
@section('content')
<form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-4">
    @csrf
    <div>
        <h1 class="text-3xl font-extrabold">Daftar akun peminjam</h1>
        <p class="mt-1 text-slate-600">Untuk mahasiswa, organisasi, dan dosen. Akun admin dibuat oleh Super Admin.</p>
    </div>
    @foreach ([
        ['name', 'Nama lengkap', 'text', 'name'],
        ['identifier', 'NIM/NIP', 'text', 'off'],
        ['email', 'Email kampus', 'email', 'email'],
        ['organization', 'Organisasi/unit (opsional)', 'text', 'organization'],
        ['phone', 'Nomor HP (opsional)', 'text', 'tel'],
    ] as [$field, $label, $type, $ac])
        <div>
            <label for="{{ $field }}" class="block text-sm font-semibold mb-1.5">{{ $label }}</label>
            <input id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" value="{{ old($field) }}" autocomplete="{{ $ac }}" class="w-full min-h-11 rounded-xl border px-4 {{ $errors->has($field) ? 'border-red-600' : 'border-slate-300' }}">
            @error($field)<p class="mt-1 text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
        </div>
    @endforeach
    <div class="grid grid-cols-2 gap-3">
        <div>
            <label for="password" class="block text-sm font-semibold mb-1.5">Kata sandi</label>
            <input id="password" name="password" type="password" autocomplete="new-password" class="w-full min-h-11 rounded-xl border border-slate-300 px-4">
        </div>
        <div>
            <label for="password_confirmation" class="block text-sm font-semibold mb-1.5">Ulangi kata sandi</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="w-full min-h-11 rounded-xl border border-slate-300 px-4">
        </div>
    </div>
    @error('password')<p class="-mt-2 text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
    <button class="min-h-12 rounded-xl bg-blue-700 hover:bg-blue-800 text-white font-bold">Buat akun</button>
    <p class="text-center text-sm text-slate-600">Sudah punya akun? <a href="{{ route('login') }}" class="font-semibold text-blue-700">Masuk</a></p>
</form>
@endsection
