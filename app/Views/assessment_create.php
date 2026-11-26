<?php
/**
 * app/Views/assessment_create.php
 * Expects: $title, $options
 */
$options = $options ?? ['terms'=>[], 'classes'=>[], 'subjects'=>[]];
?>
<div class="page-header">
    <div>
        <h2><?= htmlspecialchars($title ?? 'Create assessment', ENT_QUOTES, 'UTF-8') ?></h2>
        <p>Choose a term, class, subject and set the maximum score.</p>
    </div>
    <a href="index.php?page=assessments" class="btn btn-outline">← Back</a>
</div>

<div class="form-card">
    <form method="POST" action="index.php?page=assessments&action=save" class="form-grid">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Security::csrf(), ENT_QUOTES, 'UTF-8') ?>">

        <div class="form-group">
            <label for="term_id">Term *</label>
            <select id="term_id" name="term_id" required>
                <option value="">— Select term —</option>
                <?php foreach ($options['terms'] as $t): ?>
                    <option value="<?= (int)$t['id'] ?>"><?= htmlspecialchars($t['label'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="class_id">Class *</label>
            <select id="class_id" name="class_id" required>
                <option value="">— Select class —</option>
                <?php foreach ($options['classes'] as $c): ?>
                    <option value="<?= (int)$c['id'] ?>"><?= htmlspecialchars($c['label'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="subject_id">Subject *</label>
            <select id="subject_id" name="subject_id" required>
                <option value="">— Select subject —</option>
                <?php foreach ($options['subjects'] as $s): ?>
                    <option value="<?= (int)$s['id'] ?>"><?= htmlspecialchars($s['label'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="title">Assessment title *</label>
            <input type="text" id="title" name="title" required placeholder="e.g., Term 1 Formative Test 1">
        </div>

        <div class="form-group">
            <label for="assessment_type">Type *</label>
            <select id="assessment_type" name="assessment_type" required>
                <option value="formative">Formative</option>
                <option value="summative">Summative</option>
                <option value="project">Project</option>
                <option value="practical">Practical</option>
            </select>
        </div>

        <div class="form-group">
            <label for="max_score">Maximum score *</label>
            <input type="number" id="max_score" name="max_score" required min="1" step="0.01" value="100">
        </div>

        <div class="form-group">
            <label for="assessment_date">Assessment date</label>
            <input type="date" id="assessment_date" name="assessment_date" value="<?= date('Y-m-d') ?>">
        </div>

        <div class="form-actions" style="grid-column:1/-1">
            <button type="submit" class="btn btn-primary">Create Assessment</button>
            <a href="index.php?page=assessments" class="btn btn-outline">Cancel</a>
        </div>
    </form>
</div>