<?php
// Shared bootstrap for the web UI and GPT Action endpoints.
declare(strict_types=1);

const APP_ROOT = __DIR__ . '/..';
const PRIVATE_DIR = APP_ROOT . '/private';
const CONFIG_FILE = PRIVATE_DIR . '/config.local.php';

function should_start_session(): bool
{
    if (PHP_SAPI === 'cli') {
        return false;
    }
    $scriptName = (string)($_SERVER['SCRIPT_NAME'] ?? '');
    if (str_contains($scriptName, '/api/ai-assist/')) {
        return true;
    }
    if (str_contains($scriptName, '/api/')) {
        return false;
    }
    if (in_array(basename($scriptName), ['gpt-public-ping.php'], true)) {
        return false;
    }
    return true;
}

if (should_start_session() && session_status() === PHP_SESSION_NONE) {
    session_start();
}

function is_installed(): bool
{
    return file_exists(CONFIG_FILE);
}

function app_config(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }
    if (!is_installed()) {
        $config = [];
        return $config;
    }
    $config = require CONFIG_FILE;
    if (!is_array($config)) {
        throw new RuntimeException('Invalid config.local.php');
    }
    if (!empty($config['debug'])) {
        error_reporting(E_ALL);
        ini_set('display_errors', '1');
    } else {
        error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
        ini_set('display_errors', '0');
    }
    return $config;
}

spl_autoload_register(function (string $class): void {
    $relative = str_replace('\\', '/', $class);
    $paths = [__DIR__ . '/' . $relative . '.php'];
    if (str_starts_with($relative, 'App/')) {
        $paths[] = __DIR__ . '/' . substr($relative, 4) . '.php';
    }
    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});

require_once __DIR__ . '/helpers.php';

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $config = app_config();
    if (!$config) {
        throw new RuntimeException('Application is not installed yet. Run /install/ first.');
    }
    $dsn = 'mysql:host=' . $config['db_host'] . ';dbname=' . $config['db_name'] . ';charset=utf8mb4';
    $pdo = new PDO($dsn, $config['db_user'], $config['db_pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}
