<?php /** app/Views/settings/index.php */ ?>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0"><i class="bi bi-sliders"></i> System Settings</h4>
        <a href="<?= e(url('/dashboard')) ?>" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> Back
        </a>
    </div>

    <?php if ($msg = \Core\Session::flash('success')): ?>
        <div class="alert alert-success"><?= e($msg) ?></div>
    <?php endif; ?>
    <?php if ($msg = \Core\Session::flash('error')): ?>
        <div class="alert alert-danger"><?= e($msg) ?></div>
    <?php endif; ?>

    <ul class="nav nav-tabs mb-3" role="tablist">
        <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-profile">School Profile</button></li>
        <li class="nav-item"><button class="nav-link"        data-bs-toggle="tab" data-bs-target="#tab-prefs">Preferences</button></li>
        <li class="nav-item"><button class="nav-link"        data-bs-toggle="tab" data-bs-target="#tab-logo">Logo</button></li>
    </ul>

    <div class="tab-content">

        <!-- School profile -->
        <div class="tab-pane fade show active" id="tab-profile">
            <form method="POST" action="<?= e(url('/settings/profile')) ?>" class="card p-3">
                <input type="hidden" name="_csrf_token" value="<?= e(\Core\Csrf::token()) ?>">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">School name</label>
                        <input class="form-control" name="name" value="<?= e($school['name'] ?? '') ?>" required></div>
                    <div class="col-md-6"><label class="form-label">Registration number</label>
                        <input class="form-control" name="registration_number" value="<?= e($school['registration_number'] ?? '') ?>"></div>
                    <div class="col-md-6"><label class="form-label">Email</label>
                        <input class="form-control" type="email" name="email" value="<?= e($school['email'] ?? '') ?>"></div>
                    <div class="col-md-6"><label class="form-label">Phone</label>
                        <input class="form-control" name="phone" value="<?= e($school['phone'] ?? '') ?>"></div>
                    <div class="col-md-12"><label class="form-label">Address</label>
                        <input class="form-control" name="address" value="<?= e($school['address'] ?? '') ?>"></div>
                    <div class="col-md-6"><label class="form-label">District</label>
                        <input class="form-control" name="district" value="<?= e($school['district'] ?? '') ?>"></div>
                    <div class="col-md-6"><label class="form-label">Region</label>
                        <input class="form-control" name="region" value="<?= e($school['region'] ?? '') ?>"></div>
                    <div class="col-md-6"><label class="form-label">Head teacher</label>
                        <input class="form-control" name="head_teacher_name" value="<?= e($school['head_teacher_name'] ?? '') ?>"></div>
                </div>
                <div class="mt-3"><button class="btn btn-primary">Save Profile</button></div>
            </form>
        </div>

        <!-- Preferences -->
        <div class="tab-pane fade" id="tab-prefs">
            <form method="POST" action="<?= e(url('/settings/preferences')) ?>" class="card p-3">
                <input type="hidden" name="_csrf_token" value="<?= e(\Core\Csrf::token()) ?>">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Grading scale</label>
                        <select class="form-select" name="grading_scale">
                            <?php foreach (['percentage' => 'Percentage', 'competency' => 'Competency', 'letter' => 'Letter'] as $v => $l): ?>
                                <option value="<?= e($v) ?>" <?= ($settings['grading_scale'] ?? 'percentage') === $v ? 'selected' : '' ?>><?= e($l) ?></option>
                            <?php endforeach; ?>
                        </select></div>
                    <div class="col-md-6"><label class="form-label">Report template</label>
                        <select class="form-select" name="report_template">
                            <?php foreach (['standard' => 'Standard', 'compact' => 'Compact'] as $v => $l): ?>
                                <option value="<?= e($v) ?>" <?= ($settings['report_template'] ?? 'standard') === $v ? 'selected' : '' ?>><?= e($l) ?></option>
                            <?php endforeach; ?>
                        </select></div>
                    <div class="col-md-6 form-check ms-2 mt-4">
                        <input class="form-check-input" type="checkbox" name="attendance_alert_sms" id="aas"
                               <?= ($settings['attendance_alert_sms'] ?? '0') === '1' ? 'checked' : '' ?>>
                        <label class="form-check-label" for="aas">SMS parents on absence</label>
                    </div>
                    <div class="col-md-6 form-check ms-2 mt-4">
                        <input class="form-check-input" type="checkbox" name="notification_email" id="ne"
                               <?= ($settings['notification_email'] ?? '0') === '1' ? 'checked' : '' ?>>
                        <label class="form-check-label" for="ne">Email notifications</label>
                    </div>
                </div>
                <div class="mt-3"><button class="btn btn-primary">Save Preferences</button></div>
            </form>
        </div>

        <!-- Logo -->
        <div class="tab-pane fade" id="tab-logo">
            <form method="POST" action="<?= e(url('/settings/logo')) ?>" enctype="multipart/form-data" class="card p-3">
                <input type="hidden" name="_csrf_token" value="<?= e(\Core\Csrf::token()) ?>">
                <?php if (!empty($school['logo_path'])): ?>
                    <img src="<?= e(url('/uploads/' . $school['logo_path'])) ?>" alt="Current logo" style="max-height:80px" class="mb-3">
                <?php endif; ?>
                <input type="file" name="logo" accept="image/png,image/jpeg" class="form-control" required>
                <small class="text-muted">PNG or JPG, max 2MB.</small>
                <div class="mt-3"><button class="btn btn-primary">Upload Logo</button></div>
            </form>
        </div>
    </div>
</div>