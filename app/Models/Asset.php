<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Asset extends Model
{
    public const PRASARANA = 'prasarana';
    public const SARANA = 'sarana';

    public const CONDITION_LABELS = [
        'baik' => 'Baik',
        'maintenance' => 'Maintenance',
        'rusak' => 'Rusak',
    ];

    protected $fillable = [
        'code', 'name', 'category_id', 'type', 'capacity', 'stock',
        'location', 'condition_status', 'description', 'photo_path',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function details(): HasMany
    {
        return $this->hasMany(BookingDetail::class);
    }

    public function isPrasarana(): bool
    {
        return $this->type === self::PRASARANA;
    }

    /** FR-04.2: hanya aset berkondisi Baik yang bisa dipilih. */
    public function isBorrowable(): bool
    {
        return $this->condition_status === 'baik';
    }

    public function conditionLabel(): string
    {
        return self::CONDITION_LABELS[$this->condition_status] ?? $this->condition_status;
    }
}
