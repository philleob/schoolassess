<?php
/**
 * app/Views/budget.php
 * Budget module: categories, entries, summary.
 * Expects: $title, $categories, $entries, $years, $terms, $totalIncome, $totalExpense, $balance
 */
?>
<div class="page-header">
    <div>
        <h2><?= htmlspecialchars($title ?? 'School budget', ENT_QUOTES, 'UTF-8') ?></h2>
        <p>Track income and expenses for the school.</p>
    </div>
</div>

<!-- Summary cards -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon" style="color:var(--sb-success)">↑</div>
        <div class="stat-value"><?= number_format($totalIncome, 0) ?></div>
        <div class="stat-label">Total income (UGX)</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="color:var(--sb-danger)">↓</div>
        <div class="stat-value"><?= number_format($totalExpense, 0) ?></div>
        <div class="stat-label">Total expenses (UGX)</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="color:var(--sb-accent)">₵</div>
        <div class="stat-value" style="color:<?= $balance >= 0 ? 'var(--sb-success)' : 'var(--sb-danger)' ?>">
            <?= number_format($balance, 0) ?>
        </div>
        <div class="stat-label">Balance (UGX)</div>
    </div>
</div>

<!-- Category form -->
<div class="card">
    <h3>Add category</h3>
    <form method="POST" class="form-grid">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Security::csrf(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="budget_action" value="save_category">
        <div class="form-group">
            <label>Category name</label>
            <input type="text" name="category_name" required placeholder="e.g., School fees, Salaries">
        </div>
        <div class="form-group">
            <label>Type</label>
            <select name="category_type" required>
                <option value="income">Income</option>
                <option value="expense">Expense</option>
            </select>
        </div>
        <div class="form-actions" style="grid-column:1/-1">
            <button type="submit" class="btn btn-primary">Create Category</button>
        </div>
    </form>
</div>

<!-- Entry form -->
<div class="card">
    <h3>Add budget entry</h3>
    <form method="POST" class="form-grid">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Security::csrf(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="budget_action" value="save_entry">
        <div class="form-group">
            <label>Category</label>
            <select name="category_id" required>
                <option value="">— Select —</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int)$c['id'] ?>">
                        [<?= htmlspecialchars(ucfirst($c['type']), ENT_QUOTES, 'UTF-8') ?>]
                        <?= htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Description</label>
            <input type="text" name="description" required placeholder="e.g., Term 1 fees collection">
        </div>
        <div class="form-group">
            <label>Amount (UGX)</label>
            <input type="number" name="amount" required min="1" step="1">
        </div>
        <div class="form-group">
            <label>Entry date</label>
            <input type="date" name="entry_date" required value="<?= date('Y-m-d') ?>">
        </div>
        <div class="form-group">
            <label>Academic year (optional)</label>
            <select name="academic_year_id">
                <option value="">— None —</option>
                <?php foreach ($years as $y): ?>
                    <option value="<?= (int)$y['id'] ?>"><?= htmlspecialchars($y['year_name'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Term (optional)</label>
            <select name="term_id">
                <option value="">— None —</option>
                <?php foreach ($terms as $t): ?>
                    <option value="<?= (int)$t['id'] ?>"><?= htmlspecialchars($t['label'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-actions" style="grid-column:1/-1">
            <button type="submit" class="btn btn-primary">Save Entry</button>
        </div>
    </form>
</div>

<!-- Entries table -->
<div class="card">
    <h3>Budget entries</h3>
    <?php if (empty($entries)): ?>
        <p class="empty-state">No budget entries yet. Add a category and then record an entry.</p>
    <?php else: ?>
        <div style="overflow-x:auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Category</th>
                        <th>Type</th>
                        <th>Description</th>
                        <th>Year</th>
                        <th>Term</th>
                        <th style="text-align:right">Amount (UGX)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($entries as $e):
                        $isIncome = $e['category_type'] === 'income';
                    ?>
                        <tr>
                            <td><?= htmlspecialchars($e['entry_date'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($e['category_name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <span class="status-badge <?= $isIncome ? 'status-approved' : 'status-returned' ?>">
                                    <?= htmlspecialchars(ucfirst($e['category_type']), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($e['description'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($e['year_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($e['term_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                            <td style="text-align:right;color:<?= $isIncome ? 'var(--sb-success)' : 'var(--sb-danger)' ?>;font-weight:600">
                                <?= ($isIncome ? '+' : '−') . number_format((float)$e['amount'], 0) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>