<?php
/**
 * header.php — shared top of every logged-in page.
 * Expects: $pageTitle (string), $user (array from require_login()).
 */
$flash   = get_flash();
$current = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> · <?= SITE_NAME ?></title>
    <link rel="icon" href="assets/img/favicon.svg" type="image/svg+xml">
    <link rel="icon" href="assets/img/favicon.ico" sizes="any">
    <link rel="apple-touch-icon" href="assets/img/apple-touch-icon.png">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="topbar">
    <div class="topbar-inner">
        <a href="<?= home_url() ?>" class="brand">
            <img src="assets/img/logo.svg" alt="<?= SITE_NAME ?> — <?= SITE_TAGLINE ?>">
        </a>

        <nav class="nav">
            <?php if ($user['role'] === 'admin'): ?>
                <a href="admin.php" class="<?= $current === 'admin.php' ? 'active' : '' ?>">All Tickets</a>
            <?php else: ?>
                <a href="dashboard.php" class="<?= $current === 'dashboard.php' ? 'active' : '' ?>">My Tickets</a>
                <a href="new-ticket.php" class="<?= $current === 'new-ticket.php' ? 'active' : '' ?>">New Ticket</a>
            <?php endif; ?>
        </nav>

        <div class="user-menu">
            <span class="avatar <?= $user['role'] === 'admin' ? 'avatar-admin' : '' ?>"><?= e(initials($user['name'])) ?></span>
            <span class="user-meta">
                <strong><?= e($user['name']) ?></strong>
                <small><?= $user['role'] === 'admin' ? 'IT Administrator' : e($user['company_name']) ?></small>
            </span>
            <!-- Logout is a POST form with a CSRF token -->
            <form method="post" action="logout.php">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-ghost btn-sm">Log out</button>
            </form>
        </div>
    </div>
</header>

<main class="container">
<?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
<?php endif; ?>
