@if (session('success'))
    <div role="status" class="mb-5 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('success') }}</div>
@endif
@if (session('error'))
    <div role="alert" class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
@endif
@foreach ((array) session('reminders', []) as $reminder)
    <div role="status" class="mb-5 rounded-xl bg-blue-50 px-4 py-3 text-sm text-blue-900">{{ $reminder }}</div>
@endforeach
@if ($errors->any())
    <div role="alert" class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
        <strong>{{ $errors->count() }} isian perlu diperbaiki.</strong> Isian lain tetap tersimpan.
    </div>
@endif
