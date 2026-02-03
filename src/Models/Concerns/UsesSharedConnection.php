<?php

namespace Pstoute\KeywordsDatabase\Models\Concerns;

trait UsesSharedConnection
{
    /**
     * Get the database connection for the model.
     */
    public function getConnectionName(): ?string
    {
        return config('laravel-keywords-database.connection', 'keywords_database');
    }
}
