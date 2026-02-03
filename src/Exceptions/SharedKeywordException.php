<?php

namespace Pstoute\KeywordsDatabase\Exceptions;

use Exception;

class SharedKeywordException extends Exception
{
    /**
     * Create a new exception for keyword not found.
     */
    public static function notFound(string $keyword): self
    {
        return new self("Keyword not found: {$keyword}");
    }

    /**
     * Create a new exception for invalid keyword.
     */
    public static function invalid(string $reason): self
    {
        return new self("Invalid keyword: {$reason}");
    }

    /**
     * Create a new exception for operation failures.
     */
    public static function operationFailed(string $operation, string $reason): self
    {
        return new self("Keyword operation [{$operation}] failed: {$reason}");
    }
}
