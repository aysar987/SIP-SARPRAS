<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\AppNotification;
use App\Models\Booking;
use App\Models\User;

/** F-07: notifikasi di dalam aplikasi (Decision Log 7: tanpa email) dan jejak aktivitas. */
class Notifier
{
    public static function send(User $user, string $title, ?string $body = null, ?Booking $booking = null): void
    {
        AppNotification::create([
            'user_id' => $user->id,
            'booking_id' => $booking?->id,
            'title' => $title,
            'body' => $body,
        ]);
    }

    public static function admins(string $title, ?string $body = null, ?Booking $booking = null): void
    {
        User::whereIn('role', [User::ADMIN, User::SUPER_ADMIN])->where('is_active', true)
            ->each(fn (User $u) => self::send($u, $title, $body, $booking));
    }

    public static function log(?Booking $booking, ?User $user, string $action, ?string $description = null): void
    {
        ActivityLog::create([
            'booking_id' => $booking?->id,
            'user_id' => $user?->id,
            'action' => $action,
            'description' => $description,
        ]);
    }
}
