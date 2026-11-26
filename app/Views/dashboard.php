<?php
/**
 * app/Views/dashboard.php
 * Expects: $title, $user, $stats, $workflow, $recent, $schoolName
 */
$role = $user['role'] ?? 'guest';
$displayName = $user['full_name'] ?? 'User';
$roleLabel = ucwords(str_replace('_', ' ', $role));
$isPlatform = $role === 'platform_admin';
$isParent = $role === 'parent';
$isLearner = $role === 'learner';
?>
<div class="page-header">
    <div>
        <h2><?= htmlspecialchars($title ?? 'Dashboard', ENT_QUOTES, 'UTF-8') ?></h2>
        <p>Welcome back, <strong><?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?></strong>
           <?php if (!$isPlatform): ?>
               · <?= htmlspecialchars($schoolName ?? 'School', ENT_QUOTES, 'UTF-8') ?>
           <?php endif; ?>
        </p>
    </div>
    <div class="page-header-actions">
        <span class="role-badge"><?= htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8') ?></span>
    </div>
</div>

<?php if ($isParent || $isLearner): ?>
    <!-- Parent / Learner simple view -->
    <div class="card">
        <h3>Your portal</h3>
        <p>Use the navigation links to view results, attendance, and announcements.</p>
        <?php if (!empty($recent)): ?>
            <h4>Recent activity</h4>
            <ul class="list-simple">
                <?php foreach ($recent as $row): ?>
                    <li>
                        <?= htmlspecialchars($row['action'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                        · <small><?= htmlspecialchars($row['created_at'] ?? '', ENT_QUOTES, 'UTF-8') ?></small>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

<?php else: ?>
    <!-- Stats grid (admin / teacher / platform) -->
    <?php if (!empty($stats)): ?>
        <div class="stats-grid">
            <?php foreach ($stats as $stat): ?>
                <div class="stat-card">
                    <div class="stat-icon"><?= htmlspecialchars($stat['icon'] ?? '●', ENT_QUOTES, 'UTF-8') ?></div>
                    <div class="stat-value"><?= htmlspecialchars((string)($stat['value'] ?? '0'), ENT_QUOTES, 'UTF-8') ?></div>
                    <div class="stat-label"><?= htmlspecialchars($stat['label'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="card empty-state">
            <p>No summary statistics available yet. Start by adding learners, staff, and classes.</p>
        </div>
    <?php endif; ?>

    <!-- Assessment workflow summary (for non-platform) -->
    <?php if (!$isPlatform): ?>
        <div class="card">
            <h3>Assessment workflow</h3>
            <?php if (!empty($workflow)): ?>
                <table class="table">
                    <thead>
                        <tr><th>Status</th><th>Count</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($workflow as $row): ?>
                        <tr>
                            <td>
                                <span class="status-badge status-<?= htmlspecialchars(strtolower($row['status'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars(ucfirst($row['status'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td><?= (int)($row['total'] ?? 0) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p class="empty-state">No assessments created yet. Go to <strong>Assessments → Create</strong> to start.</p>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- Platform-only quick actions -->
    <?php if ($isPlatform): ?>
        <div class="card">
            <h3>Platform quick actions</h3>
            <div class="action-grid">
                <a class="action-btn" href="index.php?page=platform_schools&action=create">Onboard a school</a>
                <a class="action-btn" href="index.php?page=plans">Manage plans</a>
                <a class="action-btn" href="index.php?page=subscriptions">View invoices</a>
                <a class="action-btn" href="index.php?page=audit">Audit log</a>
            </div>
        </div>
    <?php endif; ?>

    <!-- Recent activity -->
    <div class="card">
        <h3>Recent activity</h3>
        <?php if (!empty($recent)): ?>
            <table class="table">
                <thead>
                    <tr><th>Action</th><th>Entity</th><th>By</th><th>When</th></tr>
                </thead>
                <tbody>
                <?php foreach ($recent as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['action'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($row['entity'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($row['full_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><small><?= htmlspecialchars($row['created_at'] ?? '', ENT_QUOTES, 'UTF-8') ?></small></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="empty-state">No activity recorded yet.</p>
        <?php endif; ?>
    </div>
<?php endif; ?>