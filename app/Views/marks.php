<?php
/**
 * app/Views/marks.php
 * Expects: $title, $assessment, $learners, $marks
 */
?>
<div class="page-header">
    <div>
        <h2><?= htmlspecialchars($title ?? 'Enter marks', ENT_QUOTES, 'UTF-8') ?></h2>
        <p><?= htmlspecialchars($assessment['title'] ?? '', ENT_QUOTES, 'UTF-8') ?> — Max <?= (float)($assessment['max_score'] ?? 0) ?></p>
    </div>
    <a href="index.php?page=assessments" class="btn btn-outline">← Back</a>
</div>

<form method="POST" class="card">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Security::csrf(), ENT_QUOTES, 'UTF-8') ?>">
    <?php if (empty($learners)): ?>
        <p class="empty-state">No active learners in this class.</p>
    <?php else: ?>
        <table class="table">
            <thead>
                <tr>
                    <th>Admission No.</th>
                    <th>Learner</th>
                    <th>Score (max <?= (float)$assessment['max_score'] ?>)</th>
                    <th>Comment</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($learners as $l):
                    $lid = (int)$l['id'];
                    $existing = $marks[$lid] ?? [];
                ?>
                    <tr>
                        <td><?= htmlspecialchars($l['admission_no'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($l['first_name'] . ' ' . $l['last_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <input type="number" name="score[<?= $lid ?>]" step="0.01" min="0" max="<?= (float)$assessment['max_score'] ?>" value="<?= htmlspecialchars((string)($existing['score'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        </td>
                        <td>
                            <input type="text" name="comment[<?= $lid ?>]" value="<?= htmlspecialchars($existing['comment'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Optional">
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save Marks</button>
            <a href="index.php?page=assessments" class="btn btn-outline">Cancel</a>
        </div>
    <?php endif; ?>
</form>