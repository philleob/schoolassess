<?php
/**
 * app/Views/platform_schools.php
 * Expects: $title, $rows
 */
$rows = $rows ?? [];
?>
<div class="page-header">
    <div>
        <h2><?= htmlspecialchars($title ?? 'Platform schools', ENT_QUOTES, 'UTF-8') ?></h2>
        <p>All schools on the platform.</p>
    </div>
    <a class="btn btn-primary" href="index.php?page=platform_schools&action=create">+ Onboard School</a>
</div>

<div class="card">
    <?php if (empty($rows)): ?>
        <p class="empty-state">No schools yet. Click <strong>+ Onboard School</strong> to add one.</p>
    <?php else: ?>
        <div style="overflow-x:auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Name</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Users</th>
                        <th>Subscription</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?= htmlspecialchars($r['school_code'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($r['name'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars(ucfirst($r['school_type'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <span class="status-badge status-<?= htmlspecialchars($r['status'] ?? 'inactive', ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars(ucfirst($r['status'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td><?= (int)($r['user_count'] ?? 0) ?></td>
                            <td><?= htmlspecialchars($r['subscription_expires_at'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="list-actions">
                                <?php if (($r['status'] ?? '') === 'active'): ?>
                                    <form method="POST" action="index.php?page=platform_schools&action=suspend" style="display:inline">
                                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Security::csrf(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                        <button class="btn btn-sm btn-outline" type="submit">Suspend</button>
                                    </form>
                                <?php else: ?>
                                    <form method="POST" action="index.php?page=platform_schools&action=activate" style="display:inline">
                                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Security::csrf(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                        <button class="btn btn-sm btn-primary" type="submit">Activate</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>