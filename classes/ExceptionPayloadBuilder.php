<?php

namespace Quendistudio\Monitoring\Classes;

use Config;
use Quendistudio\Monitoring\Models\Settings;
use Request;
use Throwable;

class ExceptionPayloadBuilder
{
    public function build(Throwable $throwable): array
    {
        $maxTrace = max(1000, (int) Settings::get('max_trace_chars', 8000));
        $trace = $throwable->getTraceAsString();

        if (mb_strlen($trace) > $maxTrace) {
            $trace = mb_substr($trace, 0, $maxTrace) . "\n...[trace tronquee]";
        }

        $siteId = trim((string) Settings::get('site_id', ''));
        $siteUrl = trim((string) Settings::get('site_url', ''));

        if ($siteUrl === '') {
            $siteUrl = rtrim((string) Config::get('app.url', ''), '/');
        }

        $request = $this->requestContext();

        return [
            'event'       => 'winter.exception',
            'source'      => 'quendistudio.monitoring',
            'site_id'     => $siteId !== '' ? $siteId : parse_url($siteUrl, PHP_URL_HOST),
            'site_url'    => $siteUrl,
            'platform'    => 'wintercms',
            'occurred_at' => now()->toIso8601String(),
            'exception'   => [
                'class'   => get_class($throwable),
                'message' => $throwable->getMessage(),
                'file'    => $throwable->getFile(),
                'line'    => $throwable->getLine(),
                'code'    => $throwable->getCode(),
                'trace'   => $trace,
            ],
            'request'   => $request,
            'logs_tail' => app(LogTailReader::class)->read(),
        ];
    }

    /**
     * Sample test payload without a real exception.
     */
    public function buildSample(): array
    {
        return [
            'event'       => 'winter.exception',
            'source'      => 'quendistudio.monitoring',
            'site_id'     => Settings::get('site_id', 'mywebsite-www'),
            'site_url'    => Settings::get('site_url', Config::get('app.url')),
            'platform'    => 'wintercms',
            'occurred_at' => now()->toIso8601String(),
            'exception'   => [
                'class'   => 'Winter\\Storm\\Exception\\ApplicationException',
                'message' => 'Test Quendistudio.Monitoring — exception simulee',
                'file'    => __FILE__,
                'line'    => __LINE__,
                'code'    => 0,
                'trace'   => "Monitoring test webhook\n  at ExceptionPayloadBuilder::buildSample()",
            ],
            'request'   => $this->requestContext(),
            'logs_tail' => app(LogTailReader::class)->read(),
            'test'      => true,
        ];
    }

    protected function requestContext(): array
    {
        if (!app()->bound('request') || !Request::instance()) {
            return [];
        }

        try {
            $req = Request::instance();

            return [
                'url'        => $req->fullUrl(),
                'method'     => $req->method(),
                'ip'         => $req->ip(),
                'user_agent' => mb_substr((string) $req->userAgent(), 0, 500),
            ];
        } catch (Throwable $e) {
            return ['error' => 'request context unavailable'];
        }
    }
}
