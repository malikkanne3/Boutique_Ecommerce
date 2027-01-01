<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Relance des paniers abandonnés, toutes les heures (nécessite la tâche cron « php artisan schedule:run » ;
// sans cron, le site déclenche aussi la relance lui-même, au plus toutes les 30 minutes).
\Illuminate\Support\Facades\Schedule::command('shop:cart-reminders')->hourly()->withoutOverlapping();

// Analyse quotidienne des boutiques (nécessite la tâche planifiée « schedule:run »)
\Illuminate\Support\Facades\Schedule::call(fn () => \App\Models\User::where('role', 'vendeur')->get()->each(fn ($s) => \App\Services\Certification::watch($s)))->daily();
\Illuminate\Support\Facades\Schedule::call(fn () => \App\Services\AdminWatch::run())->everyTenMinutes();
