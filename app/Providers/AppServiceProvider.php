<?php

namespace App\Providers;

use Illuminate\Database\Events\ConnectionEstablished;
use Illuminate\Support\Facades\Event;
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
        // Load sqlite-vec extension when SQLite connection is established
        Event::listen(ConnectionEstablished::class, function (ConnectionEstablished $event): void {
            if ($event->connection->getDriverName() === 'sqlite') {
                $this->loadSqliteVecExtension($event->connection);
            }
        });

        // Register event-driven pipeline for wildfire alert system
        Event::listen(
            \App\Events\CsvFileIngested::class,
            \App\Listeners\NormalizeIngestedEvents::class
        );

        Event::listen(
            \App\Events\EventsNormalized::class,
            \App\Listeners\GenerateVectorEmbeddings::class
        );

        Event::listen(
            \App\Events\VectorsGenerated::class,
            \App\Listeners\GenerateAlertsForNewEvents::class
        );

        Event::listen(
            \App\Events\AlertGenerated::class,
            \App\Listeners\SendAlertNotification::class
        );
    }

    /**
     * Load the sqlite-vec extension for vector operations.
     */
    protected function loadSqliteVecExtension($connection): void
    {
        try {
            // Attempt to load sqlite-vec extension
            // The extension file location may vary by system
            $possiblePaths = [
                '/opt/homebrew/lib/vec0',
                '/usr/local/lib/vec0',
                './vec0',
            ];

            foreach ($possiblePaths as $path) {
                try {
                    $connection->getPdo()->exec("SELECT load_extension('{$path}')");

                    return;
                } catch (\Exception $e) {
                    // Try next path
                    continue;
                }
            }

            // If no path worked, log a warning
            logger()->warning('sqlite-vec extension could not be loaded. Vector operations will not be available.');
        } catch (\Exception $e) {
            logger()->error('Error loading sqlite-vec extension: '.$e->getMessage());
        }
    }
}
