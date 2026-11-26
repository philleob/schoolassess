<?php $this->layout('layouts/app'); ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Academic Years</h1>
    <a href="/academics/years/create" class="btn btn-primary">
        <i class="bi bi-plus-lg"></i> Add Year
    </a>
</div>

<?php if (empty($years)): ?>
    <div class="card shadow-sm">
        <div class="card-body text-center py-5">
            <i class="bi bi-calendar-x fs-1 text-muted"></i>
            <p class="mt-3 mb-3">No academic years yet. Create one to start setup.</p>
            <a href="/academics/years/create" class="btn btn-primary">Create First Year</a>
        </div>
    </div>
<?php else: ?>
    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Name</th>
                        <th>Start</th>
                        <th>End</th>
                        <th>Terms</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($years as $y): ?>
                    <tr>
                        <td>
                            <strong><?= e($y['name']) ?></strong>
                            <?php if ((int)$y['is_current'] === 1): ?>
                                <span class="badge bg-success ms-1">Current</span>
                            <?php endif; ?>
                        </td>
                        <td><?= e($y['start_date']) ?></td>
                        <td><?= e($y['end_date']) ?></td>
                        <td><?= (int)$y['term_count'] ?></td>
                        <td>
                            <?php if ($y['status'] === 'archived'): ?>
                                <span class="badge bg-secondary">Archived</span>
                            <?php else: ?>
                                <span class="badge bg-info text-dark">Active</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <?php if ((int)$y['is_current'] !== 1 && $y['status'] === 'active'): ?>
                            <form method="post" action="/academics/years/<?= (int)$y['id'] ?>/current" class="d-inline">
                                <?= csrf_field() ?>
                                <button class="btn btn-sm btn-outline-success">Set Current</button>
                            </form>
                            <?php endif; ?>
                            <a href="/academics/years/<?= (int)$y['id'] ?>/edit" class="btn btn-sm btn-outline-primary">Edit</a>
                            <?php if ($y['status'] === 'active'): ?>
                            <form method="post" action="/academics/years/<?= (int)$y['id'] ?>/archive" class="d-inline"
                                  onsubmit="return confirm('Archive this year?');">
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