<?php

use App\Models\CompanySetting;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Schema;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

$cutoffTimezone = 'Asia/Jakarta';

try {
    if (Schema::hasTable('company_settings')) {
        $configuredTimezone = CompanySetting::query()->value('timezone');

        if (is_string($configuredTimezone) && $configuredTimezone !== '') {
            $cutoffTimezone = $configuredTimezone;
        }
    }
} catch (Throwable) {
    // Keep default timezone when bootstrapping before migrations or database connectivity.
}

Schedule::command('attendance:close-day')
    ->dailyAt('23:55')
    ->timezone($cutoffTimezone);
