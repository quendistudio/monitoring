<?php

use Quendistudio\Monitoring\Models\Settings;
use Winter\Storm\Exception\ApplicationException;

Route::get('/quendistudio/monitoring/test-exception', function () {
    if (!config('app.debug') || !Settings::get('allow_test_route', false)) {
        abort(404);
    }

    throw new ApplicationException('Quendistudio.Monitoring — exception de test volontaire');
});
