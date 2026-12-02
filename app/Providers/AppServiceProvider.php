<?php

namespace App\Providers;

use App\Models\Barang;
use App\Observers\BarangObserver;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }
        Barang::observe(BarangObserver::class);

        Event::listen(CommandStarting::class, function (CommandStarting $event): void {
            $driver = config('database.connections.'.config('database.default').'.driver');
            if (in_array($event->command, ['migrate:fresh', 'db:wipe'], true)
                && $driver !== 'sqlite'
                && !env('ALLOW_DB_WIPE')) {
                throw new \RuntimeException("Diblokir: {$event->command} menghapus seluruh data. Backup dulu, lalu set ALLOW_DB_WIPE=1.");
            }
        });
    }
}

