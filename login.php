<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
start_secure_session();

if (!empty($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $username = post_string('username', 60);
    $password = (string)($_POST['password'] ?? '');

    $statement = db()->prepare('SELECT * FROM admins WHERE username = ? OR email = ? LIMIT 1');
    $statement->execute([$username, $username]);
    $admin = $statement->fetch();

    if ($admin && password_verify($password, $admin['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int)$admin['id'];
        $_SESSION['admin'] = [
            'id' => (int)$admin['id'],
            'name' => $admin['name'],
            'username' => $admin['username'],
            'email' => $admin['email'],
        ];
        $_SESSION['last_activity'] = time();
        header('Location: dashboard.php');
        exit;
    }

    $error = 'Invalid username or password.';
}

$pageTitle = 'Administrator Login';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="login-page">
<main class="login-shell">
    <div class="login-layout">
        <section class="login-intro" aria-label="<?= e(APP_NAME) ?>">
            <span class="brand-mark" aria-hidden="true"><i class="bi bi-calendar3"></i></span>
            <strong><?= e(APP_NAME) ?></strong>
            <p><?= e(COLLEGE_NAME) ?></p>
        </section>
        <section class="login-card" aria-labelledby="login-heading">
            <h1 id="login-heading">Sign in</h1>
            <p class="text-muted mb-4">Use your administrator account.</p>
            <?php if ($error): ?>
                <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
            <?php elseif (isset($_GET['timeout'])): ?>
                <div class="alert alert-info" role="status">Your session expired. Sign in again to continue.</div>
            <?php endif; ?>
            <form method="post">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="username">Username or email</label>
                    <input class="form-control" id="username" name="username" value="<?= e($username) ?>" autocomplete="username" required>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="password">Password</label>
                    <input class="form-control" type="password" id="password" name="password" autocomplete="current-password" required>
                </div>
                <button class="btn btn-primary w-100" type="submit">Sign in</button>
            </form>
        </section>
    </div>
</main>
</body>
</html>
