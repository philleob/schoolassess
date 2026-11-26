<?php
/**
 * app/Views/subscriptions.php
 * Expects: $title, $rows, $schools, $plans
 */
$rows    = $rows ?? [];
$schools = $schools ?? [];
$plans   = $plans ?? [];
?>
<div class="page-header">
    <div>
        <h2><?= htmlspecialchars($title ?? 'Subscriptions & Invoices', ENT_QUOTES, 'UTF-8') ?></h2>
        <p>Create invoices and track payments.</p>
    </div>
</div>

<!-- Create invoice -->
<div class="form-card" style="margin-bottom:20px">
    <form method="POST" class="form-grid">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Security::csrf(), ENT_QUOTES, 'UTF-8') ?>">
        <div class="form-group">
            <label>School</label>
            <select name="school_id" required>
                <option value="">— Select school —</option>
                <?php foreach ($schools as $s): ?>
                    <option value="<?= (int)$s['id'] ?>"><?= htmlspecialchars($s['name'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Plan</label>
            <select name="plan_id" required>
                <option value="">— Select plan —</option>
                <?php foreach ($plans as $p): ?>
                    <option value="<?= (int)$p['id'] ?>">
                        <?= htmlspecialchars($p['plan_name'], ENT_QUOTES, 'UTF-8') ?> — <?= number_format((float)$p['price_ugx']) ?> UGX
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Due date</label>
            <input type="date" name="due_date" value="<?= date('Y-m-d', strtotime('+30 days')) ?>">
        </div>
        <div class="form-actions" style="grid-column:1/-1">
            <button type="submit" class="btn btn-primary">Create Invoice</button>
        </div>
    </form>
</div>

<!-- List invoices -->
<div class="card">
    <h3>Invoices</h3>
    <?php if (empty($rows)): ?>
        <p class="empty-state">No invoices yet. Create one above.</p>
    <?php else: ?>
        <div style="overflow-x:auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Invoice #</th>
                        <th>School</th>
                        <th>Plan</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Due date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?= htmlspecialchars($r['invoice_number'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($r['school_name'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($r['plan_name'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= number_format((float)($r['amount_ugx'] ?? 0)) ?> UGX</td>
                            <td>
                                <span class="status-badge status-<?= htmlspecialchars($r['status'] ?? 'pending', ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars(ucfirst($r['status'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($r['due_date'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>