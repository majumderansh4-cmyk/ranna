<?php

use App\Services\SubscriptionService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('ranna:generate-meals', function () {
    $created = app(SubscriptionService::class)->generateDueMeals();

    $this->info("Generated {$created} subscription meal(s).");
})->purpose('Generate any missing subscription meals for active subscriptions');

// Shared-hosting friendly: one cron entry runs `php artisan schedule:run` every minute.
Schedule::command('ranna:generate-meals')
    ->dailyAt('05:00')
    ->withoutOverlapping()
    ->name('ranna-generate-meals');
