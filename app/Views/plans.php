<?php
/**
 * app/Views/plans.php
 * Expects: $title, $rows
 */
$rows = $rows ?? [];
?>
<div class="page-header">
    <div>
        <h2><?= htmlspecialchars($title ?? 'Subscription Plans', ENT_QUOTES, 'UTF-8') ?></h2>
        <p>Manage the plans offered to schools.</p>
    </div>
</div>

<!-- Create plan -->
<div class="form-card" style="margin-bottom:20px">
    <form method="POST" class="form-grid">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Security::csrf(), ENT_QUOTES, 'UTF-8') ?>">
        <div class="form-group">
            <label>Plan name</label>
            <input type="text" name="plan_name" required placeholder="e.g., Starter, Growth, Enterprise">
        </div>
        <div class="form-group">
            <label>Price (UGX)</label>
            <input type="number" name="price_ugx" min="0" step="1000" required>
        </div>
        <div class="form-group">
            <label>Billing cycle</label>
            <select name="billing_cycle" required>
                <option value="monthly">Monthly</option>
                <option value="termly">Termly</option>
                <option value="annually">Annually</option>
            </select>
        </div>
        <div class="form-group">
            <label>Learner limit (optional)</label>
            <input type="number" name="learner_limit" min="1" placeholder="Leave empty for unlimited">
        </div>
        <div class="form-actions" style="grid-column:1/-1">
            <button type="submit" class="btn btn-primary">Create Plan</button>
        </div>
    </form>
</div>

<!-- List plans -->
<div class="card">
    <h3>Existing plans</h3>
    <?php if (empty($rows)): ?>
        <p class="empty-state">No plans yet. Create one above.</p>
    <?php else: ?>
        <div style="overflow-x:auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Price</th>
                        <th>Billing cycle</th>
                        <th>Learner limit</th>
                        <th>Active</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?= htmlspecialchars($r['plan_name'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= number_format((float)($r['price_ugx'] ?? 0)) ?> UGX</td>
                            <td><?= htmlspecialchars(ucfirst($r['billing_cycle'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= $r['learner_limit'] !== null ? (int)$r['learner_limit'] : 'Unlimited' ?></td>
                            <td>
                                <span class="status-badge status-<?= !empty($r['active']) ? 'active' : 'inactive' ?>">
                                    <?= !empty($r['active']) ? 'Yes' : 'No' ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>