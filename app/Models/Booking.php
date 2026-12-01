<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    public const PENDING = 'pending';
    public const APPROVED = 'approved';
    public const REJECTED = 'rejected';
    public const ONGOING = 'ongoing';
    public const COMPLETED = 'completed';
    public const CANCELLED = 'cancelled';
    public const EXPIRED = 'expired';

    /** Status yang mengunci slot aset (Decision Log 3 dan 13). */
    public const ACTIVE = [self::PENDING, self::APPROVED, self::ONGOING];

    /** Status yang boleh mengunduh bukti (FR-09.1). */
    public const PROOF_ALLOWED = [self::APPROVED, self::ONGOING, self::COMPLETED];

    public const LABELS = [
        self::PENDING => 'Pending',
        self::APPROVED => 'Approved',
        self::REJECTED => 'Rejected',
        self::ONGOING => 'Ongoing',
        self::COMPLETED => 'Completed',
        self::CANCELLED => 'Cancelled',
        self::EXPIRED => 'Expired',
    ];

    /** Kelas warna lencana status, sesuai panduan visual hi-fi. */
    public const BADGE = [
        self::PENDING => 'bg-amber-100 text-amber-800',
        self::APPROVED => 'bg-blue-100 text-blue-800',
        self::REJECTED => 'bg-red-100 text-red-800',
        self::ONGOING => 'bg-violet-100 text-violet-800',
        self::COMPLETED => 'bg-green-100 text-green-800',
        self::CANCELLED => 'bg-slate-100 text-slate-600',
        self::EXPIRED => 'bg-slate-100 text-slate-600',
    ];

    protected $fillable = [
        'code', 'user_id', 'activity_name', 'start_at', 'end_at', 'letter_path', 'status',
        'reject_reason', 'approved_by', 'approved_at', 'picked_up_at', 'picked_up_by',
        'returned_at', 'returned_by', 'is_late',
    ];

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'approved_at' => 'datetime',
            'picked_up_at' => 'datetime',
            'returned_at' => 'datetime',
            'is_late' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function details(): HasMany
    {
        return $this->hasMany(BookingDetail::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(ActivityLog::class)->latest();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', self::ACTIVE);
    }

    public function statusLabel(): string
    {
        return self::LABELS[$this->status] ?? $this->status;
    }

    public function badgeClass(): string
    {
        return self::BADGE[$this->status] ?? 'bg-slate-100 text-slate-600';
    }

    public function canDownloadProof(): bool
    {
        return in_array($this->status, self::PROOF_ALLOWED, true);
    }

    /** Kode booking unik: SRP-YYMM-NNNN. Dipanggil di dalam transaksi. */
    public static function generateCode(): string
    {
        $prefix = 'SRP-' . now()->format('ym') . '-';
        $last = static::where('code', 'like', $prefix . '%')->orderByDesc('code')->value('code');
        $next = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
