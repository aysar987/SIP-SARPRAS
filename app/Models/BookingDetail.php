<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingDetail extends Model
{
    public const CONDITION_LABELS = [
        'baik' => 'Baik',
        'rusak_ringan' => 'Rusak Ringan',
        'rusak_berat' => 'Rusak Berat',
        'hilang' => 'Hilang',
    ];

    protected $fillable = [
        'booking_id', 'asset_id', 'quantity', 'condition_out',
        'condition_in', 'note_in', 'photo_in_path',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public static function conditionLabel(?string $value): string
    {
        return $value ? (self::CONDITION_LABELS[$value] ?? $value) : '-';
    }
}
