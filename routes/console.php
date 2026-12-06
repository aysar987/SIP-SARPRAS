<?php

use Illuminate\Support\Facades\Schedule;

// F-12: jalankan `php artisan schedule:work` (pengembangan) atau cron `schedule:run` tiap menit (produksi).
Schedule::command('bookings:expire')->everyFifteenMinutes()->withoutOverlapping();
