<?php

namespace Quendistudio\Monitoring\Console;

use Illuminate\Console\Command;
use Quendistudio\Monitoring\Classes\ErrorReporter;
use Quendistudio\Monitoring\Classes\ExceptionPayloadBuilder;
use Quendistudio\Monitoring\Models\Settings;

class TestWebhook extends Command
{
    /**
     * @var string
     */
    protected $name = 'monitoring:testwebhook';

    /**
     * @var string
     */
    protected $description = 'Envoie un payload de test vers le webhook configuré';

  /**
   * @return int
   */
    public function handle()
    {
        $url = trim((string) Settings::get('webhook_url', ''));
        $key = trim((string) Settings::get('webhook_secret', ''));

        if ($url === '' || $key === '') {
            $this->error('Configurez webhook_url et webhook_secret dans Réglages → Monitoring.');

            return 1;
        }

        $payload = app(ExceptionPayloadBuilder::class)->buildSample();
        $ok = app(ErrorReporter::class)->sendPayload($payload);

        if (!$ok) {
            $this->error('Echec de l envoi. Consultez storage/logs/system.log');

            return 1;
        }

        $this->info('Payload de test envoye vers le webhook.');
        $this->line('site_id: ' . ($payload['site_id'] ?? ''));

        return 0;
    }
}
