<?php
/**
 * app/Views/assessments.php
 * List of assessments with workflow action buttons.
 * Expects: $title, $rows, $role
 */
$rows = $rows ?? [];
$role = $role ?? 'guest';
$role = strtolower(trim((string)$role));

$isApprover = in_array($role, ['school_admin','headteacher','deputy_headteacher','dos','platform_admin'], true);
$canCreate  = in_array($role, ['school_admin','headteacher','dos','teacher'], true);

// DEBUG: uncomment the next 6 lines to see what the view receives
/*
echo '<pre style="background:#f1f5f9;padding:10px;margin:10px;font-size:12px">';
echo 'Role: [' . htmlspecialchars($role) . "]\n";
echo 'isApprover: ' . ($isApprover ? 'true' : 'false') . "\n";
echo 'First row status: [' . htmlspecialchars($rows[0]['status'] ?? 'unknown') . "]\n";
echo 'Current user id: ' . (Security::user()['id'] ?? '0') . "\n";
echo '</pre>';
*/
?>
<div class="page-header">
    <div>
        <h2><?= htmlspecialchars($title ?? 'Assessments', ENT_QUOTES, 'UTF-8') ?></h2>
        <p>Manage assessments and move them through the approval workflow.</p>
    </div>
    <?php if ($canCreate): ?>
        <a class="btn btn-primary" href="index.php?page=assessments&action=create">+ New Assessment</a>
    <?php endif; ?>
</div>

<div class="card">
    <?php if (empty($rows)): ?>
        <p class="empty-state">No assessments yet.</p>
    <?php else: ?>
        <div style="overflow-x:auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Class</th>
                        <th>Subject</th>
                        <th>Term</th>
                        <th>Teacher</th>
                        <th>Max</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $a):
                        $status  = strtolower(trim((string)($a['status'] ?? 'draft')));
                        $id      = (int)($a['id'] ?? 0);
                        $ownerId = (int)($a['teacher_user_id'] ?? 0);
                        $userId  = (int)(Security::user()['id'] ?? 0);
                        $isOwner = ($ownerId === $userId);
                    ?>
                        <tr>
                            <td style="font-weight:600"><?= htmlspecialchars($a['title'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($a['class_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($a['subject_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($a['term_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($a['teacher_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= (float)($a['max_score'] ?? 0) ?></td>
                            <td>
                                <span class="status-badge status-<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $status)), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td class="list-actions" style="white-space:nowrap">

                                <!-- DRAFT: Marks + Open -->
                                <?php if ($status === 'draft' && ($isOwner || $isApprover)): ?>
                                    <a class="btn btn-sm btn-outline" href="index.php?page=assessments&action=marks&id=<?= $id ?>">Marks</a>
                                    <form method="POST" style="display:inline">
                                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Security::csrf(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="id" value="<?= $id ?>">
                                        <input type="hidden" name="operation" value="open">
                                        <button class="btn btn-sm btn-primary" type="submit">Open</button>
                                    </form>
                                <?php endif; ?>

                                <!-- OPEN: Submit for Review -->
                                <?php if ($status === 'open' && ($isOwner || $isApprover)): ?>
                                    <form method="POST" style="display:inline">
                                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Security::csrf(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="id" value="<?= $id ?>">
                                        <input type="hidden" name="operation" value="submit">
                                        <button class="btn btn-sm btn-primary" type="submit">Submit for Review</button>
                                    </form>
                                <?php endif; ?>

                                <!-- SUBMITTED: Review -->
                                <?php if ($status === 'submitted' && $isApprover): ?>
                                    <form method="POST" style="display:inline">
                                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Security::csrf(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="id" value="<?= $id ?>">
                                        <input type="hidden" name="operation" value="review">
                                        <button class="btn btn-sm btn-outline" type="submit">Review</button>
                                    </form>
                                <?php endif; ?>

                                <!-- REVIEWED: Approve + Return -->
                                <?php if ($status === 'reviewed' && $isApprover): ?>
                                    <form method="POST" style="display:inline">
                                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Security::csrf(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="id" value="<?= $id ?>">
                                        <input type="hidden" name="operation" value="approve">
                                        <button class="btn btn-sm btn-primary" type="submit">Approve</button>
                                    </form>
                                    <form method="POST" style="display:inline" onsubmit="return confirm('Return this assessment?');">
                                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Security::csrf(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="id" value="<?= $id ?>">
                                        <input type="hidden" name="operation" value="return">
                                        <input type="hidden" name="comment" value="Returned for correction">
                                        <button class="btn btn-sm btn-outline" type="submit">Return</button>
                                    </form>
                                <?php endif; ?>

                                <!-- APPROVED: Publish -->
                                <?php if ($status === 'approved' && $isApprover): ?>
                                    <form method="POST" style="display:inline">
                                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Security::csrf(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="id" value="<?= $id ?>">
                                        <input type="hidden" name="operation" value="publish">
                                        <button class="btn btn-sm btn-primary" type="submit">Publish</button>
                                    </form>
                                <?php endif; ?>

                                <!-- RETURNED: Marks + Resubmit -->
                                <?php if ($status === 'returned' && ($isOwner || $isApprover)): ?>
                                    <a class="btn btn-sm btn-outline" href="index.php?page=assessments&action=marks&id=<?= $id ?>">Marks</a>
                                    <form method="POST" style="display:inline">
                                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Security::csrf(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="id" value="<?= $id ?>">
                                        <input type="hidden" name="operation" value="submit">
                                        <button class="btn btn-sm btn-primary" type="submit">Resubmit</button>
                                    </form>
                                <?php endif; ?>

                                <!-- PUBLISHED: Final -->
                                <?php if ($status === 'published'): ?>
                                    <span style="color:#16a34a;font-size:12px;font-weight:600">Published</span>
                                <?php endif; ?>

                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>