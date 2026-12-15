<?php
/**
 * new-ticket.php — Clients submit a new support ticket.
 * JavaScript checks the form first; PHP checks it again (never trust the browser).
 */
require_once __DIR__ . '/includes/functions.php';
$user = require_login('client');

$errors = [];
$old = ['subject' => '', 'category' => '', 'priority' => 'Medium', 'extension_number' => '', 'device_type' => '', 'description' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    foreach ($old as $key => $default) {
        $old[$key] = trim((string) ($_POST[$key] ?? ''));
    }

    // ---- Server-side validation ----
    $len = fn($s) => mb_strlen($s);
    if ($len($old['subject']) < 5 || $len($old['subject']) > 150) {
        $errors['subject'] = 'Subject must be 5–150 characters.';
    }
    if (!in_array($old['category'], CATEGORIES, true)) {
        $errors['category'] = 'Please choose an issue category.';
    }
    if (!in_array($old['priority'], PRIORITIES, true)) {
        $errors['priority'] = 'Please choose a priority.';
    }
    if (!preg_match('/^\d{2,6}$/', $old['extension_number'])) {
        $errors['extension_number'] = 'Extension must be 2–6 digits (e.g. 101).';
    }
    if (!in_array($old['device_type'], DEVICES, true)) {
        $errors['device_type'] = 'Please choose a device type.';
    }
    if ($len($old['description']) < 20 || $len($old['description']) > 3000) {
        $errors['description'] = 'Please describe the issue in 20–3000 characters.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            'INSERT INTO tickets (user_id, subject, category, description, extension_number, device_type, priority, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $user['id'], $old['subject'], $old['category'], $old['description'],
            $old['extension_number'], $old['device_type'], $old['priority'],
            'Open',
        ]);
        $newId = (int) $pdo->lastInsertId();

        flash('Ticket ' . ticket_no($newId) . ' submitted. Our IT team will respond shortly.');
        redirect('ticket.php?id=' . $newId);
    }
}

$pageTitle = 'New Ticket';
require __DIR__ . '/includes/header.php';

/** Small helper to print a field's error message. */
function field_error(array $errors, string $field): string
{
    return isset($errors[$field]) ? '<p class="field-error">' . e($errors[$field]) . '</p>' : '<p class="field-error" hidden></p>';
}
?>

<div class="page-head">
    <div>
        <a href="dashboard.php" class="back-link">&larr; Back to my tickets</a>
        <h1>Submit a Support Ticket</h1>
        <p class="muted">Tell us what's happening and our IT team will get on it.</p>
    </div>
</div>

<?php if ($errors): ?>
    <div class="alert alert-error" role="alert">Please fix the highlighted fields below.</div>
<?php endif; ?>

<div class="form-layout">
    <form method="post" action="new-ticket.php" class="card form-card" id="ticket-form" novalidate>
        <?= csrf_field() ?>

        <div class="field <?= isset($errors['subject']) ? 'has-error' : '' ?>">
            <label for="subject">Subject</label>
            <input type="text" id="subject" name="subject" maxlength="150" required
                   value="<?= e($old['subject']) ?>" placeholder="e.g. Calls dropping after 30 seconds">
            <?= field_error($errors, 'subject') ?>
        </div>

        <div class="field-row">
            <div class="field <?= isset($errors['category']) ? 'has-error' : '' ?>">
                <label for="category">Issue category</label>
                <select id="category" name="category" required>
                    <option value="">Select a category…</option>
                    <?php foreach (CATEGORIES as $c): ?>
                        <option <?= $old['category'] === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'category') ?>
            </div>
            <div class="field <?= isset($errors['priority']) ? 'has-error' : '' ?>">
                <label for="priority">Priority</label>
                <select id="priority" name="priority" required>
                    <?php foreach (PRIORITIES as $p): ?>
                        <option <?= $old['priority'] === $p ? 'selected' : '' ?>><?= e($p) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'priority') ?>
            </div>
        </div>

        <div class="field-row">
            <div class="field <?= isset($errors['extension_number']) ? 'has-error' : '' ?>">
                <label for="extension_number">Extension number</label>
                <input type="text" id="extension_number" name="extension_number" inputmode="numeric"
                       maxlength="6" required value="<?= e($old['extension_number']) ?>" placeholder="e.g. 101">
                <?= field_error($errors, 'extension_number') ?>
            </div>
            <div class="field <?= isset($errors['device_type']) ? 'has-error' : '' ?>">
                <label for="device_type">Device type</label>
                <select id="device_type" name="device_type" required>
                    <option value="">Select a device…</option>
                    <?php foreach (DEVICES as $d): ?>
                        <option <?= $old['device_type'] === $d ? 'selected' : '' ?>><?= e($d) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'device_type') ?>
            </div>
        </div>

        <div class="field <?= isset($errors['description']) ? 'has-error' : '' ?>">
            <label for="description">Describe the issue</label>
            <textarea id="description" name="description" rows="7" maxlength="3000" required
                      placeholder="When did it start? Which phones are affected? What happens exactly?"><?= e($old['description']) ?></textarea>
            <div class="field-foot">
                <?= field_error($errors, 'description') ?>
                <small class="muted char-count" data-for="description">0 / 3000</small>
            </div>
        </div>

        <div class="form-actions">
            <a href="dashboard.php" class="btn btn-ghost">Cancel</a>
            <button type="submit" class="btn btn-primary">Submit Ticket</button>
        </div>
    </form>

    <aside class="card tips-card">
        <h3>Tips for a faster fix</h3>
        <ul>
            <li><strong>Dropped calls:</strong> note roughly when calls drop (e.g. after 30 seconds).</li>
            <li><strong>Audio problems:</strong> tell us who can't hear whom.</li>
            <li><strong>Device issues:</strong> tell us what the phone's screen shows.</li>
            <li><strong>Critical</strong> priority is for outages where you can't make or receive calls.</li>
        </ul>
    </aside>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
