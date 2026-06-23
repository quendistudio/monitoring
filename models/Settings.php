<?php

namespace Quendistudio\Monitoring\Models;

use Lang;
use Model;
use Quendistudio\Monitoring\Classes\LogTailReader;
use Quendistudio\Monitoring\Classes\WebhookUrlValidator;
use Winter\Storm\Exception\ValidationException;

class Settings extends Model
{
    public $implement = ['System.Behaviors.SettingsModel'];

    public $settingsCode = 'quendistudio_monitoring_settings';

    public $settingsFields = 'fields.yaml';

    public function beforeValidate()
    {
        $url = trim((string) ($this->webhook_url ?? ''));

        if ($url !== '' && !WebhookUrlValidator::isAllowed($url)) {
            throw new ValidationException([
                'webhook_url' => Lang::get('quendistudio.monitoring::lang.validation.webhook_url'),
            ]);
        }

        $logFile = trim((string) ($this->log_file ?? ''));

        if ($logFile !== '' && !LogTailReader::isAllowedLogPath($logFile)) {
            throw new ValidationException([
                'log_file' => Lang::get('quendistudio.monitoring::lang.validation.log_file'),
            ]);
        }
    }
}
