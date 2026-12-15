<?php
/**
 * index.php — Login page (shared by clients and IT administrators).
 * After login, each role is sent to its own dashboard.
 */
require_once __DIR__ . '/includes/functions.php';

// Already logged in? Go straight to the right dashboard.
if (current_user()) {
    redirect(home_url());
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Simple brute-force protection: 5 failed tries = 60 second wait.
    $fails = $_SESSION['login_fails'] ?? 0;
    $lockedUntil = $_SESSION['login_locked_until'] ?? 0;

    if (time() < $lockedUntil) {
        $error = 'Too many failed attempts. Please wait a minute and try again.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Please enter a valid email address and password.';
    } else {
        // Prepared statement: the email is never inserted directly into SQL.
        $stmt = $pdo->prepare('SELECT id, name, company_name, email, password_hash, role FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $found = $stmt->fetch();

        if ($found && password_verify($password, $found['password_hash'])) {
            session_regenerate_id(true); // new session ID after login
            unset($found['password_hash']);
            $_SESSION['user'] = $found;
            unset($_SESSION['login_fails'], $_SESSION['login_locked_until']);
            flash('Welcome back, ' . explode(' ', $found['name'])[0] . '!');
            redirect(home_url());
        }

        // Same message whether the email or password was wrong.
        $error = 'Incorrect email or password.';
        $_SESSION['login_fails'] = ++$fails;
        if ($fails >= 5) {
            $_SESSION['login_locked_until'] = time() + 60;
            $_SESSION['login_fails'] = 0;
        }
    }
}

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Log in · <?= SITE_NAME ?> Support</title>
    <link rel="icon" href="assets/img/favicon.svg" type="image/svg+xml">
    <link rel="icon" href="assets/img/favicon.ico" sizes="any">
    <link rel="apple-touch-icon" href="assets/img/apple-touch-icon.png">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page">

<section class="login-hero">
    <div class="login-hero-inner">
        <img src="assets/img/logo-mark.svg" alt="" class="login-hero-logo">
        <h1>Business phone support,<br>without the hold music.</h1>
        <p>Submit and track support tickets for your VoIP phone system. Our IT team responds, updates and resolves every request in one place.</p>
        <ul class="hero-points">
            <li>Report dropped calls, audio and device issues</li>
            <li>Track status and priority in real time</li>
            <li>Reply to technicians directly on each ticket</li>
        </ul>
    </div>
</section>

<section class="login-panel">
    <div class="login-card">
        <img src="assets/img/logo.svg" alt="<?= SITE_NAME ?>" class="login-card-logo">
        <h2>Sign in to the Support Portal</h2>
        <p class="muted">Clients and IT staff use the same login.</p>

        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="index.php" id="login-form" novalidate>
            <?= csrf_field() ?>
            <label for="email">Email address</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" required autocomplete="username" autofocus>

            <label for="password">Password</label>
            <input type="password" id="password" name="password" required autocomplete="current-password">

            <button type="submit" class="btn btn-primary btn-block">Log in</button>
        </form>

        <?php if (DEMO_MODE): ?>
            <div class="demo-box">
                <p><strong>Demo accounts</strong> <span class="muted">(click to fill in)</span></p>
                <button type="button" class="demo-fill" data-email="melissa.carter@summitdental.example" data-password="Client2026!">
                    <span class="badge badge-role">Client</span> Melissa Carter · Summit Dental Group
                </button>
                <?php // The admin shortcut only appears on your own computer, never on the live site.
                if (in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1'], true)): ?>
                <button type="button" class="demo-fill" data-email="jordan.reyes@uniquevoip.example" data-password="Admin2026!">
                    <span class="badge badge-role badge-role-admin">IT Admin</span> Jordan Reyes · Unique VoIP
                </button>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    <p class="login-footer muted">&copy; <?= date('Y') ?> <?= SITE_NAME ?> · CIT final project · all data fictional</p>
</section>

<script src="assets/js/app.js"></script>
</body>
</html>
