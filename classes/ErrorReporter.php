<?php

namespace Quendistudio\Monitoring\Classes;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Lang;
use Quendistudio\Monitoring\Models\Settings;
use Throwable;

class ErrorReporter
{
    public function report(Throwable $throwable): void
    {
        if (!Settings::get('enabled', false)) {
            return;
        }

        if (app()->runningInConsole() && !Settings::get('report_console', false)) {
            return;
        }

        $webhookUrl = trim((string) Settings::get('webhook_url', ''));
        $apiKey = trim((string) Settings::get('webhook_secret', ''));

        if ($webhookUrl === '' || $apiKey === '' || !WebhookUrlValidator::isAllowed($webhookUrl)) {
            return;
        }

        $hash = $this->fingerprint($throwable);
        $dedupeMinutes = max(1, (int) Settings::get('dedupe_minutes', 15));
        $cacheKey = 'quendistudio_monitoring_dedupe_' . $hash;

        if (Cache::has($cacheKey)) {
            return;
        }

        $payload = app(ExceptionPayloadBuilder::class)->build($throwable);

        app()->terminating(function () use ($webhookUrl, $apiKey, $payload, $hash, $dedupeMinutes, $cacheKey) {
            if ($this->sendWebhook($webhookUrl, $apiKey, $payload, $hash)) {
                Cache::put($cacheKey, true, now()->addMinutes($dedupeMinutes));
            }
        });
    }

    /**
     * Sends a JSON payload (manual tests or artisan command).
     */
    public function sendPayload(array $payload): bool
    {
        $webhookUrl = trim((string) Settings::get('webhook_url', ''));
        $apiKey = trim((string) Settings::get('webhook_secret', ''));

        if ($webhookUrl === '' || $apiKey === '' || !WebhookUrlValidator::isAllowed($webhookUrl)) {
            return false;
        }

        return $this->sendWebhook($webhookUrl, $apiKey, $payload, 'manual');
    }

    protected function sendWebhook(string $url, string $apiKey, array $payload, string $reference): bool
    {
        $timeout = max(3, (int) Settings::get('http_timeout', 10));

        try {
            $response = Http::timeout($timeout)
                ->withOptions(['verify' => $this->shouldVerifySsl()])
                ->acceptJson()
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $apiKey,
                    'Content-Type'  => 'application/json',
                    'User-Agent'    => 'Quendistudio.Monitoring/' . PluginVersion::get(),
                ])
                ->post($url, $payload);

            if (!$response->successful()) {
                Log::error('Quendistudio.Monitoring: webhook request failed', [
                    'reference' => $reference,
                    'status'    => $response->status(),
                    'body'      => mb_substr($response->body(), 0, 500),
                ]);

                return false;
            }

            return true;
        } catch (Throwable $e) {
            Log::error(Lang::get('quendistudio.monitoring::lang.log.webhook_exception', [
                'message' => $e->getMessage(),
            ]), [
                'reference' => $reference,
            ]);

            return false;
        }
    }

    protected function fingerprint(Throwable $throwable): string
    {
        return sha1(
            $throwable->getMessage() .
            '|' . $throwable->getFile() .
            '|' . $throwable->getLine()
        );
    }

    protected function shouldVerifySsl(): bool
    {
        return (bool) Settings::get('verify_ssl', false);
    }
}
