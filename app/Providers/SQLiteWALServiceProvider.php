<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\DB;

class SQLiteWALServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Apply WAL mode only when using SQLite driver
        if (config('database.default') === 'sqlite') {
            // WAL allows concurrent readers + one writer; eliminates "database is locked" errors
            DB::statement('PRAGMA journal_mode=WAL;');
            // Retry for up to 5s when the DB is locked by another process/request
            DB::statement('PRAGMA busy_timeout=5000;');
            // NORMAL is safe with WAL and much faster than FULL
            DB::statement('PRAGMA synchronous=NORMAL;');
        }
    }
}
