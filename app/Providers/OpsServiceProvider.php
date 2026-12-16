<?php

namespace App\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;

class OpsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // N+1 detection: outside production only log it, never break a page.
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::handleLazyLoadingViolationUsing(function (Model $model, string $relation): void {
            Log::warning('Lazy loading detected', ['model' => $model::class, 'relation' => $relation]);
        });

        // mysqldump location on shared hosting (read from config, so config:cache is safe).
        config(['database.connections.mysql.dump.dump_binary_path' => config('backup.mysqldump_path')]);

        // Backups run from the same cron entry as the rest of the scheduler.
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command('backup:clean')->dailyAt('01:30');
            $schedule->command('backup:run')->dailyAt('02:00');
            $schedule->command('backup:monitor')->dailyAt('03:00');
        });
    }
}