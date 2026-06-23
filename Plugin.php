<?php

namespace Quendistudio\Monitoring;

use Event;
use Quendistudio\Monitoring\Classes\ErrorReporter;
use Quendistudio\Monitoring\Console\TestWebhook;
use Quendistudio\Monitoring\Models\Settings;
use System\Classes\PluginBase;
use System\Controllers\Settings as SystemSettingsController;

/**
 * Reports Winter exceptions to a configurable HTTP webhook endpoint.
 */
class Plugin extends PluginBase
{
    public function pluginDetails()
    {
        return [
            'name'        => 'quendistudio.monitoring::lang.plugin.name',
            'description' => 'quendistudio.monitoring::lang.plugin.description',
            'author'      => 'Quendistudio',
            'icon'        => 'icon-bell',
            'homepage'    => 'https://quendistudio.com',
        ];
    }

    public function register()
    {
        $this->registerConsoleCommand('monitoring.testwebhook', TestWebhook::class);
    }

    public function boot()
    {
        require __DIR__ . '/routes.php';

        // beforeReport runs before Winter's $dontReport filter (ApplicationException, etc.).
        Event::listen('exception.beforeReport', function (\Throwable $throwable) {
            app(ErrorReporter::class)->report($throwable);
        });

        if ($this->app->runningInBackend()) {
            Event::listen('backend.page.beforeDisplay', function ($controller, $action, $params) {
                if (!$controller instanceof SystemSettingsController || $action !== 'update') {
                    return;
                }

                $author = $params[0] ?? null;
                $plugin = $params[1] ?? null;
                $code = $params[2] ?? null;

                if ($author !== 'quendistudio' || $plugin !== 'monitoring' || $code !== 'settings') {
                    return;
                }

                $controller->addCss('/modules/system/assets/css/updates/details.css', 'core');
                $controller->addJs('$/quendistudio/monitoring/assets/js/documentation.min.js');
            });
        }
    }

    public function registerPermissions()
    {
        return [
            'quendistudio.monitoring.access_settings' => [
                'label' => 'quendistudio.monitoring::lang.permissions.access_settings',
                'tab'   => 'quendistudio.monitoring::lang.plugin.name',
            ],
        ];
    }

    public function registerSettings()
    {
        return [
            'settings' => [
                'label'       => 'quendistudio.monitoring::lang.settings.label',
                'description' => 'quendistudio.monitoring::lang.settings.description',
                'category'    => 'QuendiStudio Plugins',
                'order'       => 650,
                'icon'        => 'icon-bell',
                'class'       => Settings::class,
                'keywords'    => 'monitoring webhook erreur exception',
                'permissions' => ['quendistudio.monitoring.access_settings'],
            ],
        ];
    }
}
