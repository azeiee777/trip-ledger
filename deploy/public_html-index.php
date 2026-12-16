<?php

/*
 * Front controller for Hostinger, where Laravel lives outside public_html.
 * The deploy workflow fills in __APP_DIR__ and uploads this as index.php.
 */

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

$root = '__APP_DIR__';

if (file_exists($maintenance = $root.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

require $root.'/vendor/autoload.php';

$app = require_once $root.'/bootstrap/app.php';

// This folder is the public path. Without it Laravel reads the asset manifest
// from its own public/ folder and links to files that were never uploaded there.
$app->usePublicPath(__DIR__);

$app->handleRequest(Request::capture());
