<?php

namespace Pstoute\KeywordsDatabase\Exceptions;

use Exception;

class SharedDatabaseConnectionException extends Exception
{
    /**
     * Create a new exception for connection failures.
     */
    public static function connectionFailed(string $connection, string $reason): self
    {
        return new self(
            "Failed to connect to keywords database [{$connection}]: {$reason}"
        );
    }

    /**
     * Create a new exception for retry exhaustion.
     */
    public static function retriesExhausted(string $connection, int $attempts): self
    {
        return new self(
            "Connection to [{$connection}] failed after {$attempts} attempts"
        );
    }

    /**
     * Create a new exception for missing configuration.
     */
    public static function notConfigured(): self
    {
        return new self(
            'Keywords database is not configured. Please set KEYWORDS_DB_HOST and other required environment variables.'
        );
    }
}
