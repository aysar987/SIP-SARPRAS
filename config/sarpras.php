<?php

return [
    'minimum_advance_hours' => 6,
    'letter_max_kilobytes' => 2048,
    'asset_photo_max_kilobytes' => 2048,
    'return_photo_max_kilobytes' => 2048,
    'buffer_minutes' => 30,
    'slot_minutes' => 30, // jam mulai dan selesai pengajuan harus kelipatan ini (xx.00 / xx.30)
    'pickup_window_minutes' => 60,
    'max_alternatives' => 3,
    'pending_expiry_workdays' => 2,
    'login_max_attempts' => 5,
    'login_lock_minutes' => 15,
    'session_lifetime_minutes' => 30,
    'service_start_hour' => 7,
    'service_end_hour' => 21,
    'rate_limits' => [
        'login_per_minute' => 10,
        'booking_per_minute' => 5,
    ],
];
