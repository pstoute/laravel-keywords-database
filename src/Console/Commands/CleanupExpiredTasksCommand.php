<?php

namespace Pstoute\KeywordsDatabase\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Pstoute\KeywordsDatabase\Models\SerpResult;
use Pstoute\KeywordsDatabase\Services\DatabaseConnectionHelper;

class CleanupExpiredTasksCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'keywords-db:cleanup-expired
                            {--hours=48 : Mark tasks older than this many hours as expired}
                            {--dry-run : Show what would be cleaned up without making changes}';

    /**
     * The console command description.
     */
    protected $description = 'Clean up expired/stale pending SERP tasks that will never complete';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (!DatabaseConnectionHelper::testConnection()) {
            $this->error('Cannot connect to keywords database.');
            return self::FAILURE;
        }

        $hours = (int) $this->option('hours');
        $dryRun = $this->option('dry-run');
        $cutoffDate = now()->subHours($hours);

        $this->info("Looking for pending SERP tasks older than {$hours} hours...");
        $this->info("Cutoff date: {$cutoffDate->toDateTimeString()}");

        if ($dryRun) {
            $this->warn('DRY RUN MODE - No changes will be made');
        }

        try {
            $expiredTasks = DatabaseConnectionHelper::executeWithRetry(
                fn() => SerpResult::where('status', 'pending')
                    ->whereNotNull('dataforseo_task_id')
                    ->where('created_at', '<', $cutoffDate)
                    ->get()
            );

            $count = $expiredTasks->count();

            if ($count === 0) {
                $this->info('No expired pending tasks found.');
                return self::SUCCESS;
            }

            $this->info("Found {$count} expired pending tasks:");

            // Group by age for reporting
            $byAge = $expiredTasks->groupBy(function ($task) {
                $days = $task->created_at->diffInDays(now());
                if ($days < 1) return '< 1 day';
                if ($days < 7) return '1-7 days';
                if ($days < 14) return '1-2 weeks';
                return '> 2 weeks';
            });

            $this->newLine();
            $this->info('Age distribution:');
            foreach ($byAge as $age => $tasks) {
                $this->line("  {$age}: {$tasks->count()} tasks");
            }

            // Show sample task IDs
            $this->newLine();
            $this->info('Sample task IDs (first 10):');
            foreach ($expiredTasks->take(10) as $task) {
                $this->line("  - {$task->dataforseo_task_id} (created: {$task->created_at->toDateTimeString()})");
            }

            if ($dryRun) {
                $this->newLine();
                $this->warn("DRY RUN: Would mark {$count} tasks as 'expired'");
                return self::SUCCESS;
            }

            // Non-interactive mode: just process
            if (!$this->input->isInteractive()) {
                return $this->processExpiredTasks($expiredTasks, $hours, $cutoffDate);
            }

            // Interactive mode: confirm before proceeding
            if (!$this->confirm("Mark {$count} tasks as 'expired'?")) {
                $this->info('Cancelled.');
                return self::SUCCESS;
            }

            return $this->processExpiredTasks($expiredTasks, $hours, $cutoffDate);

        } catch (\Exception $e) {
            $this->error('Failed to query expired tasks: ' . $e->getMessage());
            Log::error('keywords-db:cleanup-expired failed', [
                'error' => $e->getMessage(),
                'exception_class' => get_class($e),
            ]);
            return self::FAILURE;
        }
    }

    /**
     * Process the expired tasks.
     */
    protected function processExpiredTasks($expiredTasks, int $hours, $cutoffDate): int
    {
        $this->newLine();
        $this->info('Marking tasks as expired...');

        $markedExpired = 0;

        foreach ($expiredTasks as $task) {
            try {
                DatabaseConnectionHelper::executeWithRetry(
                    fn() => $task->update([
                        'status' => 'expired',
                        'results' => null,
                    ])
                );
                $markedExpired++;
            } catch (\Exception $e) {
                $this->error("Failed to update task {$task->id}: {$e->getMessage()}");
                Log::error('Failed to mark SERP task as expired', [
                    'serp_result_id' => $task->id,
                    'task_id' => $task->dataforseo_task_id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->newLine();
        $this->info("Cleanup complete:");
        $this->line("  - SerpResults marked as expired: {$markedExpired}");

        Log::info('Cleaned up expired SERP tasks', [
            'total_expired' => $markedExpired,
            'cutoff_hours' => $hours,
            'cutoff_date' => $cutoffDate->toDateTimeString(),
        ]);

        return self::SUCCESS;
    }
}
