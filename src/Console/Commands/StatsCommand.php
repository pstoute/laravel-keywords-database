<?php

namespace Pstoute\KeywordsDatabase\Console\Commands;

use Illuminate\Console\Command;
use Pstoute\KeywordsDatabase\Models\SharedKeyword;
use Pstoute\KeywordsDatabase\Models\KeywordLocationMetrics;
use Pstoute\KeywordsDatabase\Models\SerpResult;
use Pstoute\KeywordsDatabase\Models\SerpLocation;
use Pstoute\KeywordsDatabase\Models\KeywordResearchSession;
use Pstoute\KeywordsDatabase\Models\KeywordResearchResult;
use Pstoute\KeywordsDatabase\Services\DatabaseConnectionHelper;

class StatsCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'keywords-db:stats';

    /**
     * The console command description.
     */
    protected $description = 'Display statistics about the keywords database';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (!DatabaseConnectionHelper::testConnection()) {
            $this->error('Cannot connect to keywords database.');
            $this->line('Run `php artisan keywords-db:status` for more details.');
            return self::FAILURE;
        }

        $this->info('Keywords Database Statistics');
        $this->line('====================================');
        $this->newLine();

        try {
            $this->displayKeywordStats();
            $this->displayLocationStats();
            $this->displaySerpStats();
            $this->displayResearchStats();
        } catch (\Exception $e) {
            $this->error('Error fetching statistics: ' . $e->getMessage());
            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * Display keyword statistics.
     */
    protected function displayKeywordStats(): void
    {
        $this->info('Keywords:');

        $total = SharedKeyword::count();
        $withAnalysis = SharedKeyword::whereNotNull('analysis')->count();
        $needsAnalysis = SharedKeyword::needsAnalysis()->count();

        $this->table(
            ['Metric', 'Count'],
            [
                ['Total Keywords', number_format($total)],
                ['With Analysis', number_format($withAnalysis)],
                ['Needs Analysis', number_format($needsAnalysis)],
            ]
        );
        $this->newLine();
    }

    /**
     * Display location statistics.
     */
    protected function displayLocationStats(): void
    {
        $this->info('Locations:');

        $total = SerpLocation::count();
        $countries = SerpLocation::where('target_type', 'Country')->count();
        $active = SerpLocation::where('status', 'Active')->count();

        $this->table(
            ['Metric', 'Count'],
            [
                ['Total Locations', number_format($total)],
                ['Countries', number_format($countries)],
                ['Active', number_format($active)],
            ]
        );
        $this->newLine();
    }

    /**
     * Display SERP statistics.
     */
    protected function displaySerpStats(): void
    {
        $this->info('SERP Results:');

        $total = SerpResult::count();
        $pending = SerpResult::where('status', 'pending')->count();
        $completed = SerpResult::where('status', 'completed')->count();
        $expired = SerpResult::expired()->count();
        $fresh = SerpResult::fresh()->count();

        $this->table(
            ['Metric', 'Count'],
            [
                ['Total Results', number_format($total)],
                ['Pending', number_format($pending)],
                ['Completed', number_format($completed)],
                ['Expired', number_format($expired)],
                ['Fresh (< ' . config('laravel-keywords-database.freshness.serp_results_hours', 24) . 'h)', number_format($fresh)],
            ]
        );
        $this->newLine();
    }

    /**
     * Display research statistics.
     */
    protected function displayResearchStats(): void
    {
        $this->info('Keyword Research:');

        $totalSessions = KeywordResearchSession::count();
        $completedSessions = KeywordResearchSession::where('status', 'completed')->count();
        $totalResults = KeywordResearchResult::count();
        $freshSessions = KeywordResearchSession::fresh()->count();

        $this->table(
            ['Metric', 'Count'],
            [
                ['Total Sessions', number_format($totalSessions)],
                ['Completed Sessions', number_format($completedSessions)],
                ['Fresh Sessions', number_format($freshSessions)],
                ['Total Results', number_format($totalResults)],
            ]
        );
        $this->newLine();
    }
}
