<?php
/**
 * app/Views/fees.php
 * Record fee payments.
 * Expects: $learners, $terms, $payments
 */
$learners = $learners ?? [];
$terms = $terms ?? [];
$payments = $payments ?? [];
?>
<div class="page-header">
    <div>
        <h2>School fees</h2>
        <p>Record payments and view fee history.</p>
    </div>
</div>

<div class="form-card" style="margin-bottom:20px">
    <h3 style="margin:0 0 16px">Record a payment</h3>
    <form method="POST" class="form-grid">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Security::csrf(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="fee_action" value="pay">

        <div class="form-group">
            <label>Learner</label>
            <select name="learner_id" required>
                <option value="">— Select —</option>
                <?php foreach ($learners as $l): ?>
                    <option value="<?= (int)$l['id'] ?>"><?= htmlspecialchars($l['label'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Term</label>
            <select name="term_id" required>
                <option value="">— Select —</option>
                <?php foreach ($terms as $t): ?>
                    <option value="<?= (int)$t['id'] ?>"><?= htmlspecialchars($t['label'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Amount (UGX)</label>
            <input type="number" name="amount" min="1" step="1" required>
        </div>

        <div class="form-group">
            <label>Payment date</label>
            <input type="date" name="payment_date" value="<?= date('Y-m-d') ?>" required>
        </div>

        <div class="form-group">
            <label>Method</label>
            <select name="method">
                <option value="cash">Cash</option>
                <option value="bank">Bank</option>
                <option value="mobile_money">Mobile Money</option>
                <option value="cheque">Cheque</option>
            </select>
        </div>

        <div class="form-group">
            <label>Reference (optional)</label>
            <input type="text" name="reference" placeholder="Receipt / transaction ID">
        </div>

        <div class="form-actions" style="grid-column:1/-1">
            <button type="submit" class="btn btn-primary">Record payment</button>
        </div>
    </form>
</div>

<div class="card">
    <h3>Recent payments</h3>
    <?php if (empty($payments)): ?>
        <p class="empty-state">No payments recorded yet.</p>
    <?php else: ?>
        <div style="overflow-x:auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Learner</th>
                        <th>Term</th>
                        <th style="text-align:right">Amount</th>
                        <th>Method</th>
                        <th>Reference</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($payments as $p): ?>
                        <tr>
                            <td><?= htmlspecialchars($p['payment_date'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($p['admission_no'] . ' · ' . $p['first_name'] . ' ' . $p['last_name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($p['term_name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td style="text-align:right"><?= number_format((float)$p['amount']) ?> UGX</td>
                            <td><?= htmlspecialchars(ucfirst(str_replace('_', ' ', $p['method'])), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($p['reference'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>