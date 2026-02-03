<?php

namespace Pstoute\KeywordsDatabase\Console\Commands;

use Illuminate\Console\Command;

class MigrateCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'keywords-db:migrate
                            {--force : Force the operation to run in production}
                            {--pretend : Dump the SQL queries that would be run}
                            {--step : Run migrations one at a time}';

    /**
     * The console command description.
     */
    protected $description = 'Run the keywords database migrations';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $connection = config('laravel-keywords-database.connection', 'keywords_database');

        $this->info('Running keywords database migrations...');
        $this->line("Connection: {$connection}");

        // Check if connection is configured
        if (!$this->isConnectionConfigured($connection)) {
            $this->error('Keywords database is not configured.');
            $this->line('Please set the following environment variables:');
            $this->line('  - KEYWORDS_DB_HOST');
            $this->line('  - KEYWORDS_DB_DATABASE');
            $this->line('  - KEYWORDS_DB_USERNAME');
            $this->line('  - KEYWORDS_DB_PASSWORD');
            return self::FAILURE;
        }

        // Build migration path
        $path = $this->getMigrationPath();

        // Run migrations
        $this->call('migrate', [
            '--database' => $connection,
            '--path' => $path,
            '--force' => $this->option('force'),
            '--pretend' => $this->option('pretend'),
            '--step' => $this->option('step'),
        ]);

        $this->info('Keywords database migrations completed!');

        return self::SUCCESS;
    }

    /**
     * Check if the connection is properly configured.
     */
    protected function isConnectionConfigured(string $connection): bool
    {
        $host = config("database.connections.{$connection}.host");
        $database = config("database.connections.{$connection}.database");

        return !empty($host) && $host !== '127.0.0.1' && !empty($database);
    }

    /**
     * Get the migration path.
     */
    protected function getMigrationPath(): string
    {
        // Check if migrations were published
        $publishedPath = database_path('migrations/laravel-keywords-database');

        if (is_dir($publishedPath)) {
            return 'database/migrations/laravel-keywords-database';
        }

        // Use package migrations
        return __DIR__ . '/../../../database/migrations';
    }
}
