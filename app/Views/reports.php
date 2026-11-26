<?php
/**
 * app/Views/reports.php
 * Learner report generator — choose a learner and term.
 * Expects: $title, $learners, $terms
 */
$learners = $learners ?? [];
$terms = $terms ?? [];
?>
<div class="page-header">
    <div>
        <h2><?= htmlspecialchars($title ?? 'Reports', ENT_QUOTES, 'UTF-8') ?></h2>
        <p>Select a learner and term to generate a report card snapshot.</p>
    </div>
</div>

<div class="card" style="margin-bottom:20px">
    <h3 style="margin:0 0 16px">Generate report</h3>
    <form method="POST" action="index.php?page=reports" class="form-grid">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Security::csrf(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="snapshot" value="1">

        <div class="form-group">
            <label for="learner_id">Learner</label>
            <select id="learner_id" name="learner_id" required>
                <option value="">— Select learner —</option>
                <?php foreach ($learners as $l): ?>
                    <option value="<?= (int)$l['id'] ?>">
                        <?= htmlspecialchars(($l['admission_no'] ?? '') . ' · ' . ($l['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="term_id">Term</label>
            <select id="term_id" name="term_id" required>
                <option value="">— Select term —</option>
                <?php foreach ($terms as $t): ?>
                    <option value="<?= (int)$t['id'] ?>"><?= htmlspecialchars($t['label'] ?? '', ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-actions" style="grid-column:1/-1">
            <button type="submit" class="btn btn-primary">Generate Report Card</button>
        </div>
    </form>
</div>

<?php if (empty($learners)): ?>
    <div class="card">
        <p class="empty-state">No learners available. Add learners to the system first.</p>
    </div>
<?php endif; ?>