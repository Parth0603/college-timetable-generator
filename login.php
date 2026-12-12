<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
start_secure_session();

if (is_admin() || isset($_SESSION['account_id'])) {
    header('Location: ' . url('dashboard.php'));
    exit;
}

$register = ($_GET['mode'] ?? '') === 'register';
$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirmation = $_POST['confirm_password'] ?? null;
    $db = db();

    if ($register) {
        if (!preg_match('/\A[a-zA-Z0-9_.-]{3,60}\z/', $username)) {
            $error = 'Use 3–60 letters, numbers, dots, underscores, or hyphens for your username.';
        } elseif (strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
            $error = 'Use a password between 8 and 72 bytes.';
        } elseif ($password !== $confirmation) {
            $error = 'The passwords do not match.';
        } elseif (fetch_one($db, 'SELECT id FROM admins WHERE username=?', [$username])) {
            $error = 'That username is already taken.';
        } else {
            try {
                $statement = $db->prepare('INSERT INTO accounts (username, password_hash) VALUES (?, ?)');
                $statement->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
                $_SESSION['registered_username'] = $username;
                header('Location: ' . url('login.php') . '#access', true, 303);
                exit;
            } catch (PDOException $exception) {
                if (($exception->errorInfo[1] ?? null) !== 1062) throw $exception;
                $error = 'That username is already taken.';
            }
        }
    } elseif (strlen($username) <= 160 && strlen($password) <= 72 && !str_contains($password, "\0")) {
        $admin = fetch_one($db, 'SELECT * FROM admins WHERE username=? OR email=? LIMIT 1', [$username, $username]);
        $account = $admin ?: fetch_one($db, 'SELECT id, username, password_hash FROM accounts WHERE username=?', [$username]);
        if ($account && password_verify($password, $account['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION = ['last_activity' => time(), 'book_opening' => true];
            if ($admin) {
                unset($admin['password_hash']);
                $_SESSION['admin_id'] = (int)$admin['id'];
                $_SESSION['admin'] = $admin;
            } else {
                $_SESSION['account_id'] = (int)$account['id'];
                $_SESSION['account_username'] = $account['username'];
            }
            header('Location: ' . url('dashboard.php') . ($admin ? '' : '?spread=timetable'), true, 303);
            exit;
        }
    }
    if (!$register) $error = 'Invalid username or password.';
}

$registered = !$register && isset($_SESSION['registered_username']);
if ($registered) {
    $username = $_SESSION['registered_username'];
    unset($_SESSION['registered_username']);
}
$formTitle = $register ? 'Create an account' : 'Sign in';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Campus Ledger · College Timetable Generator</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="<?= e(url('assets/css/ledger.css')) ?>" rel="stylesheet">
</head>
<body class="ledger landing">
    <main class="landing-shell">
        <header class="landing-header">
            <a class="ledger-wordmark" href="<?= e(url('login.php')) ?>"><span class="ledger-emblem" aria-hidden="true">CL</span> Campus Ledger</a>
            <a class="landing-link" href="#access"><?= e($formTitle) ?> <span aria-hidden="true">↘</span></a>
        </header>
        <div class="landing-content">
            <section class="landing-copy" aria-labelledby="landing-title">
                <p class="landing-kicker">COLLEGE TIMETABLE GENERATOR</p>
                <h1 id="landing-title">Campus <em>Ledger.</em></h1>
                <p class="landing-description">Plan the semester, generate the week, and share the timetable from one desk.</p>
                <div class="landing-index" aria-label="Inside the ledger">
                    <span>Setup</span><span>Generate</span><span>Timetable</span><span>Reports</span>
                </div>
            </section>
            <div class="entry-book">
                <div class="cover-spine" aria-hidden="true"></div>
                <section class="access-leaf" id="access" aria-labelledby="access-title">
                    <div class="access-rule" aria-hidden="true"><span></span></div>
                    <h2 id="access-title"><?= e($formTitle) ?></h2>
                    <?php if ($register): ?><p class="leaf-intro">View published schedules and download PDFs.</p><?php endif; ?>
                    <?php if ($error): ?><p class="ledger-message error" role="alert"><?= e($error) ?></p>
                    <?php elseif ($registered): ?><p class="ledger-message" role="status">Account created. Sign in with your new password.</p>
                    <?php elseif (isset($_GET['timeout'])): ?><p class="ledger-message" role="status">Your session expired. Sign in again.</p>
                    <?php endif; ?>
                    <form method="post" action="<?= e(url('login.php') . ($register ? '?mode=register' : '') . '#access') ?>" class="ledger-form">
                        <?= csrf_field() ?>
                        <label for="username"><?= $register ? 'Username' : 'Username or email' ?></label>
                        <input id="username" name="username" value="<?= e($username) ?>" maxlength="<?= $register ? 60 : 160 ?>" autocomplete="username" required>
                        <label for="password">Password</label>
                        <input id="password" name="password" type="password" maxlength="72" autocomplete="<?= $register ? 'new-password' : 'current-password' ?>" <?= $register ? 'minlength="8"' : '' ?> required>
                        <?php if ($register): ?>
                            <label for="confirm-password">Confirm password</label>
                            <input id="confirm-password" name="confirm_password" type="password" minlength="8" maxlength="72" autocomplete="new-password" required>
                        <?php endif; ?>
                        <button type="submit" class="ink-button"><?= e($formTitle) ?> <span aria-hidden="true">→</span></button>
                    </form>
                    <p class="access-switch"><?= $register ? 'Already have an account?' : 'New to Campus Ledger?' ?>
                        <a href="<?= e(url('login.php') . ($register ? '' : '?mode=register') . '#access') ?>"><?= $register ? 'Sign in' : 'Create an account' ?></a>
                    </p>
                </section>
            </div>
        </div>
        <footer class="landing-footer"><?= e(COLLEGE_NAME) ?></footer>
    </main>
</body>
</html>
