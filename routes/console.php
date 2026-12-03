<?php

use App\Models\MatchSession;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('matches:sync-statuses', function () {
    $updated = MatchSession::syncStatuses();
    $this->info("Updated {$updated} match statuses.");
})->purpose('Synchronize match statuses with kick-off times');
