<?php
/**
 * logout.php — ends the session and returns to the login page.
 */
require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}
verify_csrf();

// Wipe the session data, the cookie, and the session itself.
$_SESSION = [];
$params = session_get_cookie_params();
setcookie(session_name(), '', time() - 3600, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
session_destroy();

// Start a fresh session just to show the "logged out" message.
session_start();
flash('You have been logged out.');
redirect('index.php');
