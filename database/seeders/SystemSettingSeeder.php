<?php

namespace Database\Seeders;

use App\Modules\Governance\Contracts\SystemSettingsInterface;
use Illuminate\Database\Seeder;

/**
 * Seeds safe baseline institutional defaults (SRS §5 & §4 NFR-07).
 */
class SystemSettingSeeder extends Seeder
{
    public function run(SystemSettingsInterface $settings): void
    {
        $defaults = [
            ['institution_name', 'SafeClick Academic Institution', 'string'],
            ['display_timezone', 'UTC', 'string'],
            ['academic_term', 'Fall 2025', 'string'],
            ['default_pass_threshold_percent', '50', 'int'],
            ['default_attempt_limit', '1', 'int'],
            ['default_negative_marking_enabled', false, 'bool'],
            ['default_release_mode', 'manual', 'string'],
            ['secure_mode_default', true, 'bool'],
            ['interruption_countdown_seconds', '10', 'int'],
            ['interruption_flag_threshold', '3', 'int'],
            ['activity_log_retention_days', '365', 'int'],
            ['audit_log_retention_days', '730', 'int'],
        ];

        foreach ($defaults as [$key, $value, $type]) {
            if ($settings->get($key) === null) {
                $settings->set($key, $value, $type);
            }
        }
    }
}
