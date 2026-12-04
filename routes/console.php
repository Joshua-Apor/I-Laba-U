<?php

use Illuminate\Support\Facades\Schedule;

/*
 * The starter app's sample inspire command is not used by this system:
 *
 * Artisan::command('inspire', function () {
 *     $this->comment(Inspiring::quote());
 * })->purpose('Display an inspiring quote');
 */
Schedule::command('orders:accrue-storage-fees')
    ->hourly()
    ->withoutOverlapping(120);