@extends('layouts.guest')
@section('title', 'Masuk')
@section('content')
<form method="POST" action="{{ route('login.attempt') }}" class="flex flex-col gap-5">
    @csrf
    <div>
        <h1 class="text-3xl font-extrabold">Masuk</h1>
        <p class="mt-1 text-slate-600">Gunakan NIM/NIP atau email kampus.</p>
    </div>
    @if (session('login_error'))
        <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('login_error') }}</div>
    @endif
    @if (session('success'))
        <div role="status" class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('success') }}</div>
    @endif
    <div>
        <label for="login" class="block text-sm font-semibold mb-1.5">NIM/NIP atau email</label>
        <input id="login" name="login" value="{{ old('login') }}" autofocus autocomplete="username" class="w-full min-h-12 rounded-xl border border-slate-300 px-4">
        @error('login')<p class="mt-1 text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="password" class="block text-sm font-semibold mb-1.5">Kata sandi</label>
        <input id="password" name="password" type="password" autocomplete="current-password" class="w-full min-h-12 rounded-xl border border-slate-300 px-4">
        @error('password')<p class="mt-1 text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
    </div>
    <label class="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" name="remember" class="w-4 h-4"> Ingat saya</label>
    <button class="min-h-12 rounded-xl bg-blue-700 hover:bg-blue-800 text-white font-bold">Masuk</button>
    <p class="text-center text-sm text-slate-600">Belum punya akun? <a href="{{ route('register') }}" class="font-semibold text-blue-700">Daftar sebagai peminjam</a></p>
</form>
@endsection
