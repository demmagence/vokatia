<?php

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Penjadwalan Tugas
|--------------------------------------------------------------------------
|
| Jalankan `php artisan schedule:work` (development) atau pasang cron
| `* * * * * php artisan schedule:run` di server produksi.
|
*/

Schedule::command('attendance:mark-absent')->weekdays()->dailyAt('23:55');
