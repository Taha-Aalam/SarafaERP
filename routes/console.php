<?php

use App\Services\LiveMetalRateService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('rates:sync {--city= : City for live Indian retail gold rates (defaults to Setting default_rate_city, else national)} {--branch= : Optional branch ID to update}', function () {
    $this->info('Fetching live Indian domestic bullion market prices...');

    try {
        $city = (string) ($this->option('city') ?: '');
        $branchId = $this->option('branch') ?: null;

        $result = LiveMetalRateService::sync($city, $branchId);

        if ($result['skipped'] ?? false) {
            $this->warn('Sync skipped: another sync is already running.');

            return 0;
        }

        $this->info("Successfully published live rates for {$result['city']} ({$result['source']}):");
        $this->line(" - 24K Gold: Rs {$result['gold_24k']}/g");
        $this->line(" - 22K Gold: Rs {$result['gold_22k']}/g");
        $this->line(" - Silver 999: Rs {$result['silver_999']}/g");

        return 0;
    } catch (Throwable $e) {
        $this->error('Failed to sync live rates: '.$e->getMessage());

        return 1;
    }
})->purpose('Fetch and update live metal rates from bullion market feed');

// Sync every 30 minutes from 08:30 to 23:00 IST (includes a pre-open run at
// 08:30). Without overlapping runs; LiveMetalRateService also takes a cache
// lock so manual runs cannot race the scheduler.
Schedule::command('rates:sync')
    ->everyThirtyMinutes()
    ->between('08:30', '23:00')
    ->timezone('Asia/Kolkata')
    ->withoutOverlapping();
