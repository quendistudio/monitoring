<?php

namespace Quendistudio\Monitoring\Classes;

use File;

class PluginVersion
{
    public static function get(): string
    {
        static $version;

        if ($version !== null) {
            return $version;
        }

        $path = plugins_path('quendistudio/monitoring/composer.json');
        $data = File::exists($path) ? json_decode(File::get($path), true) : null;

        $version = is_array($data) && !empty($data['version'])
            ? (string) $data['version']
            : 'dev';

        return $version;
    }
}
