<?php

namespace App\Modules\Governance\Services;

use App\Modules\Governance\Contracts\SystemSettingsInterface;
use App\Modules\Governance\Models\SystemSetting;
use App\Modules\Shared\Contracts\ServerClockInterface;

/**
 * Database-backed institutional settings service with safe type casting.
 */
final class SystemSettingsService implements SystemSettingsInterface
{
    public function __construct(
        private readonly ServerClockInterface $clock,
    ) {}

    public function get(string $key, mixed $default = null): mixed
    {
        $record = SystemSetting::query()->find($key);

        if ($record === null) {
            return $default;
        }

        return match ($record->value_type) {
            'int' => (int) $record->setting_value,
            'bool' => filter_var($record->setting_value, FILTER_VALIDATE_BOOLEAN),
            'json' => json_decode((string) $record->setting_value, true) ?? $default,
            default => $record->setting_value,
        };
    }

    public function set(string $key, mixed $value, string $type = 'string', ?int $updatedBy = null): void
    {
        $serialized = match ($type) {
            'bool' => $value ? '1' : '0',
            'json' => json_encode($value, JSON_THROW_ON_ERROR),
            default => (string) $value,
        };

        SystemSetting::query()->updateOrCreate(
            ['setting_key' => $key],
            [
                'setting_value' => $serialized,
                'value_type' => $type,
                'updated_by' => $updatedBy,
                'updated_at' => $this->clock->nowUtc()->format('Y-m-d H:i:s'),
            ]
        );
    }
}
