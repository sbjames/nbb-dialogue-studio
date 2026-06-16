<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$configFile = $root . '/private/config.local.php';
$schemaFile = $root . '/sql/schema.sql';
$seedFile = $root . '/sql/seeds.sql';
$secretsFile = $root . '/private/SECRETS_DO_NOT_SHARE.txt';
$installed = file_exists($configFile);
$message = '';
$error = '';

function install_h(?string $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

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
    if ($sql === false) { throw new RuntimeException('Cannot read SQL file: ' . basename($file)); }
    foreach (split_sql_statements($sql) as $statement) {
        if (trim($statement) !== '') {
            $pdo->exec($statement);
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$installed) {
    try {
        $dbHost = trim((string)($_POST['db_host'] ?? 'localhost'));
        $dbName = trim((string)($_POST['db_name'] ?? ''));
        $dbUser = trim((string)($_POST['db_user'] ?? ''));
        $dbPass = (string)($_POST['db_pass'] ?? '');
        $adminEmail = trim((string)($_POST['admin_email'] ?? ''));
        $adminPassword = (string)($_POST['admin_password'] ?? '');
        $baseUrl = rtrim(trim((string)($_POST['base_url'] ?? '')), '/');
        $siteName = trim((string)($_POST['site_name'] ?? 'NBB Dialogue Studio')) ?: 'NBB Dialogue Studio';

        if ($dbName === '' || $dbUser === '' || $dbPass === '' || $adminEmail === '' || strlen($adminPassword) < 8) {
            throw new RuntimeException('Fill all fields. Admin password must be at least 8 characters.');
        }

        $dsn = 'mysql:host=' . $dbHost . ';dbname=' . $dbName . ';charset=utf8mb4';
        $pdo = new PDO($dsn, $dbUser, $dbPass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        run_sql_file($pdo, $schemaFile);
        run_sql_file($pdo, $seedFile);

        $adminHash = password_hash($adminPassword, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('INSERT INTO users (email, password_hash, display_name) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash), display_name=VALUES(display_name)');
        $stmt->execute([$adminEmail, $adminHash, 'Writer']);

        $actionToken = bin2hex(random_bytes(32));
        $gptV2Token = 'gptv2_' . bin2hex(random_bytes(24));
        $tokenHash = password_hash($actionToken, PASSWORD_DEFAULT);
        $settings = $pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
        $settings->execute(['action_token_hash', $tokenHash]);
        $settings->execute(['gpt_v2_key_hash', password_hash($gptV2Token, PASSWORD_DEFAULT)]);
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
            throw new RuntimeException('Could not write private/config.local.php. Check file permissions.');
        }
        $secrets = "NBB Dialogue Studio secrets\n" .
            "Generated: " . gmdate('c') . "\n\n" .
            "Admin email: {$adminEmail}\n" .
            "Action Bearer token: {$actionToken}\n\n" .
            "GPT v2 Action key: {$gptV2Token}\n\n" .
            "Paste the Action Bearer token into your old Custom GPT only.\n" .
            "Paste the GPT v2 Action key into the new Custom GPT v2 X-GPT-V2-Key authentication. Do not share either token.\n";
        file_put_contents($secretsFile, $secrets);

        $installed = true;
        $message = 'Installation complete. Copy the Action Bearer token below now.';
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Install · NBB Dialogue Studio</title>
  <link rel="stylesheet" href="../assets/css/app.css">
</head>
<body class="login-body">
  <main class="login-card" style="width:min(760px, 100%)">
    <h1>Install NBB Dialogue Studio</h1>
    <p>Enter the Hostinger MySQL details you created in hPanel. This creates tables, seeds starter recipes, creates your admin login, and generates the GPT Action token.</p>
    <?php if ($error): ?><div class="alert alert-danger"><?= install_h($error) ?></div><?php endif; ?>
    <?php if ($message): ?><div class="alert" style="background:#ecf8ef;border:1px solid #b7dbc1;color:#275735"><?= install_h($message) ?></div><?php endif; ?>

    <?php if ($installed): ?>
      <p><strong>Installed.</strong> Open <a href="../index.php">the control panel</a>.</p>
      <?php if (file_exists($secretsFile)): ?>
        <p>Your token is stored in <code>private/SECRETS_DO_NOT_SHARE.txt</code>. Copy it into the GPT Action auth field.</p>
        <pre><?= install_h(file_get_contents($secretsFile) ?: '') ?></pre>
      <?php endif; ?>
      <p class="muted">After you confirm login works, delete the <code>/install</code> folder from Hostinger File Manager.</p>
    <?php else: ?>
      <form method="post">
        <label>Site name<input name="site_name" value="NBB Dialogue Studio" required></label>
        <label>Base URL<input name="base_url" placeholder="https://yourdomain.com" required></label>
        <div class="mini-grid">
          <label>DB host<input name="db_host" value="localhost" required></label>
          <label>DB name<input name="db_name" placeholder="u123456789_nbb_dialogue" required></label>
        </div>
        <div class="mini-grid">
          <label>DB username<input name="db_user" placeholder="u123456789_nbb_user" required></label>
          <label>DB password<input name="db_pass" type="password" required></label>
        </div>
        <div class="mini-grid">
          <label>Admin email<input name="admin_email" type="email" required></label>
          <label>Admin password<input name="admin_password" type="password" minlength="8" required></label>
        </div>
        <button class="btn primary full">Install now</button>
      </form>
    <?php endif; ?>
  </main>
</body>
</html>
