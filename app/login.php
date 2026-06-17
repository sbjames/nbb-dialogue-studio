<?php
require_once __DIR__ . '/src/bootstrap.php';

if (!is_installed()) {
    header('Location: install/');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $user = row('SELECT * FROM users WHERE email = ?', [$email]);
    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['user_email'] = $user['email'];
        header('Location: index.php');
        exit;
    }
    $error = 'Invalid email or password.';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login · <?= h(setting('site_name', 'NBB Dialogue Studio')) ?></title>
  <link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="login-body">
  <main class="login-card">
    <h1><?= h(setting('site_name', 'NBB Dialogue Studio')) ?></h1>
    <p>Writing control panel for your Custom GPT.</p>
    <?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
    <form method="post">
      <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
      <label>Username<input type="text" name="email" autocomplete="username" required></label>
      <label>Password<input type="password" name="password" autocomplete="current-password" required></label>
      <button type="submit" class="btn primary full">Log in</button>
    </form>
  </main>
</body>
</html>
