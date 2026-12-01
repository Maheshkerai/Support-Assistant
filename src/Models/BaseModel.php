<?php

namespace MaheshKerai\SupportAssistant\Models;

use Illuminate\Database\Eloquent\Model;

abstract class BaseModel extends Model
{
    /**
     * Resolve the database connection configured for AI Support tables.
     */
    public static function configuredConnectionName(): ?string
    {
        $connection = config('ai-support.database.connection', 'mysql');

        if (!is_string($connection)) {
            return null;
        }

        $trimmed = trim($connection);

        return $trimmed !== '' ? $trimmed : null;
    }

    public function getConnectionName(): ?string
    {
        return $this->connection ?? static::configuredConnectionName();
    }
}
