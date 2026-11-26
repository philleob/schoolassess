<?php
/**
 * app/Views/form.php
 * Generic create/edit form.
 * Expects: $title, $page, $record, $formFields
 */
$title      = $title ?? 'Form';
$page       = $page ?? '';
$record     = $record ?? [];
$formFields = $formFields ?? [];
$isEdit     = !empty($record['id']);
?>
<div class="page-header">
    <div>
        <h2><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h2>
        <p><?= $isEdit ? 'Update this record.' : 'Fill in the details to create a new record.' ?></p>
    </div>
    <a href="index.php?page=<?= htmlspecialchars($page, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline">← Back</a>
</div>

<div class="form-card">
    <form method="POST" action="index.php?page=<?= htmlspecialchars($page, ENT_QUOTES, 'UTF-8') ?>&action=save" class="form-grid">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Security::csrf(), ENT_QUOTES, 'UTF-8') ?>">
        <?php if ($isEdit): ?>
            <input type="hidden" name="id" value="<?= (int)$record['id'] ?>">
        <?php endif; ?>

        <?php foreach ($formFields as $field): ?>
            <?php
            $name     = $field['name'];
            $label    = $field['label'] ?? ucfirst($name);
            $type     = $field['type'] ?? 'text';
            $required = !empty($field['required']);
            $value    = (string)($record[$name] ?? '');
            ?>
            <div class="form-group" <?= in_array($type, ['textarea'], true) ? 'style="grid-column:1/-1"' : '' ?>>
                <label for="f-<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?><?= $required ? ' *' : '' ?>
                </label>

                <?php if ($type === 'textarea'): ?>
                    <textarea id="f-<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>" name="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>" <?= $required ? 'required' : '' ?>><?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?></textarea>

                <?php elseif ($type === 'select'): ?>
                    <select id="f-<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>" name="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>" <?= $required ? 'required' : '' ?>>
                        <option value="">— Select —</option>
                        <?php
                        $options = $field['options'] ?? [];
                        if (is_array($options)):
                            foreach ($options as $optValue => $optLabel):
                                $sel = ((string)$value === (string)$optValue) ? ' selected' : '';
                        ?>
                            <option value="<?= htmlspecialchars((string)$optValue, ENT_QUOTES, 'UTF-8') ?>"<?= $sel ?>><?= htmlspecialchars((string)$optLabel, ENT_QUOTES, 'UTF-8') ?></option>
                        <?php
                            endforeach;
                        endif;
                        ?>
                    </select>

                <?php else: ?>
                    <input
                        type="<?= htmlspecialchars($type, ENT_QUOTES, 'UTF-8') ?>"
                        id="f-<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>"
                        name="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>"
                        value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>"
                        <?= isset($field['step']) ? 'step="'.htmlspecialchars($field['step'], ENT_QUOTES, 'UTF-8').'"' : '' ?>
                        <?= $required ? 'required' : '' ?>
                    >
                <?php endif; ?>
            </div>
        <?php endforeach; ?>

        <div class="form-actions" style="grid-column:1/-1">
            <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Update' : 'Create' ?></button>
            <a href="index.php?page=<?= htmlspecialchars($page, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline">Cancel</a>
        </div>
    </form>
</div>