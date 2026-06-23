<?php

namespace Quendistudio\Monitoring\Classes;

class WebhookUrlValidator
{
    public static function isAllowed(string $url): bool
    {
        $url = trim($url);

        if ($url === '') {
            return false;
        }

        $parts = parse_url($url);

        if (!is_array($parts) || empty($parts['host'])) {
            return false;
        }

        $scheme = strtolower($parts['scheme'] ?? '');

        if (!in_array($scheme, ['http', 'https'], true)) {
            return false;
        }

        $host = strtolower($parts['host']);

        if (in_array($host, ['localhost', '0.0.0.0'], true) || str_ends_with($host, '.localhost')) {
            return false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return self::isPublicIp($host);
        }

        $resolved = gethostbyname($host);

        if ($resolved === $host) {
            return !str_ends_with($host, '.local');
        }

        return self::isPublicIp($resolved);
    }

    protected static function isPublicIp(string $ip): bool
    {
        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) !== false;
    }
}
