@extends('layouts.app')
@section('title', 'Ganti Kata Sandi')
@section('content')
<h1 class="text-3xl font-extrabold mb-6">Ganti Kata Sandi</h1>
<x-card class="max-w-lg">
    <form method="POST" action="{{ route('password.update') }}" class="flex flex-col gap-4" novalidate>
        @csrf
        @method('PUT')
        <x-input name="current_password" label="Kata sandi lama" type="password" required autocomplete="current-password" />
        <x-input name="password" label="Kata sandi baru" type="password" required autocomplete="new-password" hint="Minimal 8 karakter." />
        <x-input name="password_confirmation" label="Ulangi kata sandi baru" type="password" required autocomplete="new-password" />
        <div><x-button>Simpan kata sandi</x-button></div>
    </form>
</x-card>
@endsection
