<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Database\Events\ConnectionEstablished;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;

/**
 * SqliteVecServiceProvider
 *
 * Loads the sqlite-vec extension for vector similarity search operations.
 */
class SqliteVecServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Load sqlite-vec extension when SQLite connection is established
        Event::listen(ConnectionEstablished::class, function ($event) {
            if ($event->connection->getDriverName() === 'sqlite') {
                $this->loadSqliteVecExtension($event->connection);
            }
        });

        // Also load immediately for the default connection if it's SQLite
        if (config('database.default') === 'sqlite') {
            $this->loadSqliteVecExtension(DB::connection());
        }
    }

    /**
     * Load the sqlite-vec extension into the SQLite connection.
     */
    protected function loadSqliteVecExtension($connection): void
    {
        $extensionPath = database_path('extensions/vec0.dylib');

        if (! file_exists($extensionPath)) {
            Log::warning('sqlite-vec extension could not be loaded. Vector operations will not be available.', [
                'path' => $extensionPath,
            ]);

            return;
        }

        try {
            $pdo = $connection->getPdo();

            // Enable extension loading (required for security reasons)
            $pdo->setAttribute(\PDO::SQLITE_ATTR_OPEN_FLAGS, \PDO::SQLITE_OPEN_READWRITE | \PDO::SQLITE_OPEN_CREATE);

            // Use sqliteLoadExtension method if available
            if (method_exists($pdo, 'sqliteLoadExtension')) {
                $pdo->sqliteLoadExtension($extensionPath);
            } else {
                // Fallback to SQL query
                $pdo->exec("SELECT load_extension('{$extensionPath}')");
            }

            Log::info('sqlite-vec extension loaded successfully', [
                'path' => $extensionPath,
            ]);
        } catch (\Exception $e) {
            Log::warning('sqlite-vec extension could not be loaded. Vector operations will not be available.', [
                'path' => $extensionPath,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
