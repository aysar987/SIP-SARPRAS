<?php

namespace App\Http\Requests;

use Carbon\Carbon;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/** F-04 validasi kolom (FR-04.3 s.d. FR-04.7). Pesan per kolom dalam bahasa Indonesia. */
class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isPeminjam() ?? false;
    }

    public function rules(): array
    {
        $hasPendingLetter = $this->session()->has('pending_letter');

        return [
            'activity_name' => ['required', 'string', 'max:100'],
            'start_at' => ['bail', 'required', 'date', $this->onSlot('mulai'), 'after_or_equal:' . now()->addHours(config('sarpras.minimum_advance_hours'))->format('Y-m-d H:i')],
            'end_at' => ['bail', 'required', 'date', $this->onSlot('selesai'), 'after:start_at'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.asset_id' => ['required', 'integer', 'distinct', 'exists:assets,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000'],
            'letter' => [$hasPendingLetter ? 'nullable' : 'required', 'file', 'mimes:pdf', 'max:' . config('sarpras.letter_max_kilobytes')],
        ];
    }

    /** Jam harus tepat di kelipatan slot (config sarpras.slot_minutes), misalnya 13.00 atau 13.30. */
    protected function onSlot(string $label): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($label) {
            $slot = (int) config('sarpras.slot_minutes');
            $time = Carbon::parse($value);
            if ($time->second !== 0 || ($time->hour * 60 + $time->minute) % $slot !== 0) {
                $fail("Jam {$label} harus kelipatan {$slot} menit, misalnya 13.00 atau " . sprintf('13.%02d', $slot % 60) . '.');
            }
        };
    }

    public function messages(): array
    {
        return [
            'activity_name.required' => 'Nama kegiatan wajib diisi.',
            'activity_name.max' => 'Nama kegiatan maksimal 100 karakter.',
            'start_at.required' => 'Waktu mulai wajib diisi.',
            'start_at.after_or_equal' => 'Waktu mulai minimal ' . config('sarpras.minimum_advance_hours') . ' jam dari sekarang.',
            'end_at.required' => 'Waktu selesai wajib diisi.',
            'end_at.after' => 'Jam selesai harus lebih akhir dari jam mulai.',
            'items.required' => 'Pilih minimal satu aset.',
            'items.*.asset_id.distinct' => 'Aset yang sama dipilih lebih dari sekali.',
            'items.*.quantity.min' => 'Jumlah minimal 1.',
            'letter.required' => 'Surat pengantar wajib diunggah.',
            'letter.mimes' => 'Surat harus berformat PDF, maksimal ' . (config('sarpras.letter_max_kilobytes') / 1024) . ' MB.',
            'letter.max' => 'Surat harus berformat PDF, maksimal ' . (config('sarpras.letter_max_kilobytes') / 1024) . ' MB.',
        ];
    }
}
