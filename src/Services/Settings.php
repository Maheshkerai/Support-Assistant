<?php

namespace MaheshKerai\SupportAssistant\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use MaheshKerai\SupportAssistant\Models\BaseModel;

class Settings
{
    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->table()->where('key', $key)->value('value');
        if ($value === null) return $default;
        $decoded = json_decode($value, true);
        return json_last_error() === JSON_ERROR_NONE ? $decoded : $value;
    }

    public function put(string $key, mixed $value): void
    {
        $encoded = is_string($value)
            ? $value
            : json_encode($value, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

        $this->table()->updateOrInsert(
            ['key' => $key],
            ['value' => $encoded !== false ? $encoded : 'null', 'updated_at' => now(), 'created_at' => now()]
        );
    }

    public function forget(string $key): void
    {
        $this->table()->where('key', $key)->delete();
    }

    private function table(): Builder
    {
        $connection = BaseModel::configuredConnectionName();

        return ($connection !== null ? DB::connection($connection) : DB::connection())
            ->table('ai_support_settings');
    }
}
