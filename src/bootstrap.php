<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/helpers.php';

$root = dirname(__DIR__);
$envFile = $root . '/.env';
if (is_file($envFile)) {
    foreach (parse_ini_file($envFile, false, INI_SCANNER_RAW) ?: [] as $key => $value) {
        putenv($key . '=' . $value);
        $_ENV[$key] = $value;
    }
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

initialize_database();
