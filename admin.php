<?php
/**
 * admin.php — IT Administrator dashboard.
 * Shows ALL customer tickets, statistics and a simple chart.
 */
require_once __DIR__ . '/includes/functions.php';
$user = require_login('admin');   // clients are bounced back to their dashboard

$stats = ticket_stats($pdo);

// Tickets per category for the bar chart (all numbers come from the database).
$byCategory = array_fill_keys(CATEGORIES, 0);
foreach ($pdo->query('SELECT category, COUNT(*) AS total FROM tickets GROUP BY category') as $row) {
    $byCategory[$row['category']] = (int) $row['total'];
}
arsort($byCategory);
$maxCat = max(1, max($byCategory));

// Open work by priority (everything that isn't resolved).
$byPriority = array_fill_keys(array_reverse(PRIORITIES), 0);
foreach ($pdo->query("SELECT priority, COUNT(*) AS total FROM tickets WHERE status <> 'Resolved' GROUP BY priority") as $row) {
    $byPriority[$row['priority']] = (int) $row['total'];
}

// All tickets with customer info. Unresolved first, then most urgent, then newest.
$tickets = $pdo->query(
    "SELECT t.id, t.subject, t.category, t.priority, t.status, t.updated_at, t.extension_number,
            u.name AS customer_name, u.company_name,
            -- Who wrote the most recent reply? (used for the \"Customer replied\" tag)
            (SELECT u2.role FROM ticket_replies r JOIN users u2 ON u2.id = r.user_id
              WHERE r.ticket_id = t.id ORDER BY r.created_at DESC, r.id DESC LIMIT 1) AS last_reply_role
       FROM tickets t
       JOIN users u ON u.id = t.user_id
   ORDER BY (t.status = 'Resolved'),
            FIELD(t.priority, 'Critical', 'High', 'Medium', 'Low'),
            t.updated_at DESC"
)->fetchAll();

$companies = array_unique(array_column($tickets, 'company_name'));
sort($companies);

$pageTitle = 'IT Dashboard';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>IT Support Dashboard</h1>
        <p class="muted">All customer tickets · <?= count($companies) ?> customer compan<?= count($companies) === 1 ? 'y' : 'ies' ?></p>
    </div>
</div>

<section class="stats-grid stats-5">
    <!-- Clicking a card filters the table below (see app.js). "Total" clears the filter. -->
    <button type="button" class="stat-card stat-total" data-stat-filter="" title="Show all tickets">
        <span class="stat-label">Total</span>
        <span class="stat-value"><?= $stats['Total'] ?></span>
    </button>
    <?php foreach (STATUSES as $status): ?>
        <button type="button" class="stat-card stat-<?= slug($status) ?>" data-stat-filter="<?= e($status) ?>" title="Show <?= e($status) ?> tickets">
            <span class="stat-label"><?= e($status) ?></span>
            <span class="stat-value"><?= $stats[$status] ?></span>
        </button>
    <?php endforeach; ?>
</section>


<section class="card">
    <div class="toolbar">
        <input type="search" class="input-search" placeholder="Search ticket #, subject, customer, company or extension…" data-filter-search aria-label="Search tickets">
        <select data-filter="status" aria-label="Filter by status">
            <option value="">All statuses</option>
            <?php foreach (STATUSES as $s): ?><option><?= e($s) ?></option><?php endforeach; ?>
        </select>
        <select data-filter="priority" aria-label="Filter by priority">
            <option value="">All priorities</option>
            <?php foreach (PRIORITIES as $p): ?><option><?= e($p) ?></option><?php endforeach; ?>
        </select>
        <select data-filter="category" aria-label="Filter by category">
            <option value="">All categories</option>
            <?php foreach (CATEGORIES as $c): ?><option><?= e($c) ?></option><?php endforeach; ?>
        </select>
        <select data-filter="company" aria-label="Filter by company">
            <option value="">All companies</option>
            <?php foreach ($companies as $co): ?><option><?= e($co) ?></option><?php endforeach; ?>
        </select>
    </div>

    <div class="table-wrap">
        <table class="table" data-filter-table>
            <thead>
            <tr>
                <th>Ticket</th>
                <th>Subject</th>
                <th>Customer</th>
                <th>Category</th>
                <th>Priority</th>
                <th>Status</th>
                <th>Updated</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($tickets as $t): ?>
                <?php $critical = $t['priority'] === 'Critical' && $t['status'] !== 'Resolved'; ?>
                <tr class="row-link<?= $critical ? ' row-critical' : '' ?>" data-href="ticket.php?id=<?= (int) $t['id'] ?>"
                    data-status="<?= e($t['status']) ?>" data-priority="<?= e($t['priority']) ?>"
                    data-category="<?= e($t['category']) ?>" data-company="<?= e($t['company_name']) ?>">
                    <td class="mono"><a href="ticket.php?id=<?= (int) $t['id'] ?>"><?= ticket_no($t['id']) ?></a></td>
                    <td>
                        <span class="subject"><?= e($t['subject']) ?></span>
                        <?php if ($t['status'] !== 'Resolved' && $t['last_reply_role'] === 'client'): ?>
                            <span class="tag-action">Customer replied</span>
                        <?php endif; ?>
                        <small class="muted">Ext. <?= e($t['extension_number']) ?></small>
                    </td>
                    <td><strong><?= e($t['customer_name']) ?></strong><small class="muted"><?= e($t['company_name']) ?></small></td>
                    <td><?= e($t['category']) ?></td>
                    <td><span class="badge priority-<?= slug($t['priority']) ?>"><?= e($t['priority']) ?></span></td>
                    <td><span class="badge status-<?= slug($t['status']) ?>"><?= e($t['status']) ?></span></td>
                    <td class="nowrap" title="<?= e(fmt_date($t['updated_at'])) ?>"><?= time_ago($t['updated_at']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="no-results" hidden>No tickets match your filters.</p>
</section>

<section class="chart-grid">
    <div class="card">
        <h3>Tickets by Category</h3>
        <div class="bar-chart">
            <?php foreach ($byCategory as $cat => $count): ?>
                <div class="bar-row">
                    <span class="bar-label"><?= e($cat) ?></span>
                    <span class="bar-track"><span class="bar-fill" style="width: <?= round($count / $maxCat * 100) ?>%"></span></span>
                    <span class="bar-value"><?= $count ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="card">
        <h3>Unresolved by Priority</h3>
        <div class="priority-list">
            <?php foreach ($byPriority as $p => $count): ?>
                <div class="priority-item">
                    <span class="badge priority-<?= slug($p) ?>"><?= e($p) ?></span>
                    <span class="priority-count"><?= $count ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        <p class="muted small">Critical tickets are outages where customers can't make or receive calls.</p>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
