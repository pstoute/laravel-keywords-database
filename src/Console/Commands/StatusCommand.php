<?php

namespace Pstoute\KeywordsDatabase\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Pstoute\KeywordsDatabase\Services\DatabaseConnectionHelper;

class StatusCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'keywords-db:status';

    /**
     * The console command description.
     */
    protected $description = 'Check the status of the keywords database connection';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Keywords Database Status');
        $this->line('================================');
        $this->newLine();

        $status = DatabaseConnectionHelper::getConnectionStatus();

        // Connection info
        $this->line('Connection Configuration:');
        $this->table(
            ['Setting', 'Value'],
            [
                ['Connection Name', $status['connection']],
                ['Host', $status['host'] ?? 'Not set'],
                ['Database', $status['database'] ?? 'Not set'],
                ['Configured', $status['configured'] ? '<fg=green>Yes</>' : '<fg=red>No</>'],
                ['Connected', $status['connected'] ? '<fg=green>Yes</>' : '<fg=red>No</>'],
            ]
        );

        if ($status['error']) {
            $this->newLine();
            $this->error('Connection Error: ' . $status['error']);
        }

        if (!$status['configured']) {
            $this->newLine();
            $this->warn('The keywords database is not configured.');
            $this->line('Please set the following environment variables:');
            $this->line('  KEYWORDS_DB_HOST=your-database-host');
            $this->line('  KEYWORDS_DB_DATABASE=keywords_database');
            $this->line('  KEYWORDS_DB_USERNAME=your-username');
            $this->line('  KEYWORDS_DB_PASSWORD=your-password');
            return self::FAILURE;
        }

        if (!$status['connected']) {
            return self::FAILURE;
        }

        // Check tables
        $this->newLine();
        $this->info('Table Status:');

        $tables = $this->getExpectedTables();
        $tableData = [];

        foreach ($tables as $table) {
            $exists = $this->tableExists($status['connection'], $table);
            $count = $exists ? $this->getTableCount($status['connection'], $table) : null;

            $tableData[] = [
                $table,
                $exists ? '<fg=green>Exists</>' : '<fg=red>Missing</>',
                $count !== null ? number_format($count) : '-',
            ];
        }

        $this->table(['Table', 'Status', 'Records'], $tableData);

        return self::SUCCESS;
    }

    /**
     * Get list of expected tables.
     */
    protected function getExpectedTables(): array
    {
        return [
            'keywords',
            'keyword_histories',
            'serp_google_locations',
            'serp_google_countries',
            'serp_google_domains',
            'serp_google_languages',
            'serp_results',
            'keyword_location_metrics',
            'keyword_research_sessions',
            'keyword_research_results',
        ];
    }

    /**
     * Check if a table exists.
     */
    protected function tableExists(string $connection, string $table): bool
    {
        try {
            return DB::connection($connection)
                ->getSchemaBuilder()
                ->hasTable($table);
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Get table record count.
     */
    protected function getTableCount(string $connection, string $table): ?int
    {
        try {
            return DB::connection($connection)->table($table)->count();
        } catch (\Exception $e) {
            return null;
        }
    }
}
