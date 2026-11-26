<?php
$currentUser = Security::user();
$role        = $currentUser['role'] ?? 'guest';
$roles       = [$role];
$fullName    = $currentUser['full_name'] ?? 'User';
$userPhoto   = $currentUser['photo'] ?? '';

$isSuper   = $role === 'platform_admin';
$isAdmin   = in_array($role, ['school_admin', 'headteacher'], true);
$isDoS     = $role === 'dos';
$isHead    = $role === 'headteacher';
$isDeputy  = $role === 'deputy_headteacher';
$isTeacher = in_array($role, ['teacher', 'class_teacher'], true);
$isParent  = $role === 'parent';
$isApprover = $isAdmin || $isDoS || $isHead || $isDeputy;

$schoolName  = $schoolName ?? ($currentUser['school_name'] ?? 'SchoolAssess UG');
$currentPage = $_GET['page'] ?? 'dashboard';
$isActive    = fn(string $p) => $currentPage === $p ? ' active' : '';

$userInitials = strtoupper(substr($fullName, 0, 1));
$roleLabel    = ucwords(str_replace('_', ' ', $role));
$url = fn(string $page) => 'index.php?page=' . urlencode($page);

// Unread inbox count
$unreadCount = 0;
if ($currentUser && isset($db)) {
    try {
        $stmt = $db->prepare('SELECT COUNT(*) FROM communication_recipients WHERE user_id = ? AND read_at IS NULL');
        $stmt->execute([$currentUser['id']]);
        $unreadCount = (int)$stmt->fetchColumn();
    } catch (Throwable $e) { $unreadCount = 0; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title ?? 'Dashboard', ENT_QUOTES, 'UTF-8') ?> · SBAS</title>
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="<?= $url('dashboard') ?>">
            <span class="brand-mark">SB</span>
            <span><?= htmlspecialchars($schoolName, ENT_QUOTES, 'UTF-8') ?>
                <small>SBAS · SCHOOL-BASED ASSESSMENT</small>
            </span>
        </a>

        <?php if ($isAdmin && !$isSuper): ?>
        <div class="school-chip"><?= htmlspecialchars($currentUser['school_name'] ?? 'Your School', ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <div class="nav-label">MAIN</div>
        <a class="nav-link<?= $isActive('dashboard') ?>" href="<?= $url('dashboard') ?>"><span class="nav-dot"></span> Dashboard</a>
        <a class="nav-link<?= $isActive('inbox') ?>" href="<?= $url('inbox') ?>">
            <span class="nav-dot"></span> Inbox
            <?php if ($unreadCount > 0): ?>
                <span style="margin-left:auto;background:#dc2626;color:#fff;border-radius:999px;padding:2px 8px;font-size:11px;font-weight:600"><?= $unreadCount ?></span>
            <?php endif; ?>
        </a>

        <?php if ($isSuper): ?>
            <div class="nav-label">PLATFORM</div>
            <a class="nav-link<?= $isActive('platform_schools') ?>" href="<?= $url('platform_schools') ?>"><span class="nav-dot"></span> Schools</a>
            <a class="nav-link<?= $isActive('plans') ?>" href="<?= $url('plans') ?>"><span class="nav-dot"></span> Plans</a>
            <a class="nav-link<?= $isActive('payments') ?>" href="<?= $url('payments') ?>"><span class="nav-dot"></span> Payments</a>
            <a class="nav-link<?= $isActive('audit') ?>" href="<?= $url('audit') ?>"><span class="nav-dot"></span> Audit Log</a>
        <?php endif; ?>

        <?php if ($isAdmin || $isDoS || $isHead || $isDeputy): ?>
            <div class="nav-label">ACADEMICS</div>
            <a class="nav-link<?= $isActive('learners') ?>" href="<?= $url('learners') ?>"><span class="nav-dot"></span> Learners</a>
            <a class="nav-link<?= $isActive('guardians') ?>" href="<?= $url('guardians') ?>"><span class="nav-dot"></span> Guardians</a>
            <a class="nav-link<?= $isActive('staff') ?>" href="<?= $url('staff') ?>"><span class="nav-dot"></span> Staff</a>
            <a class="nav-link<?= $isActive('academic_years') ?>" href="<?= $url('academic_years') ?>"><span class="nav-dot"></span> Academic Years</a>
            <a class="nav-link<?= $isActive('terms') ?>" href="<?= $url('terms') ?>"><span class="nav-dot"></span> Terms</a>
            <a class="nav-link<?= $isActive('classes') ?>" href="<?= $url('classes') ?>"><span class="nav-dot"></span> Classes</a>
            <a class="nav-link<?= $isActive('streams') ?>" href="<?= $url('streams') ?>"><span class="nav-dot"></span> Streams</a>
            <a class="nav-link<?= $isActive('subjects') ?>" href="<?= $url('subjects') ?>"><span class="nav-dot"></span> Subjects</a>
            <a class="nav-link<?= $isActive('departments') ?>" href="<?= $url('departments') ?>"><span class="nav-dot"></span> Departments</a>
            <a class="nav-link<?= $isActive('teacher_allocations') ?>" href="<?= $url('teacher_allocations') ?>"><span class="nav-dot"></span> Allocations</a>
        <?php endif; ?>

        <?php if ($isTeacher || $isAdmin || $isDoS || $isHead): ?>
            <div class="nav-label">SBAS ASSESSMENTS</div>
            <a class="nav-link<?= $isActive('curriculum_frameworks') ?>" href="<?= $url('curriculum_frameworks') ?>"><span class="nav-dot"></span> Frameworks</a>
            <a class="nav-link<?= $isActive('competencies') ?>" href="<?= $url('competencies') ?>"><span class="nav-dot"></span> Competencies</a>
            <a class="nav-link<?= $isActive('assessments') ?>" href="<?= $url('assessments') ?>"><span class="nav-dot"></span> Activities</a>
            <a class="nav-link<?= $isActive('grading_scales') ?>" href="<?= $url('grading_scales') ?>"><span class="nav-dot"></span> Grading Scales</a>
        <?php endif; ?>

        <?php if ($isApprover || $isTeacher): ?>
            <div class="nav-label">APPROVAL WORKFLOW</div>
            <a class="nav-link<?= $isActive('assessments') ?>" href="<?= $url('assessments') ?>"><span class="nav-dot"></span> Review Queue</a>
            <a class="nav-link<?= $isActive('audit') ?>" href="<?= $url('audit') ?>"><span class="nav-dot"></span> Approval History</a>
        <?php endif; ?>

        <?php if ($isAdmin || $isHead || $isDoS || $isTeacher): ?>
            <div class="nav-label">REPORTING</div>
            <a class="nav-link<?= $isActive('reports') ?>" href="<?= $url('reports') ?>"><span class="nav-dot"></span> Report Cards</a>
            <?php if ($isAdmin || $isHead || $isDoS): ?>
                <a class="nav-link<?= $isActive('school_reports') ?>" href="<?= $url('school_reports') ?>"><span class="nav-dot"></span> School Reports</a>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($isTeacher || $isAdmin): ?>
            <div class="nav-label">OPERATIONS</div>
            <a class="nav-link<?= $isActive('attendance') ?>" href="<?= $url('attendance') ?>"><span class="nav-dot"></span> Attendance</a>
            <a class="nav-link<?= $isActive('announcements') ?>" href="<?= $url('announcements') ?>"><span class="nav-dot"></span> Announcements</a>
            <a class="nav-link<?= $isActive('communications') ?>" href="<?= $url('communications') ?>"><span class="nav-dot"></span> Communications</a>
            <?php if ($isAdmin || $isHead || $isDeputy): ?>
                <a class="nav-link<?= $isActive('fees') ?>" href="<?= $url('fees') ?>"><span class="nav-dot"></span> Fees</a>
                <a class="nav-link<?= $isActive('budget') ?>" href="<?= $url('budget') ?>"><span class="nav-dot"></span> Budget</a>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($isAdmin): ?>
            <div class="nav-label">ADMINISTRATION</div>
            <a class="nav-link<?= $isActive('users') ?>" href="<?= $url('users') ?>"><span class="nav-dot"></span> Users</a>
            <a class="nav-link<?= $isActive('settings') ?>" href="<?= $url('settings') ?>"><span class="nav-dot"></span> Settings</a>
        <?php endif; ?>

        <?php if ($isParent): ?>
            <div class="nav-label">MY CHILDREN</div>
            <a class="nav-link<?= $isActive('parent') ?>" href="<?= $url('parent') ?>"><span class="nav-dot"></span> Children</a>
            <a class="nav-link<?= $isActive('reports') ?>" href="<?= $url('reports') ?>"><span class="nav-dot"></span> Results</a>
            <a class="nav-link<?= $isActive('attendance') ?>" href="<?= $url('attendance') ?>"><span class="nav-dot"></span> Attendance</a>
        <?php endif; ?>

        <div class="sidebar-bottom">
            <div class="user-mini">
                <div class="avatar">
                    <?php if ($userPhoto): ?>
                        <img src="uploads/photos/<?= htmlspecialchars($userPhoto, ENT_QUOTES, 'UTF-8') ?>" alt="" style="width:100%;height:100%;border-radius:50%;object-fit:cover">
                    <?php else: ?>
                        <?= htmlspecialchars($userInitials, ENT_QUOTES, 'UTF-8') ?>
                    <?php endif; ?>
                </div>
                <div>
                    <b><?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?></b>
                    <small><?= htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8') ?></small>
                </div>
            </div>
            <form method="POST" action="<?= $url('logout') ?>">
                <button class="nav-link" style="width:100%;border:0;background:none;text-align:left;cursor:pointer">
                    <span class="nav-dot"></span> Sign Out
                </button>
            </form>
        </div>
    </aside>

    <div class="main-area">
        <header class="topbar">
            <div><h1><?= htmlspecialchars($title ?? 'Dashboard', ENT_QUOTES, 'UTF-8') ?></h1></div>
            <div class="topbar-right">
                <span class="status-pill">SBAS Active</span>
                <?php if (!$isSuper): ?><span class="term-chip">Current Term</span><?php endif; ?>
                <div class="top-avatar">
                    <?php if ($userPhoto): ?>
                        <img src="uploads/photos/<?= htmlspecialchars($userPhoto, ENT_QUOTES, 'UTF-8') ?>" alt="" style="width:100%;height:100%;border-radius:50%;object-fit:cover">
                    <?php else: ?>
                        <?= htmlspecialchars($userInitials, ENT_QUOTES, 'UTF-8') ?>
                    <?php endif; ?>
                </div>
            </div>
        </header>

        <main class="content">
            <?php if ($flash = takeFlash()): ?>
                <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?>">
                    <?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>
            <?= $content ?? '' ?>
        </main>

        <footer class="footer"><?= date('Y') ?> · <?= htmlspecialchars($schoolName, ENT_QUOTES, 'UTF-8') ?> · SBAS v1.0</footer>
    </div>
</div>
</body>
</html>