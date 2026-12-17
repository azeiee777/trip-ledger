<?php

/*
 * Front controller for Hostinger, where Laravel lives outside public_html.
 * The deploy workflow fills in __APP_DIR__ and __HOST__ and uploads this as
 * index.php, to the live address and to the address the app had before.
 */

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// The app has one address. Links to an earlier one carry on to the same page.
// A form sent to the old address has no session here, so that goes to the start.
if (strtolower($_SERVER['HTTP_HOST'] ?? '') !== '__HOST__') {
    $isPage = in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true);
    $folder = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    $path = $isPage ? substr($_SERVER['REQUEST_URI'] ?? '/', strlen($folder)) : '/';

    // Not permanent: browsers would remember it after the next address change
    header('Cache-Control: no-store');
    header('Location: https://__HOST__/'.ltrim($path, '/'), true, $isPage ? 302 : 303);
    exit;
}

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
