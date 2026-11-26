<?php
/**
 * app/Views/layouts/app.php
 * Layout matching the custom app.css design
 */
use Core\Auth;

$user    = Auth::user();
$roles   = $user['roles'] ?? [];
$isSuper = in_array('super_admin', $roles, true);
$isAdmin = in_array('school_admin', $roles, true);
$schoolName = config('app.name');

$current = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$active = fn(string $path) => str_starts_with($current, $path) ? ' active' : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Dashboard') ?> · <?= e($schoolName) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body>

<div class="app-shell">
    <!-- ======================== SIDEBAR ======================== -->
    <aside class="sidebar">
        <a class="brand" href="<?= e(url('/dashboard')) ?>">
            <span class="brand-mark">SA</span>
            <span><?= e($schoolName) ?>
                <small>SCHOOLASSESS UG</small>
            </span>
        </a>

        <?php if ($isAdmin): ?>
        <div class="school-chip">
            <?= e($user['school_name'] ?? 'Your School') ?>
        </div>
        <?php endif; ?>

        <!-- Dashboard -->
        <div class="nav-label">MAIN</div>
        <a class="nav-link<?= $active('/dashboard') ?>" href="<?= e(url('/dashboard')) ?>">
            <span class="nav-dot"></span> Dashboard
        </a>

        <!-- Platform (super admin) -->
        <?php if ($isSuper): ?>
            <div class="nav-label">PLATFORM</div>
            <a class="nav-link<?= $active('/schools') ?>" href="<?= e(url('/schools')) ?>">
                <span class="nav-dot"></span> Schools
            </a>
            <a class="nav-link<?= $active('/plans') ?>" href="<?= e(url('/plans')) ?>">
                <span class="nav-dot"></span> Plans
            </a>
            <a class="nav-link<?= $active('/payments') ?>" href="<?= e(url('/payments')) ?>">
                <span class="nav-dot"></span> Payments
            </a>
            <a class="nav-link<?= $active('/audit') ?>" href="<?= e(url('/audit')) ?>">
                <span class="nav-dot"></span> Audit Log
            </a>
        <?php endif; ?>

        <!-- Academics (admin / academic leaders) -->
        <?php if ($isAdmin || in_array('director_of_studies', $roles, true) || in_array('head_teacher', $roles, true) || in_array('deputy_head', $roles, true)): ?>
            <div class="nav-label">ACADEMICS</div>
            <a class="nav-link<?= $active('/learners') ?>" href="<?= e(url('/learners')) ?>">
                <span class="nav-dot"></span> Learners
            </a>
            <a class="nav-link<?= $active('/guardians') ?>" href="<?= e(url('/guardians')) ?>">
                <span class="nav-dot"></span> Guardians
            </a>
            <a class="nav-link<?= $active('/teachers') ?>" href="<?= e(url('/teachers')) ?>">
                <span class="nav-dot"></span> Teachers
            </a>
            <a class="nav-link<?= $active('/academic-years') ?>" href="<?= e(url('/academic-years')) ?>">
                <span class="nav-dot"></span> Academic Years
            </a>
            <a class="nav-link<?= $active('/terms') ?>" href="<?= e(url('/terms')) ?>">
                <span class="nav-dot"></span> Terms
            </a>
            <a class="nav-link<?= $active('/classes') ?>" href="<?= e(url('/classes')) ?>">
                <span class="nav-dot"></span> Classes
            </a>
            <a class="nav-link<?= $active('/streams') ?>" href="<?= e(url('/streams')) ?>">
                <span class="nav-dot"></span> Streams
            </a>
            <a class="nav-link<?= $active('/subjects') ?>" href="<?= e(url('/subjects')) ?>">
                <span class="nav-dot"></span> Subjects
            </a>
            <a class="nav-link<?= $active('/departments') ?>" href="<?= e(url('/departments')) ?>">
                <span class="nav-dot"></span> Departments
            </a>
            <a class="nav-link<?= $active('/allocations') ?>" href="<?= e(url('/allocations')) ?>">
                <span class="nav-dot"></span> Allocations
            </a>
        <?php endif; ?>

        <!-- Assessments (teachers + admin) -->
        <?php if (in_array('teacher', $roles, true) || in_array('class_teacher', $roles, true) || $isAdmin || in_array('director_of_studies', $roles, true) || in_array('head_teacher', $roles, true)): ?>
            <div class="nav-label">ASSESSMENTS</div>
            <a class="nav-link<?= $active('/frameworks') ?>" href="<?= e(url('/frameworks')) ?>">
                <span class="nav-dot"></span> Frameworks
            </a>
            <a class="nav-link<?= $active('/activities') ?>" href="<?= e(url('/activities')) ?>">
                <span class="nav-dot"></span> Activities
            </a>
            <a class="nav-link<?= $active('/approvals') ?>" href="<?= e(url('/approvals')) ?>">
                <span class="nav-dot"></span> Approvals
            </a>
        <?php endif; ?>

        <!-- Reports -->
        <?php if ($isAdmin || in_array('head_teacher', $roles, true) || in_array('class_teacher', $roles, true) || in_array('director_of_studies', $roles, true)): ?>
            <div class="nav-label">REPORTS</div>
            <a class="nav-link<?= $active('/report-cards') ?>" href="<?= e(url('/report-cards')) ?>">
                <span class="nav-dot"></span> Report Cards
            </a>
            <a class="nav-link<?= $active('/reports') ?>" href="<?= e(url('/reports')) ?>">
                <span class="nav-dot"></span> Reports
            </a>
        <?php endif; ?>

        <!-- Operations -->
        <?php if (in_array('teacher', $roles, true) || in_array('class_teacher', $roles, true) || $isAdmin): ?>
            <div class="nav-label">OPERATIONS</div>
            <a class="nav-link<?= $active('/attendance') ?>" href="<?= e(url('/attendance')) ?>">
                <span class="nav-dot"></span> Attendance
            </a>
            <a class="nav-link<?= $active('/announcements') ?>" href="<?= e(url('/announcements')) ?>">
                <span class="nav-dot"></span> Announcements
            </a>
            <a class="nav-link<?= $active('/communications') ?>" href="<?= e(url('/communications')) ?>">
                <span class="nav-dot"></span> Communications
            </a>
        <?php endif; ?>

        <!-- Administration -->
        <?php if ($isAdmin): ?>
            <div class="nav-label">ADMINISTRATION</div>
            <a class="nav-link<?= $active('/users') ?>" href="<?= e(url('/users')) ?>">
                <span class="nav-dot"></span> Users
            </a>
            <a class="nav-link<?= $active('/billing') ?>" href="<?= e(url('/billing')) ?>">
                <span class="nav-dot"></span> Billing
            </a>
            <a class="nav-link<?= $active('/settings') ?>" href="<?= e(url('/settings')) ?>">
                <span class="nav-dot"></span> System Settings
            </a>
        <?php endif; ?>

        <!-- Parent links -->
        <?php if (in_array('parent', $roles, true)): ?>
            <div class="nav-label">MY CHILDREN</div>
            <a class="nav-link<?= $active('/parent') ?>" href="<?= e(url('/parent')) ?>">
                <span class="nav-dot"></span> Children
            </a>
            <a class="nav-link<?= $active('/parent/results') ?>" href="<?= e(url('/parent/results')) ?>">
                <span class="nav-dot"></span> Results
            </a>
            <a class="nav-link<?= $active('/parent/attendance') ?>" href="<?= e(url('/parent/attendance')) ?>">
                <span class="nav-dot"></span> Attendance
            </a>
            <a class="nav-link<?= $active('/parent/report-cards') ?>" href="<?= e(url('/parent/report-cards')) ?>">
                <span class="nav-dot"></span> Report Cards
            </a>
        <?php endif; ?>

        <div class="sidebar-bottom">
            <div class="user-mini">
                <div class="avatar">
                    <?= e(strtoupper(substr($user['first_name'] ?? 'U', 0, 1) . substr($user['last_name'] ?? '', 0, 1))) ?>
                </div>
                <div>
                    <b><?= e($user['first_name'] . ' ' . $user['last_name']) ?></b>
                    <small><?= e($roles[0] ?? 'user') ?></small>
                </div>
            </div>
            <form method="POST" action="<?= e(url('/logout')) ?>">
                <input type="hidden" name="_csrf_token" value="<?= e(\Core\Csrf::token()) ?>">
                <button class="nav-link" style="width:100%;border:0;background:none;text-align:left;cursor:pointer">
                    <span class="nav-dot"></span> Sign Out
                </button>
            </form>
        </div>
    </aside>

    <!-- ======================== MAIN AREA ======================== -->
    <div class="main-area">
        <header class="topbar">
            <div>
                <h1><?= e($title ?? 'Dashboard') ?></h1>
            </div>
            <div class="topbar-right">
                <span class="status-pill">Active</span>
                <div class="top-avatar">
                    <?= e(strtoupper(substr($user['first_name'] ?? 'U', 0, 1))) ?>
                </div>
            </div>
        </header>

        <main class="content">
            <?php if ($msg = \Core\Session::flash('success')): ?>
                <div class="alert alert-success"><?= e($msg) ?></div>
            <?php endif; ?>
            <?php if ($msg = \Core\Session::flash('error')): ?>
                <div class="alert alert-danger"><?= e($msg) ?></div>
            <?php endif; ?>

            <?= $content ?>
        </main>

        <footer class="footer">
            <?= date('Y') ?> · <?= e($schoolName) ?>
        </footer>
    </div>
</div>

</body>
</html>