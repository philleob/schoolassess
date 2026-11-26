<?php
/**
 * app/Views/communication.php
 * Send and view messages.
 * Expects: $title, $classes, $messages
 */
$classes  = $classes ?? [];
$messages = $messages ?? [];
?>
<div class="page-header">
    <div>
        <h2><?= htmlspecialchars($title ?? 'Communication centre', ENT_QUOTES, 'UTF-8') ?></h2>
        <p>Send announcements and messages to staff, learners and parents.</p>
    </div>
    <a href="index.php?page=inbox" class="btn btn-outline">View Inbox</a>
</div>

<div class="form-card" style="margin-bottom:20px">
    <h3 style="margin:0 0 16px">New message</h3>
    <form method="POST" class="form-grid">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Security::csrf(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="comm_action" value="send">

        <div class="form-group">
            <label>Audience</label>
            <select name="audience" required>
                <option value="all">Everyone</option>
                <option value="teachers">Teachers &amp; staff</option>
                <option value="learners">Learners</option>
                <option value="parents">Parents</option>
                <option value="class">Specific class</option>
            </select>
        </div>

        <div class="form-group">
            <label>Class (if audience is "Specific class")</label>
            <select name="class_id">
                <option value="">— Select class —</option>
                <?php foreach ($classes as $c): ?>
                    <option value="<?= (int)$c['id'] ?>"><?= htmlspecialchars($c['class_name'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Channel</label>
            <select name="channel" required>
                <option value="in_app">In-app only</option>
                <option value="email">Email</option>
                <option value="sms">SMS</option>
                <option value="all">All channels</option>
            </select>
        </div>

        <div class="form-group" style="grid-column:1/-1">
            <label>Subject</label>
            <input type="text" name="subject" required placeholder="e.g., Term 2 opening date">
        </div>

        <div class="form-group" style="grid-column:1/-1">
            <label>Message</label>
            <textarea name="body" rows="5" required placeholder="Type your message here..."></textarea>
        </div>

        <div class="form-actions" style="grid-column:1/-1">
            <button type="submit" class="btn btn-primary">Send message</button>
        </div>
    </form>
</div>

<div class="card">
    <h3>Recent messages</h3>
    <?php if (empty($messages)): ?>
        <p class="empty-state">No messages sent yet. Compose one above.</p>
    <?php else: ?>
        <div style="overflow-x:auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Subject</th>
                        <th>Audience</th>
                        <th>Channel</th>
                        <th>Recipients</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($messages as $m): ?>
                        <tr>
                            <td><?= htmlspecialchars(date('d M Y H:i', strtotime($m['sent_at'] ?? $m['created_at'])), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($m['subject'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars(ucfirst($m['audience']), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars(ucfirst(str_replace('_', ' ', $m['channel'])), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= (int)($m['recipient_count'] ?? 0) ?></td>
                            <td>
                                <span class="status-badge status-<?= ($m['status'] ?? '') === 'sent' ? 'active' : 'draft' ?>">
                                    <?= htmlspecialchars(ucfirst($m['status'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td>
                                <a class="btn btn-sm btn-outline" href="index.php?page=message_view&id=<?= (int)$m['id'] ?>">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>