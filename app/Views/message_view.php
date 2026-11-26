<?php
/**
 * app/Views/message_view.php
 * Expects: $title, $message
 */
$message = $message ?? [];
?>
<div class="page-header">
    <div>
        <h2><?= htmlspecialchars($message['subject'] ?? 'Message', ENT_QUOTES, 'UTF-8') ?></h2>
        <p>
            From <strong><?= htmlspecialchars($message['sender_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></strong>
            &middot;
            <?= htmlspecialchars(date('d M Y H:i', strtotime($message['sent_at'] ?? $message['created_at'])), ENT_QUOTES, 'UTF-8') ?>
        </p>
    </div>
    <a href="index.php?page=inbox" class="btn btn-outline">← Back to Inbox</a>
</div>

<div class="card">
    <div style="white-space:pre-wrap;line-height:1.7;font-size:14px">
        <?= htmlspecialchars($message['body'] ?? '', ENT_QUOTES, 'UTF-8') ?>
    </div>
</div>