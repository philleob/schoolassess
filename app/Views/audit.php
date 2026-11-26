<?php
/**
 * app/Views/audit.php
 * Expects: $title, $rows
 */
?>
<div class="page-header">
    <div>
        <h2><?= htmlspecialchars($title ?? 'Audit trail', ENT_QUOTES, 'UTF-8') ?></h2>
        <p>Recent activity logged by the system.</p>
    </div>
</div>

<div class="card">
    <?php if (empty($rows)): ?>
        <p class="empty-state">No audit entries.</p>
    <?php else: ?>
        <div style="overflow-x:auto">
            <table class="table">
                <thead>
                    <tr><th>When</th><th>Action</th><th>Entity</th><th>By</th><th>Details</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?= htmlspecialchars($r['created_at'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($r['action'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($r['entity'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($r['full_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars(is_string($r['details'] ?? '') ? $r['details'] : json_encode($r['details'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>