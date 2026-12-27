<?php

use App\Services\GoogleSheet;
use App\Services\SheetException;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Sends new sales and stock to the owner's Google Sheet. The Windows app runs this every minute;
// a website needs Laravel's scheduler (php artisan schedule:run) set up once in cron.
Artisan::command('sheet:sync', function (GoogleSheet $sheet) {
    try {
        $this->info($sheet->sync().' changes sent.');

        return 0;
    } catch (SheetException $e) {
        $this->error($e->getMessage());

        return 1;
    }
})->purpose('Send new sales and stock to the Google Sheet');

Schedule::command('sheet:sync')->everyMinute()->withoutOverlapping();
