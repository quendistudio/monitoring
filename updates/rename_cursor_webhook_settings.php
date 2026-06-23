<?php

namespace Quendistudio\Monitoring\Updates;

use Db;
use Winter\Storm\Database\Updates\Migration;

/**
 * Renames cursor_webhook_* settings keys to generic webhook_url / webhook_secret
 * in system_settings JSON for quendistudio_monitoring_settings.
 */
class RenameCursorWebhookSettings extends Migration
{
    protected $settingsRenames = [
        'cursor_webhook_url'     => 'webhook_url',
        'cursor_webhook_api_key' => 'webhook_secret',
    ];

    public function up()
    {
        $this->migrateSettings($this->settingsRenames);
    }

    public function down()
    {
        $this->migrateSettings(array_flip($this->settingsRenames));
    }

    protected function migrateSettings(array $renames): void
    {
        $row = Db::table('system_settings')
            ->where('item', 'quendistudio_monitoring_settings')
            ->first();

        if (!$row || empty($row->value)) {
            return;
        }

        $value = json_decode($row->value, true);

        if (!is_array($value)) {
            return;
        }

        $changed = false;

        foreach ($renames as $old => $new) {
            if (array_key_exists($old, $value)) {
                $value[$new] = $value[$old];
                unset($value[$old]);
                $changed = true;
            }
        }

        if ($changed) {
            Db::table('system_settings')
                ->where('item', 'quendistudio_monitoring_settings')
                ->update(['value' => json_encode($value)]);
        }
    }
}
