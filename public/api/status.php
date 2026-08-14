<?php

declare(strict_types=1);

$bootstrap = is_file(__DIR__ . '/../src/bootstrap.php')
    ? __DIR__ . '/../src/bootstrap.php'
    : __DIR__ . '/../../src/bootstrap.php';
require_once $bootstrap;
require_once app_src_path('Config.php');
require_once app_src_path('Database.php');

use App\Config;
use App\Database;

header('Content-Type: application/json');
header('Cache-Control: no-store');

$connected = Database::isConnected();
$stats = Database::stats();
$serverInfo = Database::serverInfo();

echo json_encode([
    'status' => 'ok',
    'environment' => Config::env(),
    'app_service' => $_SERVER['HTTP_HOST'] ?? 'localhost',
    'database' => $connected ? 'connected' : 'disconnected',
    'database_host' => Config::dbHost(),
    'database_name' => Config::dbName(),
    'database_error' => Database::lastError(),
    'php_version' => PHP_VERSION,
    'mysql' => $serverInfo,
    'stats' => $stats,
    'data_source' => $connected ? 'Azure Database for MySQL Flexible Server' : null,
    'timestamp' => date('c'),
], JSON_PRETTY_PRINT);
