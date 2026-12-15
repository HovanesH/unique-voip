<?php
/**
 * ticket.php — Ticket details page (used by BOTH clients and IT admins).
 *  - Clients can only open their own tickets (ownership check below).
 *  - Both roles can reply.
 *  - Only admins can change status / priority or resolve.
 */
require_once __DIR__ . '/includes/functions.php';
$user = require_login();

$ticketId = (int) ($_GET['id'] ?? 0);

/** Load the ticket + the customer who submitted it. */
function load_ticket(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(
        'SELECT t.*, u.name AS customer_name, u.company_name, u.email AS customer_email
           FROM tickets t
           JOIN users u ON u.id = t.user_id
          WHERE t.id = ?'
    );
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

$ticket = load_ticket($pdo, $ticketId);

// ---- Ownership verification -------------------------------------------
// A client asking for someone else's ticket gets the same "not found"
// page as a ticket that doesn't exist (so they can't guess valid IDs).
if (!$ticket || ($user['role'] === 'client' && (int) $ticket['user_id'] !== (int) $user['id'])) {
    http_response_code(404);
    $pageTitle = 'Ticket not found';
    require __DIR__ . '/includes/header.php';
    echo '<div class="card empty"><h1>Ticket not found</h1><p class="muted">This ticket doesn\'t exist or you don\'t have access to it.</p>';
    echo '<a class="btn btn-primary" href="' . home_url() . '">Back to dashboard</a></div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

// ---- Handle form submissions ------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $back   = 'ticket.php?id=' . $ticketId;

    if ($action === 'reply') {
        $message = trim((string) ($_POST['message'] ?? ''));
        if (mb_strlen($message) < 2 || mb_strlen($message) > 3000) {
            flash('Your reply must be between 2 and 3000 characters.', 'error');
            redirect($back);
        }

        // Decide the ticket's new status after this reply.
        if ($user['role'] === 'admin') {
            // Admin picks it (defaults to "Pending" = waiting on customer).
            $newStatus = $_POST['status_after'] ?? $ticket['status'];
            if (!in_array($newStatus, STATUSES, true)) {
                $newStatus = $ticket['status'];
            }
        } else {
            // Client replied: ball is back in IT's court.
            $newStatus = match ($ticket['status']) {
                'Pending'  => 'In Progress',
                'Resolved' => 'Open',      // reopens the ticket
                default    => $ticket['status'],
            };
        }

        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO ticket_replies (ticket_id, user_id, message) VALUES (?, ?, ?)')
            ->execute([$ticketId, $user['id'], $message]);
        $pdo->prepare('UPDATE tickets SET status = ?, updated_at = NOW() WHERE id = ?')
            ->execute([$newStatus, $ticketId]);
        $pdo->commit();

        $note = $newStatus !== $ticket['status'] ? ' Status changed to ' . $newStatus . '.' : '';
        flash('Reply posted.' . $note);
        redirect($back);
    }

    // Everything below is admin-only. Checked on the SERVER, not just hidden in the page.
    if (in_array($action, ['update', 'resolve'], true) && $user['role'] !== 'admin') {
        http_response_code(403);
        exit('Only IT administrators can change tickets.');
    }

    if ($action === 'update') {
        $status   = $_POST['status'] ?? '';
        $priority = $_POST['priority'] ?? '';
        if (!in_array($status, STATUSES, true) || !in_array($priority, PRIORITIES, true)) {
            flash('Invalid status or priority.', 'error');
            redirect($back);
        }
        $pdo->prepare('UPDATE tickets SET status = ?, priority = ?, updated_at = NOW() WHERE id = ?')
            ->execute([$status, $priority, $ticketId]);
        flash('Ticket updated: ' . $status . ' · ' . $priority . ' priority.');
        redirect($back);
    }

    if ($action === 'resolve') {
        $pdo->prepare("UPDATE tickets SET status = 'Resolved', updated_at = NOW() WHERE id = ?")
            ->execute([$ticketId]);
        flash('Ticket ' . ticket_no($ticketId) . ' marked as resolved.');
        redirect($back);
    }

    redirect($back);
}

// ---- Load conversation --------------------------------------------------
$stmt = $pdo->prepare(
    'SELECT r.message, r.created_at, u.name, u.role
       FROM ticket_replies r
       JOIN users u ON u.id = r.user_id
      WHERE r.ticket_id = ?
   ORDER BY r.created_at ASC, r.id ASC'
);
$stmt->execute([$ticketId]);
$replies = $stmt->fetchAll();

// Admin side panel: how many tickets this customer has.
$customerTicketCount = 0;
if ($user['role'] === 'admin') {
    $c = $pdo->prepare('SELECT COUNT(*) FROM tickets WHERE user_id = ?');
    $c->execute([$ticket['user_id']]);
    $customerTicketCount = (int) $c->fetchColumn();
}

$isAdmin   = $user['role'] === 'admin';
$pageTitle = ticket_no($ticketId) . ' · ' . $ticket['subject'];
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <a href="<?= home_url() ?>" class="back-link">&larr; Back to <?= $isAdmin ? 'all tickets' : 'my tickets' ?></a>
        <p class="ticket-id mono"><?= ticket_no($ticketId) ?></p>
        <h1><?= e($ticket['subject']) ?></h1>
        <div class="badges">
            <span class="badge status-<?= slug($ticket['status']) ?>"><?= e($ticket['status']) ?></span>
            <span class="badge priority-<?= slug($ticket['priority']) ?>"><?= e($ticket['priority']) ?> priority</span>
            <span class="badge badge-neutral"><?= e($ticket['category']) ?></span>
        </div>
    </div>
    <?php if ($isAdmin && $ticket['status'] !== 'Resolved'): ?>
        <form method="post" data-confirm="Mark this ticket as resolved?">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="resolve">
            <button type="submit" class="btn btn-success">&#10003; Resolve Ticket</button>
        </form>
    <?php endif; ?>
</div>

<div class="ticket-layout">
    <!-- Conversation -->
    <section class="thread">
        <article class="message message-client">
            <header>
                <span class="avatar"><?= e(initials($ticket['customer_name'])) ?></span>
                <div>
                    <strong><?= e($ticket['customer_name']) ?></strong>
                    <small class="muted">opened this ticket · <?= e(fmt_date($ticket['created_at'])) ?></small>
                </div>
            </header>
            <div class="message-body"><?= nl2br(e($ticket['description'])) ?></div>
        </article>

        <?php foreach ($replies as $r): ?>
            <article class="message <?= $r['role'] === 'admin' ? 'message-staff' : 'message-client' ?>">
                <header>
                    <span class="avatar <?= $r['role'] === 'admin' ? 'avatar-admin' : '' ?>"><?= e(initials($r['name'])) ?></span>
                    <div>
                        <strong><?= e($r['name']) ?></strong>
                        <?php if ($r['role'] === 'admin'): ?><span class="badge badge-role badge-role-admin">IT Support</span><?php endif; ?>
                        <small class="muted"><?= e(fmt_date($r['created_at'])) ?></small>
                    </div>
                </header>
                <div class="message-body"><?= nl2br(e($r['message'])) ?></div>
            </article>
        <?php endforeach; ?>

        <!-- Reply form -->
        <form method="post" class="card reply-card" id="reply-form" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="reply">
            <label for="message"><?= $isAdmin ? 'Reply to customer' : 'Add a reply' ?></label>
            <?php if (!$isAdmin && $ticket['status'] === 'Resolved'): ?>
                <p class="muted small">This ticket is resolved. Replying will reopen it.</p>
            <?php endif; ?>
            <textarea id="message" name="message" rows="4" maxlength="3000" required
                      placeholder="<?= $isAdmin ? 'Write your response to the customer…' : 'Add more details or answer IT\'s question…' ?>"></textarea>
            <p class="field-error" hidden></p>
            <div class="reply-actions">
                <?php if ($isAdmin): ?>
                    <label class="inline-label">Status after reply
                        <select name="status_after">
                            <?php foreach (STATUSES as $s): ?>
                                <option value="<?= e($s) ?>" <?= $s === 'Pending' ? 'selected' : '' ?>><?= e($s) ?><?= $s === 'Pending' ? ' (awaiting customer)' : '' ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                <?php endif; ?>
                <button type="submit" class="btn btn-primary">Send Reply</button>
            </div>
        </form>
    </section>

    <!-- Side panel -->
    <aside class="side">
        <?php if ($isAdmin): ?>
            <section class="card">
                <h3>Manage Ticket</h3>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <?php foreach (STATUSES as $s): ?>
                            <option <?= $ticket['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label for="priority">Priority</label>
                    <select id="priority" name="priority">
                        <?php foreach (PRIORITIES as $p): ?>
                            <option <?= $ticket['priority'] === $p ? 'selected' : '' ?>><?= e($p) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-secondary btn-block">Save Changes</button>
                </form>
            </section>

            <section class="card">
                <h3>Customer</h3>
                <dl class="details">
                    <dt>Name</dt><dd><?= e($ticket['customer_name']) ?></dd>
                    <dt>Company</dt><dd><?= e($ticket['company_name']) ?></dd>
                    <dt>Email</dt><dd><a href="mailto:<?= e($ticket['customer_email']) ?>"><?= e($ticket['customer_email']) ?></a></dd>
                    <dt>Total tickets</dt><dd><?= $customerTicketCount ?></dd>
                </dl>
            </section>
        <?php endif; ?>

        <section class="card">
            <h3>Ticket Details</h3>
            <dl class="details">
                <dt>Ticket #</dt><dd class="mono"><?= ticket_no($ticketId) ?></dd>
                <dt>Category</dt><dd><?= e($ticket['category']) ?></dd>
                <dt>Extension</dt><dd class="mono"><?= e($ticket['extension_number']) ?></dd>
                <dt>Device</dt><dd><?= e($ticket['device_type']) ?></dd>
                <dt>Opened</dt><dd><?= e(fmt_date($ticket['created_at'])) ?></dd>
                <dt>Last update</dt><dd><?= e(fmt_date($ticket['updated_at'])) ?></dd>
                <?php if (!$isAdmin): ?>
                    <dt>Company</dt><dd><?= e($ticket['company_name']) ?></dd>
                <?php endif; ?>
            </dl>
        </section>
    </aside>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
