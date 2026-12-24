<?php

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/bootstrap.php';

use app\aura\App;

/**
 * Application Entry Point
 *
 * Loads the application, defines the JSON API routes,
 * and dispatches the request. Screens are served by frontend/ (Vue).
 */
$app = new App();

$app->run();
