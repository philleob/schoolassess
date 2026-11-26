<?php
$isEdit = $year !== null;
$errors = $_SESSION['_errors'] ?? [];
$old    = $_SESSION['_old'] ?? [];
unset($_SESSION['_errors'], $_SESSION['_old']);

$val = function (string $k, $default = '') use ($year, $old, $isEdit) {
    if (isset($old[$k])) return $old[$k];
    if ($isEdit && isset($year[$k])) return $year[$k];
    return $default;
};
?>
<?php $this->layout('layouts/app'); ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><?= $isEdit ? 'Edit' : 'Add' ?> Academic Year</h1>
    <a href="/academics/years" class="btn btn-outline-secondary">Back</a>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger">
    <ul class="mb-0">
    <?php foreach ($errors as $field => $msg): ?>
        <li><?= e(is_array($msg) ? implode(', ', $msg) : $msg) ?></li>
    <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<form method="post" action="<?= $isEdit ? '/academics/years/' . (int)$year['id'] : '/academics/years' ?>"
      class="card shadow-sm">
    <?= csrf_field() ?>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Name <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control"
                       value="<?= e($val('name')) ?>" placeholder="e.g. 2026" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Start Date <span class="text-danger">*</span></label>
                <input type="date" name="start_date" class="form-control"
                       value="<?= e($val('start_date')) ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">End Date <span class="text-danger">*</span></label>
                <input type="date" name="end_date" class="form-control"
                       value="<?= e($val('end_date')) ?>" required>
            </div>
            <?php if (!$isEdit): ?>
            <div class="col-12">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_current" id="is_current" value="1"
                           <?= $val('is_current') ? 'checked' : '' ?>>
                    <label class="form-check-label" for="is_current">
                        Set as current academic year
                    </label>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-footer d-flex justify-content-end">
        <a href="/academics/years" class="btn btn-link">Cancel</a>
        <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save Changes' : 'Create Year' ?></button>
    </div>
</form>