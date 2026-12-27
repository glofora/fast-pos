<?php

namespace App\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

final class DemoDatabase
{
    public const TTL = 1800;

    public function path(string $id): string
    {
        abort_unless(preg_match('/\A[a-f0-9]{32}\z/', $id), 403);

        return storage_path("framework/fastpos-demo/$id.sqlite");
    }

    public function create(): string
    {
        $id = bin2hex(random_bytes(16));
        $path = $this->path($id);
        File::ensureDirectoryExists(dirname($path), 0700);
        $active = 0;
        foreach (glob(dirname($path).'/*.sqlite') as $file) {
            if (filemtime($file) < time() - self::TTL) {
                File::delete($file);
            } else {
                $active++;
            }
        }
        abort_if($active >= 100, 503, 'All demo stores are busy. Please try again later.');
        fclose(fopen($path, 'x'));

        try {
            $this->run($id, function () {
                // Only initialize the newly created, empty SQLite file.
                throw_unless(Schema::getConnection() === DB::connection('demo'));
                foreach (glob(database_path('migrations/*.php')) as $migration) {
                    (require $migration)->up();
                }
                app()->call([app(TrainingStore::class), 'create']);
            });
        } catch (\Throwable $e) {
            File::delete($path);
            throw $e;
        }

        return $id;
    }

    public function run(string $id, callable $callback)
    {
        config(['database.connections.demo' => [
            'driver' => 'sqlite', 'database' => $this->path($id),
            'foreign_key_constraints' => true, 'busy_timeout' => 5000,
        ]]);
        DB::purge('demo');
        try {
            return DB::usingConnection('demo', $callback);
        } finally {
            Auth::forgetGuards();
            DB::purge('demo');
        }
    }
}
