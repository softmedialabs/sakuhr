<?php

use App\Models\CompanySetting;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Schema;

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
