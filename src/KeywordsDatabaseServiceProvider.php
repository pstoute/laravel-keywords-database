<?php

namespace Pstoute\KeywordsDatabase;

use Illuminate\Support\ServiceProvider;
use Pstoute\KeywordsDatabase\Console\Commands\MigrateCommand;
use Pstoute\KeywordsDatabase\Console\Commands\StatusCommand;
use Pstoute\KeywordsDatabase\Console\Commands\StatsCommand;
use Pstoute\KeywordsDatabase\Console\Commands\CleanupExpiredTasksCommand;
use Pstoute\KeywordsDatabase\Services\SharedKeywordService;
use Pstoute\KeywordsDatabase\Services\DatabaseConnectionHelper;

class KeywordsDatabaseServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Merge package config
        $this->mergeConfigFrom(
            __DIR__ . '/../config/laravel-keywords-database.php',
            'laravel-keywords-database'
        );

        // Register the database connection
        $this->registerDatabaseConnection();

        // Register services as singletons
        $this->app->singleton(SharedKeywordService::class, function ($app) {
            return new SharedKeywordService();
        });

        $this->app->singleton(DatabaseConnectionHelper::class, function ($app) {
            return new DatabaseConnectionHelper();
        });

        // Register facade accessor
        $this->app->bind('laravel-keywords-database', function ($app) {
            return $app->make(SharedKeywordService::class);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Publish configuration
        $this->publishes([
            __DIR__ . '/../config/laravel-keywords-database.php' => config_path('laravel-keywords-database.php'),
        ], 'laravel-keywords-database-config');

        // Publish migrations
        $this->publishes([
            __DIR__ . '/../database/migrations' => database_path('migrations/laravel-keywords-database'),
        ], 'laravel-keywords-database-migrations');

        // Register commands
        if ($this->app->runningInConsole()) {
            $this->commands([
                MigrateCommand::class,
                StatusCommand::class,
                StatsCommand::class,
                CleanupExpiredTasksCommand::class,
            ]);
        }
    }

    /**
     * Register the shared keywords database connection.
     */
    protected function registerDatabaseConnection(): void
    {
        $this->app->booted(function () {
            $config = $this->app['config'];
            $connectionName = $config->get('laravel-keywords-database.connection', 'keywords_database');

            // Only register if connection doesn't already exist
            if (!$config->has("database.connections.{$connectionName}")) {
                $dbConfig = $config->get('laravel-keywords-database.database', []);

                $config->set("database.connections.{$connectionName}", [
                    'driver' => $dbConfig['driver'] ?? 'pgsql',
                    'host' => $dbConfig['host'] ?? '127.0.0.1',
                    'port' => $dbConfig['port'] ?? 5432,
                    'database' => $dbConfig['database'] ?? 'keywords_database',
                    'username' => $dbConfig['username'] ?? '',
                    'password' => $dbConfig['password'] ?? '',
                    'charset' => $dbConfig['charset'] ?? 'utf8',
                    'prefix' => $dbConfig['prefix'] ?? '',
                    'prefix_indexes' => $dbConfig['prefix_indexes'] ?? true,
                    'search_path' => $dbConfig['search_path'] ?? 'public',
                    'sslmode' => $dbConfig['sslmode'] ?? 'prefer',
                ]);
            }
        });
    }

    /**
     * Get the services provided by the provider.
     *
     * @return array<int, string>
     */
    public function provides(): array
    {
        return [
            SharedKeywordService::class,
            DatabaseConnectionHelper::class,
            'laravel-keywords-database',
        ];
    }
}
