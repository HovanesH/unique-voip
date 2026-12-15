<?php
/**
 * dashboard.php — Client dashboard.
 * Shows ONLY the logged-in client's tickets and statistics.
 */
require_once __DIR__ . '/includes/functions.php';
$user = require_login('client');

// Statistics come straight from the database.
$stats = ticket_stats($pdo, (int) $user['id']);

// Only this client's tickets (ownership enforced by WHERE user_id = ?).
$stmt = $pdo->prepare(
    'SELECT t.id, t.subject, t.category, t.priority, t.status, t.created_at, t.updated_at,
            (SELECT COUNT(*) FROM ticket_replies r WHERE r.ticket_id = t.id) AS reply_count,
            -- Who wrote the most recent reply? (used for the "Awaiting your reply" tag)
            (SELECT u.role FROM ticket_replies r JOIN users u ON u.id = r.user_id
              WHERE r.ticket_id = t.id ORDER BY r.created_at DESC, r.id DESC LIMIT 1) AS last_reply_role
       FROM tickets t
      WHERE t.user_id = ?
   ORDER BY (t.status = \'Resolved\'), t.updated_at DESC'
);
$stmt->execute([$user['id']]);
$tickets = $stmt->fetchAll();

$pageTitle = 'My Tickets';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>My Support Tickets</h1>
        <p class="muted"><?= e($user['company_name']) ?> · <?= $stats['Total'] ?> ticket<?= $stats['Total'] === 1 ? '' : 's' ?> total</p>
    </div>
    <a href="new-ticket.php" class="btn btn-primary">+ New Ticket</a>
</div>

<section class="stats-grid stats-4">
    <?php foreach (STATUSES as $status): ?>
        <!-- Clicking a card filters the table below (see app.js) -->
        <button type="button" class="stat-card stat-<?= slug($status) ?>" data-stat-filter="<?= e($status) ?>" title="Show <?= e($status) ?> tickets">
            <span class="stat-label"><?= e($status) ?></span>
            <span class="stat-value"><?= $stats[$status] ?></span>
        </button>
    <?php endforeach; ?>
</section>

<section class="card">
    <div class="toolbar">
        <input type="search" class="input-search" placeholder="Search by ticket #, subject or category…" data-filter-search aria-label="Search tickets">
        <select data-filter="status" aria-label="Filter by status">
            <option value="">All statuses</option>
            <?php foreach (STATUSES as $s): ?><option><?= e($s) ?></option><?php endforeach; ?>
        </select>
        <select data-filter="category" aria-label="Filter by category">
            <option value="">All categories</option>
            <?php foreach (CATEGORIES as $c): ?><option><?= e($c) ?></option><?php endforeach; ?>
        </select>
    </div>

    <?php if (!$tickets): ?>
        <div class="empty">
            <p>You haven't submitted any tickets yet.</p>
            <a href="new-ticket.php" class="btn btn-primary">Submit your first ticket</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table" data-filter-table>
                <thead>
                <tr>
                    <th>Ticket</th>
                    <th>Subject</th>
                    <th>Category</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Last update</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($tickets as $t): ?>
                    <tr class="row-link" data-href="ticket.php?id=<?= (int) $t['id'] ?>"
                        data-status="<?= e($t['status']) ?>" data-category="<?= e($t['category']) ?>">
                        <td class="mono"><a href="ticket.php?id=<?= (int) $t['id'] ?>"><?= ticket_no($t['id']) ?></a></td>
                        <td>
                            <span class="subject"><?= e($t['subject']) ?></span>
                            <?php if ($t['status'] !== 'Resolved' && $t['last_reply_role'] === 'admin'): ?>
                                <span class="tag-action">Awaiting your reply</span>
                            <?php endif; ?>
                            <?php if ($t['reply_count'] > 0): ?>
                                <small class="muted"><?= (int) $t['reply_count'] ?> repl<?= $t['reply_count'] == 1 ? 'y' : 'ies' ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?= e($t['category']) ?></td>
                        <td><span class="badge priority-<?= slug($t['priority']) ?>"><?= e($t['priority']) ?></span></td>
                        <td><span class="badge status-<?= slug($t['status']) ?>"><?= e($t['status']) ?></span></td>
                        <td class="nowrap" title="<?= e(fmt_date($t['updated_at'])) ?>"><?= time_ago($t['updated_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="no-results" hidden>No tickets match your search.</p>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
