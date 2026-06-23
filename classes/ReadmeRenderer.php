<?php

namespace Quendistudio\Monitoring\Classes;

use App;
use File;
use Html;
use Markdown;

class ReadmeRenderer
{
    public function render(?string $path = null): string
    {
        if ($path === null) {
            $locale = substr(App::getLocale(), 0, 2);
            $localized = plugins_path("quendistudio/monitoring/README.{$locale}.md");
            $path = File::exists($localized)
                ? $localized
                : plugins_path('quendistudio/monitoring/README.md');
        }

        if (!File::exists($path)) {
            return '';
        }

        $contents = File::get($path);
        $contents = Markdown::parse($contents);
        $contents = Html::clean($contents);

        return (string) preg_replace('@<h1[^>]*?>.*?</h1>@si', '', $contents, 1);
    }
}
