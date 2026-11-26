<?php $this->layout('layouts/app'); ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Terms</h1>
    <a href="/academics/terms/create" class="btn btn-primary">
        <i class="bi bi-plus-lg"></i> Add Term
    </a>
</div>

<form method="get" class="mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label">Filter by Year</label>
            <select name="year_id" class="form-select" onchange="this.form.submit()">
                <option value="">All years</option>
                <?php foreach ($years as $y): ?>
                    <option value="<?= (int)$y['id'] ?>" <?= (int)$year_id === (int)$y['id'] ? 'selected' : '' ?>>
                        <?= e($y['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
</form>

<?php if (empty($terms)): ?>
    <div class="card shadow-sm">
        <div class="card-body text-center py-5">
            <i class="bi bi-calendar-event fs-1 text-muted"></i>
            <p class="mt-3 mb-3">No terms yet.</p>
            <a href="/academics/terms/create" class="btn btn-primary">Add First Term</a>
        </div>
    </div>
<?php else: ?>
    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Term</th>
                        <th>Academic Year</th>
                        <th>Start</th>
                        <th>End</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($terms as $t): ?>
                    <tr>
                        <td>
                            <strong><?= e($t['name']) ?></strong>
                            <?php if ((int)$t['is_current'] === 1): ?>
                                <span class="badge bg-success ms-1">Current</span>
                            <?php endif; ?>
                        </td>
                        <td><?= e($t['year_name']) ?></td>
                        <td><?= e($t['start_date']) ?></td>
                        <td><?= e($t['end_date']) ?></td>
                        <td>
                            <?php if ($t['status'] === 'archived'): ?>
                                <span class="badge bg-secondary">Archived</span>
                            <?php else: ?>
                                <span class="badge bg-info text-dark">Active</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <?php if ((int)$t['is_current'] !== 1 && $t['status'] === 'active'): ?>
                            <form method="post" action="/academics/terms/<?= (int)$t['id'] ?>/current" class="d-inline">
                                <?= csrf_field() ?>
                                <button class="btn btn-sm btn-outline-success">Set Current</button>
                            </form>
                            <?php endif; ?>
                            <a href="/academics/terms/<?= (int)$t['id'] ?>/edit" class="btn btn-sm btn-outline-primary">Edit</a>
                            <?php if ($t['status'] === 'active'): ?>
                            <form method="post" action="/academics/terms/<?= (int)$t['id'] ?>/archive" class="d-inline"
                                  onsubmit="return confirm('Archive this term?');">
                                <?= csrf_field() ?>
                                <button class="btn btn-sm btn-outline-secondary">Archive</button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>