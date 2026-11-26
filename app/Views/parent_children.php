<?php
/**
 * app/Views/parent_children.php
 * Expects: $title, $children
 */
?>
<div class="page-header">
    <div>
        <h2><?= htmlspecialchars($title ?? 'My children', ENT_QUOTES, 'UTF-8') ?></h2>
        <p>Your children and their classes.</p>
    </div>
</div>

<?php if (empty($children)): ?>
    <div class="card"><p class="empty-state">No children linked to your account yet. Contact your school administrator.</p></div>
<?php else: ?>
    <div class="stats-grid">
        <?php foreach ($children as $c): ?>
            <div class="card">
                <h3><?= htmlspecialchars($c['first_name'] . ' ' . $c['last_name'], ENT_QUOTES, 'UTF-8') ?></h3>
                <p><strong>Admission No:</strong> <?= htmlspecialchars($c['admission_no'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
                <p><strong>Class:</strong> <?= htmlspecialchars($c['class_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>