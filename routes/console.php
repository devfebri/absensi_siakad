<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('hadir:perbarui-sesi')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('hadir:perbarui-sesi --kemarin')->dailyAt('00:10');
Schedule::command('hadir:sinkron-absensi')->everyTenMinutes()->withoutOverlapping();
Schedule::command('hadir:sinkron-absensi --kemarin')->dailyAt('00:20');
