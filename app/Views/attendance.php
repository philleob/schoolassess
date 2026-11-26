<?php
/**
 * app/Views/attendance.php
 * Expects: $title, $classes, $records
 */
$selectedClass = (int)($_GET['class_id'] ?? 0);
?>
<div class="page-header">
    <div>
        <h2><?= htmlspecialchars($title ?? 'Attendance', ENT_QUOTES, 'UTF-8') ?></h2>
        <p>Select a class and date to record attendance.</p>
    </div>
</div>

<form method="GET" action="index.php" class="card" style="display:flex;gap:12px;flex-wrap:wrap;align-items:end">
    <input type="hidden" name="page" value="attendance">
    <div class="form-group" style="flex:1;min-width:180px">
        <label>Class</label>
        <select name="class_id" onchange="this.form.submit()">
            <option value="">— Select class —</option>
            <?php foreach ($classes as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= $selectedClass === (int)$c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['class_name'], ENT_QUOTES, 'UTF-8') ?></option>
            <?php endforeach; ?>
        </select>
    </div>
</form>

<?php if ($selectedClass > 0 && !empty($records)): ?>
    <form method="POST" class="card">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Security::csrf(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="class_id" value="<?= $selectedClass ?>">
        <div class="form-group" style="margin-bottom:16px">
            <label>Date</label>
            <input type="date" name="attendance_date" value="<?= date('Y-m-d') ?>" required style="max-width:220px">
        </div>
        <table class="table">
            <thead>
                <tr>
                    <th>Admission No.</th>
                    <th>Learner</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($records as $r): $lid = (int)$r['id']; ?>
                    <tr>
                        <td><?= htmlspecialchars($r['admission_no'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['first_name'] . ' ' . $r['last_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <select name="status[<?= $lid ?>]">
                                <option value="present">Present</option>
                                <option value="absent">Absent</option>
                                <option value="late">Late</option>
                                <option value="excused">Excused</option>
                            </select>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save Attendance</button>
        </div>
    </form>
<?php endif; ?>