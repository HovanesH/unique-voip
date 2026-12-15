<?php
/**
 * functions.php — sessions, login checks, CSRF protection and small helpers.
 * Every page includes this file first.
 */
require_once __DIR__ . '/db.php';

// ---- Secure session --------------------------------------------------
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params([
    'lifetime' => 0,          // until the browser closes
    'path'     => '/',
    'secure'   => $isHttps,   // cookie only sent over HTTPS when live
    'httponly' => true,       // JavaScript can't read the session cookie
    'samesite' => 'Lax',
]);
session_start();

// ---- Allowed values (used for validation AND for dropdowns) ---------
const CATEGORIES = [
    'Network Connectivity', 'Dropped Calls', 'One-Way Audio', 'SMS & Messaging',
    'Call Routing & Forwarding', 'Device Registration', 'Number Porting',
    'Voicemail & IVR', 'General Technical Support',
];
const STATUSES   = ['Open', 'In Progress', 'Pending', 'Resolved'];
const PRIORITIES = ['Low', 'Medium', 'High', 'Critical'];
const DEVICES    = [
    'Desk Phone', 'Softphone (Desktop)', 'Softphone (Mobile)',
    'Conference Phone', 'Cordless / DECT Handset', 'Analog Adapter / Fax',
];

// ---- Output escaping (prevents XSS) ---------------------------------
// ALWAYS print user-supplied text through e().
function e(?string $text): string
{
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

// ---- Authentication ---------------------------------------------------
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_admin(): bool
{
    return (current_user()['role'] ?? '') === 'admin';
}

/** Send the user to the right dashboard for their role. */
function home_url(): string
{
    return is_admin() ? 'admin.php' : 'dashboard.php';
}

/** Stop the page unless someone is logged in (optionally with a given role). */
function require_login(?string $role = null): array
{
    $user = current_user();
    if (!$user) {
        flash('Please log in to continue.', 'error');
        redirect('index.php');
    }
    // Server-side role check: a client typing "admin.php" gets bounced.
    if ($role !== null && $user['role'] !== $role) {
        flash('You do not have permission to view that page.', 'error');
        redirect(home_url());
    }
    return $user;
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

// ---- CSRF protection ---------------------------------------------------
// Every form includes a secret token; we reject POSTs without the right one.
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function verify_csrf(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('Your session expired. Please go back, refresh the page and try again.');
    }
}

// ---- Flash messages (shown once after a redirect) ---------------------
function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function get_flash(): ?array
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

// ---- Display helpers ---------------------------------------------------
/** Turns "In Progress" into "in-progress" for CSS class names. */
function slug(string $text): string
{
    return strtolower(preg_replace('/[^a-z0-9]+/i', '-', $text));
}

function ticket_no(int $id): string
{
    return 'UV-' . $id;
}

function fmt_date(string $datetime): string
{
    return date('M j, Y g:i A', strtotime($datetime));
}

/** "5 minutes ago", "3 days ago", etc. */
function time_ago(string $datetime): string
{
    $diff = time() - strtotime($datetime);
    if ($diff < 60)     return 'just now';
    if ($diff < 3600)   return floor($diff / 60) . ' min ago';
    if ($diff < 86400)  return floor($diff / 3600) . ' hr ago';
    if ($diff < 604800) { $d = floor($diff / 86400); return $d . ' day' . ($d > 1 ? 's' : '') . ' ago'; }
    return date('M j, Y', strtotime($datetime));
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    $first = $parts[0][0] ?? '';
    $last  = count($parts) > 1 ? end($parts)[0] : '';
    return strtoupper($first . $last);
}

/** Count tickets per status. $userId = null means all tickets (admin). */
function ticket_stats(PDO $pdo, ?int $userId = null): array
{
    $stats = array_fill_keys(STATUSES, 0);
    if ($userId === null) {
        $stmt = $pdo->query('SELECT status, COUNT(*) AS total FROM tickets GROUP BY status');
    } else {
        $stmt = $pdo->prepare('SELECT status, COUNT(*) AS total FROM tickets WHERE user_id = ? GROUP BY status');
        $stmt->execute([$userId]);
    }
    foreach ($stmt as $row) {
        $stats[$row['status']] = (int) $row['total'];
    }
    $stats['Total'] = array_sum($stats);
    return $stats;
}
