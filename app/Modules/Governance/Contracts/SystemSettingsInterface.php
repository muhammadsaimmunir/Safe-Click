<?php

namespace App\Modules\Governance\Contracts;

/**
 * Typed access contract for institution-level SafeClick configuration settings.
 */
interface SystemSettingsInterface
{
    public function get(string $key, mixed $default = null): mixed;

    public function set(string $key, mixed $value, string $type = 'string', ?int $updatedBy = null): void;
}
