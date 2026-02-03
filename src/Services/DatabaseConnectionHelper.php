<?php

namespace Pstoute\KeywordsDatabase\Services;

use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Pstoute\KeywordsDatabase\Exceptions\SharedDatabaseConnectionException;

class DatabaseConnectionHelper
{
    /**
     * Execute a callback with retry logic for database operations.
     *
     * @param Closure $callback The database operation to execute
     * @param string|null $connection The connection name (defaults to config value)
     * @param int|null $maxRetries Maximum number of retry attempts
     * @return mixed The result of the callback
     * @throws SharedDatabaseConnectionException
     */
    public static function executeWithRetry(
        Closure $callback,
        ?string $connection = null,
        ?int $maxRetries = null
    ): mixed {
        $connection = $connection ?? config('laravel-keywords-database.connection', 'keywords_database');
        $maxRetries = $maxRetries ?? config('laravel-keywords-database.retry.max_attempts', 3);
        $delayMs = config('laravel-keywords-database.retry.delay_ms', 100);
        $multiplier = config('laravel-keywords-database.retry.multiplier', 2);

        $lastException = null;
        $attempts = 0;

        while ($attempts < $maxRetries) {
            try {
                return $callback();
            } catch (\Illuminate\Database\QueryException $e) {
                $lastException = $e;
                $attempts++;

                // Check if it's a connection error worth retrying
                if (!self::isRetryableError($e)) {
                    throw $e;
                }

                Log::warning("Shared keywords database connection attempt {$attempts} failed", [
                    'connection' => $connection,
                    'error' => $e->getMessage(),
                    'will_retry' => $attempts < $maxRetries,
                ]);

                if ($attempts < $maxRetries) {
                    // Exponential backoff
                    $sleepMs = $delayMs * pow($multiplier, $attempts - 1);
                    usleep($sleepMs * 1000);

                    // Try to reconnect
                    try {
                        DB::connection($connection)->reconnect();
                    } catch (\Exception $reconnectException) {
                        // Ignore reconnect failures, the next attempt will try again
                    }
                }
            }
        }

        Log::error("Shared keywords database connection failed after {$maxRetries} attempts", [
            'connection' => $connection,
            'error' => $lastException?->getMessage(),
        ]);

        throw SharedDatabaseConnectionException::retriesExhausted($connection, $maxRetries);
    }

    /**
     * Check if the database connection is configured and working.
     */
    public static function isConfigured(?string $connection = null): bool
    {
        $connection = $connection ?? config('laravel-keywords-database.connection', 'keywords_database');

        $host = config("database.connections.{$connection}.host");
        $database = config("database.connections.{$connection}.database");
        $username = config("database.connections.{$connection}.username");

        // Check if basic config exists
        if (empty($host) || $host === '127.0.0.1' || empty($database) || empty($username)) {
            return false;
        }

        return true;
    }

    /**
     * Test the database connection.
     */
    public static function testConnection(?string $connection = null): bool
    {
        $connection = $connection ?? config('laravel-keywords-database.connection', 'keywords_database');

        if (!self::isConfigured($connection)) {
            return false;
        }

        try {
            DB::connection($connection)->getPdo();
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Get connection status information.
     */
    public static function getConnectionStatus(?string $connection = null): array
    {
        $connection = $connection ?? config('laravel-keywords-database.connection', 'keywords_database');

        $status = [
            'connection' => $connection,
            'configured' => self::isConfigured($connection),
            'connected' => false,
            'error' => null,
            'host' => config("database.connections.{$connection}.host"),
            'database' => config("database.connections.{$connection}.database"),
        ];

        if ($status['configured']) {
            try {
                DB::connection($connection)->getPdo();
                $status['connected'] = true;
            } catch (\Exception $e) {
                $status['error'] = $e->getMessage();
            }
        }

        return $status;
    }

    /**
     * Determine if an exception is retryable.
     */
    protected static function isRetryableError(\Exception $e): bool
    {
        $retryableMessages = [
            'server has gone away',
            'no connection',
            'Lost connection',
            'Connection refused',
            'Connection timed out',
            'Too many connections',
            'Temporary failure',
            'could not connect',
            'connection reset',
            'broken pipe',
            'SSL connection',
        ];

        $message = strtolower($e->getMessage());

        foreach ($retryableMessages as $retryable) {
            if (str_contains($message, strtolower($retryable))) {
                return true;
            }
        }

        return false;
    }
}
