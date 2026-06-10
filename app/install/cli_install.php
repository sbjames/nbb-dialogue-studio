<?php
declare(strict_types=1);

// NBB Dialogue Studio — CLI installer for SSH deployments.
// Run from the app root, normally through scripts/deploy_hostinger_ssh.sh.

$root = dirname(__DIR__);
$configFile = $root . '/private/config.local.php';
$schemaFile = $root . '/sql/schema.sql';
$seedFile = $root . '/sql/seeds.sql';
$secretsFile = $root . '/private/SECRETS_DO_NOT_SHARE.txt';

$force = in_array('--force', $argv ?? [], true);
$rotateToken = getenv('NBB_ROTATE_ACTION_TOKEN') === '1';

function out(string $message): void
{
    fwrite(STDOUT, $message . PHP_EOL);
}

function fail(string $message, int $code = 1): void
{
    fwrite(STDERR, 'ERROR: ' . $message . PHP_EOL);
    exit($code);
}

function env_required(string $key): string
{
    $value = getenv($key);
    if ($value === false || trim((string)$value) === '') {
        fail("Missing required environment variable: {$key}");
    }
    return trim((string)$value);
}

function split_sql_statements(string $sql): array
{
    $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;
    $sql = preg_replace('/\/\*.*?\*\//s', '', $sql) ?? $sql;
    $statements = [];
    $buffer = '';
    $inSingle = false;
    $inDouble = false;
    $len = strlen($sql);

    for ($i = 0; $i < $len; $i++) {
        $ch = $sql[$i];
        $prev = $i > 0 ? $sql[$i - 1] : '';
        if ($ch === "'" && !$inDouble && $prev !== '\\') { $inSingle = !$inSingle; }
        if ($ch === '"' && !$inSingle && $prev !== '\\') { $inDouble = !$inDouble; }
        if ($ch === ';' && !$inSingle && !$inDouble) {
            $stmt = trim($buffer);
            if ($stmt !== '') { $statements[] = $stmt; }
            $buffer = '';
        } else {
            $buffer .= $ch;
        }
    }

    $stmt = trim($buffer);
    if ($stmt !== '') { $statements[] = $stmt; }
    return $statements;
}

function run_sql_file(PDO $pdo, string $file): void
{
    $sql = file_get_contents($file);
    if ($sql === false) {
        fail('Cannot read SQL file: ' . basename($file));
    }
    foreach (split_sql_statements($sql) as $statement) {
        if (trim($statement) !== '') {
            $pdo->exec($statement);
        }
    }
}

if (file_exists($configFile) && !$force) {
    out('Already installed: private/config.local.php exists.');
    out('Nothing changed. Use --force only if you intentionally want to re-run installer SQL.');
    exit(0);
}

$dbHost = env_required('NBB_DB_HOST');
$dbName = env_required('NBB_DB_NAME');
$dbUser = env_required('NBB_DB_USER');
$dbPass = env_required('NBB_DB_PASS');
$adminEmail = env_required('NBB_ADMIN_EMAIL');
$adminPassword = env_required('NBB_ADMIN_PASSWORD');
$baseUrl = rtrim(env_required('NBB_BASE_URL'), '/');
$siteName = getenv('NBB_SITE_NAME') ?: 'NBB Dialogue Studio';
$siteName = trim((string)$siteName) ?: 'NBB Dialogue Studio';

if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
    fail('NBB_ADMIN_EMAIL is not a valid email address.');
}
if (strlen($adminPassword) < 8) {
    fail('NBB_ADMIN_PASSWORD must be at least 8 characters.');
}
if (!preg_match('/^https:\/\//i', $baseUrl)) {
    fail('NBB_BASE_URL must start with https://');
}
if (!is_dir(dirname($configFile)) && !mkdir(dirname($configFile), 0750, true)) {
    fail('Could not create private directory.');
}

try {
    $dsn = 'mysql:host=' . $dbHost . ';dbname=' . $dbName . ';charset=utf8mb4';
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    out('Connected to database.');
    run_sql_file($pdo, $schemaFile);
    out('Schema applied.');
    run_sql_file($pdo, $seedFile);
    out('Seed data applied.');

    $adminHash = password_hash($adminPassword, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('INSERT INTO users (email, password_hash, display_name) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash), display_name=VALUES(display_name)');
    $stmt->execute([$adminEmail, $adminHash, 'Writer']);

    $settings = $pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');

    $actionToken = '';
    $check = $pdo->prepare('SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1');
    $check->execute(['action_token_hash']);
    $existingTokenHash = $check->fetchColumn();

    if (!$existingTokenHash || $rotateToken || !file_exists($secretsFile)) {
        $actionToken = bin2hex(random_bytes(32));
        $settings->execute(['action_token_hash', password_hash($actionToken, PASSWORD_DEFAULT)]);
    }

    $settings->execute(['base_url', $baseUrl]);
    $settings->execute(['site_name', $siteName]);
    $settings->execute(['active_scene_id', '1']);

    $config = "<?php\nreturn " . var_export([
        'db_host' => $dbHost,
        'db_name' => $dbName,
        'db_user' => $dbUser,
        'db_pass' => $dbPass,
        'debug' => false,
    ], true) . ";\n";
    if (file_put_contents($configFile, $config) === false) {
        fail('Could not write private/config.local.php. Check permissions.');
    }
    @chmod($configFile, 0600);

    $secrets = "NBB Dialogue Studio secrets\n" .
        "Generated: " . gmdate('c') . "\n\n" .
        "Admin email: {$adminEmail}\n";
    if ($actionToken !== '') {
        $secrets .= "Action Bearer token: {$actionToken}\n\n";
        $secrets .= "Paste this token into your Custom GPT Action authentication. Do not share it.\n";
    } else {
        $secrets .= "Action Bearer token: unchanged. Existing token hash kept.\n";
        $secrets .= "If you need a new plaintext token, run with NBB_ROTATE_ACTION_TOKEN=1 and --force.\n";
    }
    file_put_contents($secretsFile, $secrets);
    @chmod($secretsFile, 0600);

    out('Installation complete.');
    if ($actionToken !== '') {
        out('ACTION_BEARER_TOKEN=' . $actionToken);
    } else {
        out('ACTION_BEARER_TOKEN=unchanged');
    }
    out('Login URL: ' . $baseUrl . '/');
    out('Admin email: ' . $adminEmail);
} catch (Throwable $e) {
    fail($e->getMessage());
}
