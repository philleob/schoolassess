<?php
/**
 * app/Views/inbox.php
 * Expects: $title, $messages
 */
$messages = $messages ?? [];
?>
<div class="page-header">
    <div>
        <h2><?= htmlspecialchars($title ?? 'Inbox', ENT_QUOTES, 'UTF-8') ?></h2>
        <p>Messages sent to you.</p>
    </div>
</div>

<div class="card">
    <?php if (empty($messages)): ?>
        <p class="empty-state">No messages yet.</p>
    <?php else: ?>
        <div style="overflow-x:auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>From</th>
                        <th>Subject</th>
                        <th>Received</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($messages as $m): ?>
                        <tr>
                            <td><?= htmlspecialchars($m['sender_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($m['subject'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars(date('d M Y H:i', strtotime($m['sent_at'] ?? $m['created_at'])), ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?php if (empty($m['read_at'])): ?>
                                    <span class="status-badge status-submitted">Unread</span>
                                <?php else: ?>
                                    <span class="status-badge status-published">Read</span>
                                <?php endif; ?>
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