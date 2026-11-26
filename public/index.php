<?php
declare(strict_types=1);

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

require dirname(__DIR__).'/app/Core/Database.php';
require dirname(__DIR__).'/app/Core/Security.php';
require dirname(__DIR__).'/app/Core/Audit.php';
require dirname(__DIR__).'/app/Services/AssessmentService.php';

use App\Core\Database;
use App\Core\Security;
use App\Core\Audit;
use App\Services\AssessmentService;

class_alias(\App\Core\Security::class, 'Security');
class_alias(\App\Core\Database::class, 'Database');
class_alias(\App\Core\Audit::class, 'Audit');
class_alias(\App\Services\AssessmentService::class, 'AssessmentService');

if (!function_exists('takeFlash')) {
    function takeFlash(): ?array {
        $f = $_SESSION['_flash'] ?? null;
        unset($_SESSION['_flash']);
        return $f;
    }
}
if (!function_exists('flash')) {
    function flash(string $type, string $message): void {
        $_SESSION['_flash'] = ['type' => $type, 'message' => $message];
    }
}
if (!function_exists('redirect')) {
    function redirect(string $page): never {
        header('Location: index.php?page=' . urlencode($page));
        exit;
    }
}

$app = require dirname(__DIR__).'/config/app.php';
Security::boot($app);

$installed = dirname(__DIR__).'/config/installed.php';
if (!is_file($installed)) { header('Location: ../install.php'); exit; }
$dbConfig = require $installed;
try { $db = Database::connect($dbConfig); }
catch (Throwable $e) {
    http_response_code(503);
    exit('Database connection failed. Check XAMPP MySQL and installation settings.');
}

set_exception_handler(static function (Throwable $e): void {
    error_log('[SchoolAssess UG] '.$e::class.': '.$e->getMessage().' in '.$e->getFile().':'.$e->getLine());
    http_response_code(500);
    echo '<pre style="padding:20px;background:#f8f9fa;border:1px solid #ddd;margin:20px;font-family:monospace">';
    echo 'ERROR: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . "\n\n";
    echo 'FILE: ' . htmlspecialchars($e->getFile(), ENT_QUOTES, 'UTF-8') . ':' . $e->getLine() . "\n\n";
    echo 'TRACE: ' . "\n" . htmlspecialchars($e->getTraceAsString(), ENT_QUOTES, 'UTF-8');
    echo '</pre>';
    echo '<p style="padding:0 20px"><a href="index.php">Return to the application</a></p>';
});

$page = $_GET['page'] ?? (Security::user() ? 'dashboard' : 'login');
$action = $_GET['action'] ?? '';

function schoolId(): ?int {
    $u = Security::user();
    return isset($u['school_id']) ? (int)$u['school_id'] : null;
}
function tenantSql(string $sql): string { return $sql; }
function go(string $p): never { header('Location: index.php?page='.urlencode($p)); exit; }
function msg(string $type, string $text): void { $_SESSION['_flash'] = ['type'=>$type, 'message'=>$text]; }

function renderPage(string $view, array $data = []): void {
    $file = dirname(__DIR__).'/app/Views/'.$view.'.php';
    if (!is_file($file)) {
        http_response_code(500);
        exit('View not found: '.htmlspecialchars($view, ENT_QUOTES, 'UTF-8'));
    }
    extract($data, EXTR_SKIP);
    ob_start();
    require $file;
    $content = ob_get_clean();

    $layout = Security::user() ? 'layout.php' : 'layout_auth.php';
    require dirname(__DIR__).'/app/Views/'.$layout;
}

function audit(PDO $db, string $action, string $entity, ?int $id = null, array $details = []): void {
    $u = Security::user();
    Audit::log($db, $u['school_id'] ?? null, $u['id'] ?? null, $action, $entity, $id, $details);
}

// Helper for class label with section
function classLabel(string $classColumn = 'class_name', string $sectionColumn = 'section'): string {
    return "CONCAT({$classColumn}, ' (',
        CASE {$sectionColumn}
            WHEN 'nursery' THEN 'Nursery'
            WHEN 'lower_primary' THEN 'Lower Primary'
            WHEN 'upper_primary' THEN 'Upper Primary'
            WHEN 'a_level' THEN 'A-Level'
            ELSE 'O-Level'
        END, ')')";
}

// ─── Logout ──────────────────────────────────────────────────────────────────
if ($page === 'logout') { $_SESSION = []; session_regenerate_id(true); go('login'); }

// ─── Forgot password ──────────────────────────────────────────────────────
if ($page === 'forgot_password') {
    $message = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        Security::verifyCsrf();
        $email = strtolower(trim($_POST['email'] ?? ''));

        $q = $db->prepare("SELECT id, full_name FROM users WHERE email = ? AND status = 'active' LIMIT 1");
        $q->execute([$email]);
        $u = $q->fetch();

        if ($u) {
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', time() + 3600);
            $db->prepare('INSERT INTO password_resets(email, token, expires_at) VALUES(?,?,?)')
               ->execute([$email, $token, $expires]);

            $resetUrl = 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') .
                        rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') .
                        '/index.php?page=reset_password&token=' . urlencode($token);

            $sent = false;
            if (function_exists('mail')) {
                $subject = 'Reset your SchoolAssess UG password';
                $body = "Hello {$u['full_name']},\n\nUse the link below to reset your password. It expires in 1 hour.\n\n{$resetUrl}\n\nIf you did not request this, ignore this email.";
                $headers = 'From: no-reply@' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
                $sent = @mail($email, $subject, $body, $headers);
            }

            $message = $sent
                ? 'A reset link has been sent to your email.'
                : 'Email delivery is not configured. Give this link to the user manually:<br><br><a href="' . htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8') . '</a>';

            audit($db, 'password_reset_requested', 'users', (int)$u['id']);
        } else {
            $message = 'If that email exists in our system, a reset link has been generated.';
        }
    }
    renderPage('forgot_password', ['title' => 'Forgot password', 'message' => $message]);
    exit;
}

// ─── Reset password ───────────────────────────────────────────────────────
if ($page === 'reset_password') {
    $token = $_GET['token'] ?? '';
    $error = '';

    $q = $db->prepare("SELECT * FROM password_resets WHERE token = ? AND used_at IS NULL AND expires_at > NOW() LIMIT 1");
    $q->execute([$token]);
    $reset = $q->fetch();

    if (!$reset) {
        renderPage('reset_password', ['title' => 'Reset password', 'error' => 'This reset link is invalid or has expired.', 'valid' => false]);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        Security::verifyCsrf();
        $password = (string)($_POST['password'] ?? '');
        $confirm  = (string)($_POST['confirm'] ?? '');

        if (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters.';
        } elseif ($password !== $confirm) {
            $error = 'Passwords do not match.';
        } else {
            $hash = Security::hashPassword($password);
            $db->prepare('UPDATE users SET password_hash = ?, failed_attempts = 0, locked_until = NULL WHERE email = ?')
               ->execute([$hash, $reset['email']]);
            $db->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = ?')
               ->execute([$reset['id']]);
            audit($db, 'password_reset_completed', 'users', null, ['email' => $reset['email']]);
            msg('success', 'Password has been reset. You can now sign in.');
            go('login');
        }
    }

    renderPage('reset_password', ['title' => 'Reset password', 'error' => $error, 'valid' => true]);
    exit;
}

// ─── Login ───────────────────────────────────────────────────────────────────
if ($page === 'login') {
    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        Security::verifyCsrf();
        $email = strtolower(trim($_POST['email'] ?? ''));
        $q = $db->prepare("SELECT u.*,s.name AS school_name,s.status AS school_status,s.subscription_expires_at FROM users u LEFT JOIN schools s ON s.id=u.school_id WHERE u.email=? ORDER BY u.id DESC");
        $q->execute([$email]);
        $matches = $q->fetchAll();
        $u = null;
        foreach ($matches as $candidate) {
            if ($candidate['status'] === 'active'
                && (!$candidate['locked_until'] || strtotime($candidate['locked_until']) < time())
                && password_verify((string)$_POST['password'], $candidate['password_hash'])
                && ($candidate['role'] === 'platform_admin' || $candidate['school_status'] === 'active')) {
                $u = $candidate;
                break;
            }
        }
        if ($u) {
            $db->prepare('UPDATE users SET failed_attempts=0,locked_until=NULL,last_login_at=NOW() WHERE id=?')->execute([$u['id']]);
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => (int)$u['id'],
                'school_id' => $u['school_id'] ? (int)$u['school_id'] : null,
                'full_name' => $u['full_name'],
                'email' => $u['email'],
                'role' => $u['role'],
                'school_name' => $u['school_name'],
                'photo' => $u['photo'] ?? null
            ];
            audit($db, 'login', 'users', (int)$u['id']);
            go('dashboard');
        } else {
            if (!empty($matches)) {
                $failed = $matches[0];
                $attempt = (int)$failed['failed_attempts'] + 1;
                $lock = $attempt >= 5 ? date('Y-m-d H:i:s', time() + 900) : null;
                $db->prepare('UPDATE users SET failed_attempts=?,locked_until=? WHERE id=?')->execute([$attempt, $lock, $failed['id']]);
            }
            usleep(250000);
            $error = 'Invalid sign-in details or account unavailable. Please try again.';
        }
    }
    $csrfToken = Security::csrf();
    renderPage('login', ['title' => 'Sign in', 'error' => $error, 'csrfToken' => $csrfToken]);
    exit;
}

// ─── Auth & tenant checks ───────────────────────────────────────────────────
$user = Security::requireLogin();
$sid = $user['school_id'];
$schoolName = $user['school_name'] ?? 'Platform administration';

if ($user['role'] !== 'platform_admin' && $sid) {
    $q = $db->prepare("SELECT status,subscription_expires_at FROM schools WHERE id=?");
    $q->execute([$sid]);
    $sch = $q->fetch();
    if (!$sch || $sch['status'] !== 'active') {
        http_response_code(403);
        exit('This school account is not active. Contact platform support.');
    }
    if (!empty($sch['subscription_expires_at']) && $sch['subscription_expires_at'] < date('Y-m-d')) {
        http_response_code(402);
        exit('This school subscription has expired. Contact platform support to renew.');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !in_array($page, ['login', 'forgot_password', 'reset_password'], true)) {
    Security::verifyCsrf();
}

$role = $user['role'];

$adminRoles    = ['platform_admin','school_admin','headteacher'];
$academicRoles = ['platform_admin','school_admin','headteacher','deputy_headteacher','dos','teacher','class_teacher'];

// ─── Table definitions ──────────────────────────────────────────────────────
$tables = [
    'learners' => [
        'table' => 'learners',
        'title' => 'Learners',
        'desc' => 'Admissions, class placement and learner profiles.',
        'columns' => ['Admission No.','First name','Last name','Class','Stream','Status'],
        'fields' => ['admission_no','first_name','last_name','class_name','stream_name','status'],
        'select' => 'SELECT l.*,c.class_name,st.stream_name FROM learners l LEFT JOIN classes c ON c.id=l.class_id AND c.school_id=l.school_id LEFT JOIN streams st ON st.id=l.stream_id AND st.school_id=l.school_id',
        'create' => $adminRoles,
        'form' => [
            ['name'=>'admission_no','label'=>'Admission number','required'=>true],
            ['name'=>'first_name','label'=>'First name','required'=>true],
            ['name'=>'last_name','label'=>'Last name','required'=>true],
            ['name'=>'other_names','label'=>'Other names'],
            ['name'=>'gender','label'=>'Gender','type'=>'select','options'=>['male'=>'Male','female'=>'Female','other'=>'Other']],
            ['name'=>'date_of_birth','label'=>'Date of birth','type'=>'date'],
            ['name'=>'class_id','label'=>'Class','type'=>'select','options'=>'classes'],
            ['name'=>'stream_id','label'=>'Stream','type'=>'select','options'=>'streams'],
            ['name'=>'admission_date','label'=>'Admission date','type'=>'date'],
            ['name'=>'status','label'=>'Status','type'=>'select','required'=>true,'options'=>['active'=>'Active','transferred'=>'Transferred','completed'=>'Completed','inactive'=>'Inactive']],
            ['name'=>'photo','label'=>'Photo (JPEG, PNG, WebP, max 2 MB)','type'=>'file']
        ]
    ],
    'academic_years' => [
        'table' => 'academic_years',
        'title' => 'Academic years',
        'desc' => 'Set up academic years for school reporting.',
        'columns' => ['Year','Start date','End date','Current'],
        'fields' => ['year_name','start_date','end_date','is_current'],
        'select' => 'SELECT * FROM academic_years',
        'create' => $adminRoles,
        'form' => [
            ['name'=>'year_name','label'=>'Year name','required'=>true],
            ['name'=>'start_date','label'=>'Start date','type'=>'date','required'=>true],
            ['name'=>'end_date','label'=>'End date','type'=>'date','required'=>true],
            ['name'=>'is_current','label'=>'Current year','type'=>'select','required'=>true,'options'=>['0'=>'No','1'=>'Yes']]
        ]
    ],
    'terms' => [
        'table' => 'terms',
        'title' => 'Terms',
        'desc' => 'Configure terms within each academic year.',
        'columns' => ['Term','Academic year','Start','End','Status'],
        'fields' => ['term_name','year_name','start_date','end_date','status'],
        'select' => 'SELECT t.*,y.year_name FROM terms t JOIN academic_years y ON y.id=t.academic_year_id AND y.school_id=t.school_id',
        'create' => $adminRoles,
        'form' => [
            ['name'=>'academic_year_id','label'=>'Academic year','type'=>'select','options'=>'academic_years'],
            ['name'=>'term_name','label'=>'Term name','required'=>true],
            ['name'=>'start_date','label'=>'Start date','type'=>'date','required'=>true],
            ['name'=>'end_date','label'=>'End date','type'=>'date','required'=>true],
            ['name'=>'status','label'=>'Status','type'=>'select','required'=>true,'options'=>['planned'=>'Planned','open'=>'Open','closed'=>'Closed']]
        ]
    ],
    'classes' => [
        'table' => 'classes',
        'title' => 'Classes',
        'desc' => 'Manage class levels and year groups.',
        'columns' => ['Class','Level','Section'],
        'fields' => ['class_name','level_type','section'],
        'select' => 'SELECT * FROM classes',
        'create' => $adminRoles,
        'form' => [
            ['name'=>'class_name','label'=>'Class name','required'=>true],
            ['name'=>'level_type','label'=>'Level','type'=>'select','required'=>true,'options'=>['primary'=>'Primary','secondary'=>'Secondary']],
            ['name'=>'section','label'=>'Section','type'=>'select','required'=>true,'options'=>[
                'nursery'       => 'Nursery',
                'lower_primary' => 'Lower Primary (P.1-P.3)',
                'upper_primary' => 'Upper Primary (P.4-P.7)',
                'o_level'       => 'O-Level (S.1-S.4)',
                'a_level'       => 'A-Level (S.5-S.6)'
            ]]
        ]
    ],
    'streams' => [
        'table' => 'streams',
        'title' => 'Streams',
        'desc' => 'Create class streams and divisions.',
        'columns' => ['Stream','Class'],
        'fields' => ['stream_name','class_name'],
        'select' => 'SELECT st.*,c.class_name FROM streams st JOIN classes c ON c.id=st.class_id AND c.school_id=st.school_id',
        'create' => $adminRoles,
        'form' => [
            ['name'=>'class_id','label'=>'Class','type'=>'select','options'=>'classes'],
            ['name'=>'stream_name','label'=>'Stream name','required'=>true]
        ]
    ],
    'subjects' => [
        'table' => 'subjects',
        'title' => 'Subjects',
        'desc' => 'Manage subjects offered by the school.',
        'columns' => ['Code','Subject','Active'],
        'fields' => ['subject_code','subject_name','active'],
        'select' => 'SELECT * FROM subjects',
        'create' => $adminRoles,
        'form' => [
            ['name'=>'subject_code','label'=>'Subject code'],
            ['name'=>'subject_name','label'=>'Subject name','required'=>true]
        ]
    ],
    'staff' => [
        'table' => 'users',
        'title' => 'Staff',
        'desc' => 'Staff accounts and role assignments.',
        'columns' => ['Name','Email','Role','Status'],
        'fields' => ['full_name','email','role','status'],
        'select' => "SELECT * FROM users WHERE role NOT IN ('learner','parent','platform_admin')",
        'create' => $adminRoles,
        'form' => [
            ['name'=>'full_name','label'=>'Full name','required'=>true],
            ['name'=>'email','label'=>'Email','type'=>'email','required'=>true],
            ['name'=>'phone','label'=>'Phone'],
            ['name'=>'role','label'=>'Role','type'=>'select','required'=>true,'options'=>['school_admin'=>'School administrator','headteacher'=>'Headteacher','deputy_headteacher'=>'Deputy headteacher','dos'=>'Director of studies','teacher'=>'Teacher','class_teacher'=>'Class teacher']],
            ['name'=>'password','label'=>'Temporary password','type'=>'password','required'=>true],
            ['name'=>'photo','label'=>'Photo (JPEG, PNG, WebP, max 2 MB)','type'=>'file']
        ]
    ],
    'users' => [
        'table' => 'users',
        'title' => 'User accounts',
        'desc' => 'Manage staff and portal accounts.',
        'columns' => ['Name','Email','Role','Status'],
        'fields' => ['full_name','email','role','status'],
        'select' => 'SELECT * FROM users',
        'create' => ['platform_admin','school_admin'],
        'form' => [
            ['name'=>'full_name','label'=>'Full name','required'=>true],
            ['name'=>'email','label'=>'Email','type'=>'email','required'=>true],
            ['name'=>'role','label'=>'Role','type'=>'select','required'=>true,'options'=>['platform_admin'=>'Platform admin','school_admin'=>'School administrator','headteacher'=>'Headteacher','deputy_headteacher'=>'Deputy headteacher','dos'=>'Director of studies','teacher'=>'Teacher','class_teacher'=>'Class teacher','learner'=>'Learner','parent'=>'Parent']],
            ['name'=>'password','label'=>'Password','type'=>'password','required'=>true],
            ['name'=>'photo','label'=>'Photo (JPEG, PNG, WebP, max 2 MB)','type'=>'file']
        ]
    ],
    'departments' => [
        'table' => 'departments',
        'title' => 'Departments',
        'desc' => 'Organise staff and subject departments.',
        'columns' => ['Department'],
        'fields' => ['name'],
        'select' => 'SELECT * FROM departments',
        'create' => $adminRoles,
        'form' => [['name'=>'name','label'=>'Department name','required'=>true]]
    ],
    'teacher_allocations' => [
        'table' => 'teacher_allocations',
        'title' => 'Teacher allocations',
        'desc' => 'Allocate teachers to classes and subjects for an academic year.',
        'columns' => ['Teacher','Class','Subject','Academic year'],
        'fields' => ['teacher_name','class_name','subject_name','year_name'],
        'select' => 'SELECT a.*,u.full_name teacher_name,c.class_name,s.subject_name,y.year_name FROM teacher_allocations a JOIN users u ON u.id=a.teacher_user_id AND u.school_id=a.school_id JOIN classes c ON c.id=a.class_id AND c.school_id=a.school_id JOIN subjects s ON s.id=a.subject_id AND s.school_id=a.school_id JOIN academic_years y ON y.id=a.academic_year_id AND y.school_id=a.school_id',
        'create' => $adminRoles,
        'form' => [
            ['name'=>'teacher_user_id','label'=>'Teacher','type'=>'select','options'=>'teachers','required'=>true],
            ['name'=>'class_id','label'=>'Class','type'=>'select','options'=>'classes','required'=>true],
            ['name'=>'subject_id','label'=>'Subject','type'=>'select','options'=>'subjects','required'=>true],
            ['name'=>'academic_year_id','label'=>'Academic year','type'=>'select','options'=>'academic_years','required'=>true]
        ]
    ],
    'curriculum_frameworks' => [
        'table' => 'curriculum_frameworks',
        'title' => 'Curriculum frameworks',
        'desc' => 'Configure the curriculum frameworks used by this school.',
        'columns' => ['Framework','Level','Version','Active'],
        'fields' => ['framework_name','level_type','version_label','active'],
        'select' => 'SELECT * FROM curriculum_frameworks',
        'create' => $adminRoles,
        'form' => [
            ['name'=>'framework_name','label'=>'Framework name','required'=>true],
            ['name'=>'level_type','label'=>'Level','type'=>'select','required'=>true,'options'=>['primary'=>'Primary','secondary'=>'Secondary','both'=>'Both']],
            ['name'=>'version_label','label'=>'Version / reference'],
            ['name'=>'active','label'=>'Active','type'=>'select','required'=>true,'options'=>['1'=>'Yes','0'=>'No']]
        ]
    ],
    'competencies' => [
        'table' => 'competencies',
        'title' => 'Competencies & outcomes',
        'desc' => 'Define competencies, strands, sub-strands and learning outcomes.',
        'columns' => ['Competency','Framework','Subject','Strand','Sub-strand'],
        'fields' => ['competency_name','framework_name','subject_name','strand','sub_strand'],
        'select' => 'SELECT c.*,f.framework_name,s.subject_name FROM competencies c JOIN curriculum_frameworks f ON f.id=c.framework_id AND f.school_id=c.school_id LEFT JOIN subjects s ON s.id=c.subject_id AND s.school_id=c.school_id',
        'create' => $adminRoles,
        'form' => [
            ['name'=>'framework_id','label'=>'Framework','type'=>'select','options'=>'curriculum_frameworks','required'=>true],
            ['name'=>'subject_id','label'=>'Subject','type'=>'select','options'=>'subjects'],
            ['name'=>'competency_name','label'=>'Competency','required'=>true],
            ['name'=>'strand','label'=>'Strand'],
            ['name'=>'sub_strand','label'=>'Sub-strand'],
            ['name'=>'learning_outcome','label'=>'Learning outcome','type'=>'textarea'],
            ['name'=>'assessment_criteria','label'=>'Assessment criteria','type'=>'textarea']
        ]
    ],
    'grading_scales' => [
        'table' => 'grading_scales',
        'title' => 'Grading scales',
        'desc' => 'Configure school-approved achievement levels and score ranges.',
        'columns' => ['Scale','Minimum','Maximum','Achievement level','Descriptor'],
        'fields' => ['scale_name','min_score','max_score','achievement_level','descriptor'],
        'select' => 'SELECT * FROM grading_scales',
        'create' => $adminRoles,
        'form' => [
            ['name'=>'scale_name','label'=>'Scale name','required'=>true],
            ['name'=>'min_score','label'=>'Minimum score','type'=>'number','step'=>'0.01','required'=>true],
            ['name'=>'max_score','label'=>'Maximum score','type'=>'number','step'=>'0.01','required'=>true],
            ['name'=>'achievement_level','label'=>'Achievement level','required'=>true],
            ['name'=>'descriptor','label'=>'Descriptor']
        ]
    ],
    'guardians' => [
        'table' => 'guardians',
        'title' => 'Guardians',
        'desc' => 'Link parents and guardians to learner profiles.',
        'columns' => ['Learner','Guardian','Relationship','Phone','Email'],
        'fields' => ['admission_no','full_name','relationship','phone','email'],
        'select' => 'SELECT g.*,l.admission_no FROM guardians g JOIN learners l ON l.id=g.learner_id AND l.school_id=g.school_id',
        'create' => $adminRoles,
        'form' => [
            ['name'=>'learner_id','label'=>'Learner','type'=>'select','options'=>'learners','required'=>true],
            ['name'=>'full_name','label'=>'Guardian full name','required'=>true],
            ['name'=>'relationship','label'=>'Relationship'],
            ['name'=>'phone','label'=>'Phone'],
            ['name'=>'email','label'=>'Email','type'=>'email'],
            ['name'=>'is_primary','label'=>'Primary guardian','type'=>'select','required'=>true,'options'=>['1'=>'Yes','0'=>'No']]
        ]
    ],
    'announcements' => [
        'table' => 'announcements',
        'title' => 'Announcements',
        'desc' => 'Publish notices to school communities.',
        'columns' => ['Title','Audience','Published'],
        'fields' => ['title','audience','published_at'],
        'select' => 'SELECT * FROM announcements',
        'create' => $adminRoles,
        'form' => [
            ['name'=>'title','label'=>'Title','required'=>true],
            ['name'=>'audience','label'=>'Audience','type'=>'select','required'=>true,'options'=>['all'=>'Everyone','teachers'=>'Teachers','learners'=>'Learners','parents'=>'Parents']],
            ['name'=>'body','label'=>'Message','type'=>'textarea','required'=>true]
        ]
    ],
];

// ─── Platform schools ────────────────────────────────────────────────────────
if ($page === 'platform_schools' || $page === 'schools') {
    if ($role !== 'platform_admin' || $sid !== null) {
        http_response_code(403);
        exit('Platform administrator access required.');
    }

    if (in_array($action, ['suspend','activate'], true) && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $target = (int)($_POST['id'] ?? 0);
        $status = $action === 'suspend' ? 'suspended' : 'active';
        $stmt = $db->prepare('UPDATE schools SET status=? WHERE id=?');
        $stmt->execute([$status, $target]);
        if ($stmt->rowCount() === 0) {
            msg('error', 'School not found or status unchanged.');
        } else {
            audit($db, 'school_' . $action, 'schools', $target);
            msg('success', 'School status updated to ' . $status . '.');
        }
        go('platform_schools');
    }

    if ($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        renderPage('platform_school_form', ['title' => 'Onboard a school']);
        exit;
    }

    if ($action === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $school = trim($_POST['name'] ?? '');
        $code = strtoupper(trim($_POST['school_code'] ?? ''));
        $email = strtolower(trim($_POST['email'] ?? ''));
        $an = trim($_POST['admin_name'] ?? '');
        $ae = strtolower(trim($_POST['admin_email'] ?? ''));
        $ap = (string)($_POST['admin_password'] ?? '');
        if (!$school || !$an || !preg_match('/^[A-Z0-9_-]{3,40}$/', $code) || !filter_var($ae, FILTER_VALIDATE_EMAIL) || strlen($ap) < 12 || !in_array($_POST['school_type'] ?? '', ['primary','secondary','combined'], true)) {
            throw new RuntimeException('Check the school details and ensure the administrator password has at least 12 characters.');
        }
        $db->beginTransaction();
        try {
            $db->prepare("INSERT INTO schools(school_code,name,school_type,email,phone,address,status,subscription_expires_at) VALUES(?,?,?,?,?,?,'active',DATE_ADD(CURDATE(), INTERVAL 30 DAY))")
                ->execute([$code, $school, $_POST['school_type'], $email, trim($_POST['phone'] ?? ''), trim($_POST['address'] ?? '')]);
            $newSid = (int)$db->lastInsertId();
            $db->prepare("INSERT INTO users(school_id,full_name,email,password_hash,role,status) VALUES(?,?,?,?,'school_admin','active')")
                ->execute([$newSid, $an, $ae, Security::hashPassword($ap)]);
            $db->commit();
            audit($db, 'school_onboarded', 'schools', $newSid);
            msg('success', 'School onboarded and administrator account created.');
            go('platform_schools');
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    $rows = $db->query('SELECT s.*,COUNT(u.id) user_count FROM schools s LEFT JOIN users u ON u.school_id=s.id GROUP BY s.id ORDER BY s.id DESC')->fetchAll();
    renderPage('platform_schools', ['title' => 'Platform schools', 'rows' => $rows]);
    exit;
}

// ─── Subscription plans ─────────────────────────────────────────────────────
if ($page === 'plans') {
    if ($role !== 'platform_admin' || $sid !== null) {
        http_response_code(403);
        exit('Platform administrator access required.');
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $name  = trim($_POST['plan_name'] ?? '');
        $price = (float)($_POST['price_ugx'] ?? 0);
        $cycle = $_POST['billing_cycle'] ?? '';
        $limit = trim((string)($_POST['learner_limit'] ?? ''));

        if (!$name || $price < 0 || !in_array($cycle, ['monthly','termly','annually'], true)
            || ($limit !== '' && (!ctype_digit($limit) || (int)$limit < 1))) {
            throw new RuntimeException('Enter a valid plan name, price, billing cycle and learner limit.');
        }

        $db->prepare('INSERT INTO subscription_plans(plan_name,price_ugx,billing_cycle,learner_limit,features,active) VALUES(?,?,?,?,?,1)')
           ->execute([$name, $price, $cycle, $limit === '' ? null : (int)$limit, json_encode(['assessment'=>true,'attendance'=>true,'reports'=>true])]);

        audit($db, 'subscription_plan_created', 'subscription_plans', (int)$db->lastInsertId());
        msg('success', 'Subscription plan created.');
        go('plans');
    }

    $rows = $db->query('SELECT * FROM subscription_plans ORDER BY id DESC')->fetchAll();
    renderPage('plans', ['title' => 'Subscription plans', 'rows' => $rows]);
    exit;
}

// ─── Payments / Invoices ────────────────────────────────────────────────────
if ($page === 'payments' || $page === 'subscriptions') {
    if ($role !== 'platform_admin' || $sid !== null) {
        http_response_code(403);
        exit('Platform administrator access required.');
    }

    if ($action === 'mark_paid' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $invoiceId = (int)($_POST['invoice_id'] ?? 0);
        $stmt = $db->prepare("UPDATE invoices SET status='paid' WHERE id=? AND status='pending'");
        $stmt->execute([$invoiceId]);
        if ($stmt->rowCount() === 0) {
            msg('error', 'Invoice not found or already paid.');
        } else {
            $inv = $db->prepare('SELECT school_id FROM invoices WHERE id=?');
            $inv->execute([$invoiceId]);
            $schoolId = (int)$inv->fetchColumn();
            if ($schoolId) {
                $db->prepare("UPDATE schools SET subscription_expires_at = DATE_ADD(GREATEST(subscription_expires_at, CURDATE()), INTERVAL 30 DAY) WHERE id=?")
                   ->execute([$schoolId]);
            }
            audit($db, 'invoice_marked_paid', 'invoices', $invoiceId);
            msg('success', 'Invoice marked as paid. School subscription extended by 30 days.');
        }
        go('payments');
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['school_id'], $_POST['plan_id'])) {
        $schoolId = (int)$_POST['school_id'];
        $planId   = (int)$_POST['plan_id'];

        $s = $db->prepare('SELECT id FROM schools WHERE id=?');
        $s->execute([$schoolId]);
        $p = $db->prepare('SELECT * FROM subscription_plans WHERE id=? AND active=1');
        $p->execute([$planId]);
        $plan = $p->fetch();

        if (!$s->fetchColumn() || !$plan) {
            throw new RuntimeException('Select an active school and plan.');
        }

        $number = 'SA-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

        $db->prepare("INSERT INTO invoices(school_id,plan_id,invoice_number,amount_ugx,status,due_date) VALUES(?,?,?,?,'pending',?)")
           ->execute([$schoolId, $planId, $number, $plan['price_ugx'], ($_POST['due_date'] ?? '') ?: null]);

        audit($db, 'invoice_created', 'invoices', (int)$db->lastInsertId());
        msg('success', 'Pending invoice created. No payment has been recorded.');
        go('payments');
    }

    $rows = $db->query('
        SELECT i.*, s.name AS school_name, p.plan_name
        FROM invoices i
        JOIN schools s ON s.id = i.school_id
        JOIN subscription_plans p ON p.id = i.plan_id
        ORDER BY i.id DESC
    ')->fetchAll();

    $schools = $db->query('SELECT id,name FROM schools ORDER BY name')->fetchAll();
    $plans   = $db->query('SELECT id,plan_name,price_ugx FROM subscription_plans WHERE active=1 ORDER BY price_ugx')->fetchAll();

    renderPage('subscriptions', [
        'title'   => 'Subscriptions & invoices',
        'rows'    => $rows,
        'schools' => $schools,
        'plans'   => $plans,
    ]);
    exit;
}

// ─── Dashboard ──────────────────────────────────────────────────────────────
if ($page === 'dashboard') {
    $title = 'Dashboard';
    $stats = [];
    $workflow = [];
    $recent = [];
    $quickLinks = [];

    if ($role === 'platform_admin' && $sid === null) {
        foreach ([['Schools','schools','▦'],['Active schools','schools_active','✓'],['User accounts','users','♙'],['Pending invoices','invoices_pending','▤']] as [$label, $table, $icon]) {
            $sql = match($table) {
                'schools_active' => "SELECT COUNT(*) FROM schools WHERE status='active'",
                'invoices_pending' => "SELECT COUNT(*) FROM invoices WHERE status='pending'",
                default => "SELECT COUNT(*) FROM {$table}"
            };
            $stats[] = ['label'=>$label, 'value'=>$db->query($sql)->fetchColumn(), 'icon'=>$icon];
        }
        $recent = $db->query('SELECT a.action,a.entity,a.created_at,u.full_name FROM audit_logs a LEFT JOIN users u ON u.id=a.user_id ORDER BY a.id DESC LIMIT 8')->fetchAll();
        $schoolName = 'Platform administration';
        $quickLinks = [
            ['label'=>'Onboard a school', 'page'=>'platform_schools&action=create', 'icon'=>'＋'],
            ['label'=>'Plans', 'page'=>'plans', 'icon'=>'▤'],
            ['label'=>'Invoices', 'page'=>'payments', 'icon'=>'₵'],
            ['label'=>'Audit log', 'page'=>'audit', 'icon'=>'◉'],
        ];
    } elseif (in_array($role, ['learner','parent'], true)) {
        $quickLinks = [
            ['label'=>'My children', 'page'=>'parent', 'icon'=>'♙'],
            ['label'=>'Results', 'page'=>'reports', 'icon'=>'▦'],
        ];
    } else {
        foreach ([['Learners','learners','♙'],['Staff','users','♟'],['Classes','classes','▦'],['Subjects','subjects','▤']] as [$label, $table, $icon]) {
            $where = $table === 'users' ? "school_id=? AND role NOT IN ('learner','parent','platform_admin')" : 'school_id=?';
            $q = $db->prepare("SELECT COUNT(*) FROM {$table} WHERE {$where}");
            $q->execute([$sid]);
            $stats[] = ['label'=>$label, 'value'=>$q->fetchColumn(), 'icon'=>$icon];
        }
        $q = $db->prepare('SELECT status,COUNT(*) total FROM assessments WHERE school_id=? GROUP BY status');
        $q->execute([$sid]);
        $workflow = $q->fetchAll();
        $q = $db->prepare('SELECT a.action,a.entity,a.created_at,u.full_name FROM audit_logs a LEFT JOIN users u ON u.id=a.user_id WHERE a.school_id=? ORDER BY a.id DESC LIMIT 8');
        $q->execute([$sid]);
        $recent = $q->fetchAll();
        $quickLinks = [
            ['label'=>'Register learner', 'page'=>'learners&action=create', 'icon'=>'♙'],
            ['label'=>'Create assessment', 'page'=>'assessments&action=create', 'icon'=>'✦'],
            ['label'=>'Enter marks', 'page'=>'assessments', 'icon'=>'✎'],
            ['label'=>'Take attendance', 'page'=>'attendance', 'icon'=>'✓'],
            ['label'=>'Reports', 'page'=>'reports', 'icon'=>'▦'],
            ['label'=>'Staff', 'page'=>'staff', 'icon'=>'♟'],
            ['label'=>'Announcements', 'page'=>'announcements', 'icon'=>'📢'],
            ['label'=>'Audit log', 'page'=>'audit', 'icon'=>'◉'],
        ];
        if ($role === 'teacher' || $role === 'class_teacher') {
            $quickLinks = array_values(array_filter($quickLinks, fn($l) => !in_array($l['page'], ['staff','audit'], true)));
        }
    }
    renderPage('dashboard', compact('title','user','stats','workflow','recent','schoolName','quickLinks'));
    exit;
}

// ─── Generic table CRUD ─────────────────────────────────────────────────────
if (isset($tables[$page])) {
    $viewRoles = match($page) {
        'learners' => ['platform_admin','school_admin','headteacher','deputy_headteacher','dos'],
        'users' => ['platform_admin','school_admin'],
        default => ['platform_admin','school_admin','headteacher','deputy_headteacher','dos','teacher','class_teacher']
    };
    if (!in_array($role, $viewRoles, true)) { http_response_code(403); exit('You do not have permission to view this module.'); }

    $cfg = $tables[$page];

    if (!in_array($role, $cfg['create'], true) && in_array($action, ['create','edit','save'], true)) {
        http_response_code(403);
        exit('You do not have permission to modify this module.');
    }

    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $values = [];
        $fields = $cfg['form'];
        foreach ($fields as $f) {
            $n = $f['name'];
            if ($n === 'password' || $n === 'photo') continue;
            $raw = trim((string)($_POST[$n] ?? ''));
            if ($raw === '' && in_array($n, ['date_of_birth','admission_date','gender','subject_id','version_label','strand','sub_strand','learning_outcome','assessment_criteria','descriptor','relationship','phone','email'], true)) {
                $raw = null;
            }
            $values[$n] = $raw;
        }

        if ($page === 'competencies') {
            $v = $db->prepare('SELECT id FROM curriculum_frameworks WHERE id=? AND school_id=?');
            $v->execute([$values['framework_id'], $sid]);
            if (!$v->fetchColumn()) throw new RuntimeException('Invalid curriculum framework selected.');
            if (!empty($values['subject_id'])) {
                $v = $db->prepare('SELECT id FROM subjects WHERE id=? AND school_id=?');
                $v->execute([$values['subject_id'], $sid]);
                if (!$v->fetchColumn()) throw new RuntimeException('Invalid subject selected.');
            }
        }
        if ($page === 'guardians') {
            $v = $db->prepare('SELECT id FROM learners WHERE id=? AND school_id=?');
            $v->execute([$values['learner_id'], $sid]);
            if (!$v->fetchColumn()) throw new RuntimeException('Invalid learner selected.');
            if (!empty($values['email']) && !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Enter a valid guardian email address.');
        }
        if ($page === 'teacher_allocations') {
            foreach (['teacher_user_id'=>'users','class_id'=>'classes','subject_id'=>'subjects','academic_year_id'=>'academic_years'] as $field => $table) {
                $extra = $field === 'teacher_user_id' ? " AND role IN ('teacher','class_teacher')" : '';
                $v = $db->prepare('SELECT id FROM ' . $table . ' WHERE id=? AND school_id=?' . $extra);
                $v->execute([$values[$field], $sid]);
                if (!$v->fetchColumn()) throw new RuntimeException('Invalid teacher allocation selection.');
            }
        }
        if ($page === 'grading_scales' && (float)$values['min_score'] > (float)$values['max_score']) {
            throw new RuntimeException('Minimum score cannot exceed maximum score.');
        }
        if ($page === 'streams' && isset($values['class_id'])) {
            $v = $db->prepare('SELECT id FROM classes WHERE id=? AND school_id=?');
            $v->execute([$values['class_id'], $sid]);
            if (!$v->fetchColumn()) throw new RuntimeException('Invalid class selected.');
        }
        if ($page === 'learners') {
            foreach (['class_id','stream_id'] as $fk) {
                if ($values[$fk] === '') $values[$fk] = null;
                else {
                    $v = $db->prepare("SELECT id FROM " . ($fk === 'class_id' ? 'classes' : 'streams') . " WHERE id=? AND school_id=?");
                    $v->execute([$values[$fk], $sid]);
                    if (!$v->fetchColumn()) throw new RuntimeException('Invalid school class/stream selected.');
                }
            }
            if (!empty($values['stream_id'])) {
                $v = $db->prepare('SELECT id FROM streams WHERE id=? AND class_id=? AND school_id=?');
                $v->execute([$values['stream_id'], $values['class_id'], $sid]);
                if (!$v->fetchColumn()) throw new RuntimeException('The selected stream does not belong to the selected class.');
            }
        }
        if (in_array($page, ['academic_years','terms'], true)) {
            if (strtotime($values['start_date']) === false || strtotime($values['end_date']) === false || $values['start_date'] > $values['end_date']) {
                throw new RuntimeException('The start date must be on or before the end date.');
            }
        }
        if ($page === 'staff' && !in_array($values['role'] ?? '', ['school_admin','headteacher','deputy_headteacher','dos','teacher','class_teacher'], true)) {
            throw new RuntimeException('Invalid role assignment.');
        }
        if ($page === 'users') {
            $allowedRoles = $role === 'platform_admin'
                ? ['platform_admin','school_admin','headteacher','deputy_headteacher','dos','teacher','class_teacher','learner','parent']
                : ['headteacher','deputy_headteacher','dos','teacher','class_teacher','learner','parent'];
            if (!in_array($values['role'] ?? '', $allowedRoles, true)) throw new RuntimeException('Invalid role assignment.');
        }
        if (($page === 'staff' || $page === 'users') && !filter_var((string)($values['email'] ?? ''), FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Enter a valid email address.');
        }
        if ($page === 'staff' || $page === 'users') {
            $newPassword = (string)($_POST['password'] ?? '');
            if ($newPassword !== '') {
                if (strlen($newPassword) < 12) throw new RuntimeException('New account passwords must be at least 12 characters.');
                $values['password_hash'] = Security::hashPassword($newPassword);
            } elseif (!$id) {
                throw new RuntimeException('Password is required for new accounts.');
            }
        }
        if ($page === 'announcements') {
            $values['created_by'] = $user['id'];
            $values['published_at'] = date('Y-m-d H:i:s');
        }
        if ($page === 'terms' && isset($values['academic_year_id'])) {
            $v = $db->prepare('SELECT id FROM academic_years WHERE id=? AND school_id=?');
            $v->execute([$values['academic_year_id'], $sid]);
            if (!$v->fetchColumn()) throw new RuntimeException('Invalid academic year.');
        }
        if ($page === 'classes') {
            if (!in_array($values['section'] ?? '', ['nursery','lower_primary','upper_primary','o_level','a_level'], true)) {
                throw new RuntimeException('Select a valid section.');
            }
        }

        if (in_array($page, ['learners','staff','users'], true) && !empty($_FILES['photo']['name'])) {
            $file = $_FILES['photo'];
            if ($file['error'] !== UPLOAD_ERR_OK) {
                throw new RuntimeException('Photo upload failed (error ' . $file['error'] . ').');
            }
            if ($file['size'] > 2 * 1024 * 1024) {
                throw new RuntimeException('Photo must be smaller than 2 MB.');
            }
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
            if (!isset($allowed[$mime])) {
                throw new RuntimeException('Photo must be a JPEG, PNG, or WebP image.');
            }
            $ext = $allowed[$mime];
            $prefix = $page === 'learners' ? 'learner' : 'user';
            $safeName = $prefix . '_' . $sid . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $destDir = dirname(__DIR__) . '/public/uploads/photos/';
            if (!is_dir($destDir)) {
                mkdir($destDir, 0775, true);
            }
            if (!move_uploaded_file($file['tmp_name'], $destDir . $safeName)) {
                throw new RuntimeException('Could not save uploaded photo.');
            }
            $values['photo'] = $safeName;
        }

        if ($page === 'users' || $page === 'staff') {
            $values['status'] = 'active';
        }

        // After saving a guardian, create/link a parent user account if email exists
        if ($page === 'guardians' && !empty($values['email'])) {
            $existing = $db->prepare("SELECT id FROM users WHERE email = ? AND school_id = ? LIMIT 1");
            $existing->execute([$values['email'], $sid]);
            $parentUserId = (int)$existing->fetchColumn();

            if (!$parentUserId) {
                $temp = bin2hex(random_bytes(4));
                $hash = Security::hashPassword($temp);
                $db->prepare("INSERT INTO users(school_id, full_name, email, password_hash, role, status) VALUES(?,?,?,?,'parent','active')")
                   ->execute([$sid, $values['full_name'], $values['email'], $hash]);
                $parentUserId = (int)$db->lastInsertId();
            }

            // After guardian ID is known (set below), link it.
            $pendingParentLink = $parentUserId;
        }

        if ($id) {
            $sets = [];
            $args = [];
            foreach ($values as $k => $v) { $sets[] = "{$k}=?"; $args[] = $v; }
            $args[] = $id;
            $args[] = $sid;
            $db->prepare('UPDATE ' . $cfg['table'] . ' SET ' . implode(',', $sets) . ' WHERE id=? AND school_id=?')->execute($args);
            audit($db, 'updated', $page, $id);
        } else {
            $cols = array_keys($values);
            $sql = 'INSERT INTO ' . $cfg['table'] . ' (school_id,' . implode(',', $cols) . ') VALUES (?,' . implode(',', array_fill(0, count($cols), '?')) . ')';
            $db->prepare($sql)->execute(array_merge([$sid], array_values($values)));
            $id = (int)$db->lastInsertId();
            audit($db, 'created', $page, $id);
        }

        // Link guardian to parent user if applicable
        if ($page === 'guardians' && isset($pendingParentLink)) {
            $db->prepare('UPDATE guardians SET user_id = ? WHERE id = ?')->execute([$pendingParentLink, $id]);
        }

        msg('success', $cfg['title'] . ' record saved.');
        go($page);
    }

    if ($action === 'create' || $action === 'edit') {
        $record = [];
        if ($action === 'edit') {
            $q = $db->prepare('SELECT * FROM ' . $cfg['table'] . ' WHERE id=? AND school_id=?');
            $q->execute([(int)($_GET['id'] ?? 0), $sid]);
            $record = $q->fetch() ?: [];
            if (!$record) { http_response_code(404); exit('Record not found.'); }
        }
        $formFields = $cfg['form'];
        foreach ($formFields as &$f) {
            if (is_string($f['options'] ?? null)) {
                $tbl = $f['options'];
                if ($tbl === 'teachers') {
                    $q = $db->prepare("SELECT id,full_name AS label FROM users WHERE school_id=? AND role IN ('teacher','class_teacher') ORDER BY label");
                    $q->execute([$sid]);
                } elseif ($tbl === 'learners') {
                    $q = $db->prepare("SELECT id,CONCAT(admission_no,' · ',first_name,' ',last_name) AS label FROM learners WHERE school_id=? ORDER BY label");
                    $q->execute([$sid]);
                } else {
                    $labelColumn = match($tbl) {
                        'classes' => "CONCAT(class_name, ' (',
                            CASE section
                                WHEN 'nursery' THEN 'Nursery'
                                WHEN 'lower_primary' THEN 'Lower Primary'
                                WHEN 'upper_primary' THEN 'Upper Primary'
                                WHEN 'a_level' THEN 'A-Level'
                                ELSE 'O-Level'
                            END, ')')",
                        'academic_years' => 'year_name',
                        'subjects' => 'subject_name',
                        'curriculum_frameworks' => 'framework_name',
                        default => 'stream_name'
                    };
                    $q = $db->prepare('SELECT id,' . $labelColumn . ' AS label FROM ' . $tbl . ' WHERE school_id=? ORDER BY label');
                    $q->execute([$sid]);
                }
                $f['options'] = array_column($q->fetchAll(), 'label', 'id');
            }
        }
        unset($f);
        renderPage('form', ['title' => ($action === 'edit' ? 'Edit ' : 'Add ') . $cfg['title'], 'page' => $page, 'record' => $record, 'formFields' => $formFields]);
        exit;
    }

    $sql = $cfg['select'];
    $alias = match(true) {
        str_starts_with($sql, 'SELECT t.') => 't',
        str_starts_with($sql, 'SELECT l.') => 'l',
        str_starts_with($sql, 'SELECT st.') => 'st',
        str_starts_with($sql, 'SELECT a.') => 'a',
        str_starts_with($sql, 'SELECT c.') => 'c',
        str_starts_with($sql, 'SELECT g.') => 'g',
        default => ''
    };
    $tenantColumn = $alias !== '' ? $alias . '.school_id' : 'school_id';
    if (str_contains($sql, 'WHERE')) {
        $sql .= ' AND ' . $tenantColumn . '=?';
    } else {
        $sql .= ' WHERE ' . $tenantColumn . '=?';
    }
    $args = [$sid];
    if (!empty($_GET['q'])) {
        $qv = '%' . trim($_GET['q']) . '%';
        $search = match($page) {
            'terms' => 't.term_name',
            'teacher_allocations' => 'u.full_name',
            'competencies' => 'c.competency_name',
            'guardians' => 'l.admission_no',
            'streams' => 'st.stream_name',
            'learners' => 'l.admission_no',
            default => $cfg['fields'][0]
        };
        $sql .= " AND {$search} LIKE ?";
        $args[] = $qv;
    }
    $sql .= ' ORDER BY ' . ($alias !== '' ? $alias . '.id' : 'id') . ' DESC LIMIT 300';
    $q = $db->prepare($sql);
    $q->execute($args);
    $rows = $q->fetchAll();

    if (($_GET['export'] ?? '') === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=schoolassess_' . $page . '_' . date('Ymd_His') . '.csv');
        $out = fopen('php://output', 'w');
        fputcsv($out, $cfg['columns']);
        foreach ($rows as $row) {
            $line = [];
            foreach ($cfg['fields'] as $field) {
                $value = (string)($row[$field] ?? '');
                if ($value !== '' && preg_match('/^[=+@\-]/', $value)) $value = "'" . $value;
                $line[] = $value;
            }
            fputcsv($out, $line);
        }
        fclose($out);
        exit;
    }

    $createUrl = in_array($role, $cfg['create'], true) ? 'index.php?page=' . $page . '&action=create' : null;
    renderPage('list', ['title' => $cfg['title'], 'description' => $cfg['desc'], 'page' => $page, 'columns' => $cfg['columns'], 'fields' => $cfg['fields'], 'rows' => $rows, 'createUrl' => $createUrl, 'actions' => true]);
    exit;
}

// ─── Assessments ────────────────────────────────────────────────────────────
if ($page === 'assessments') {
    if (!in_array($role, ['school_admin','headteacher','deputy_headteacher','dos','teacher','class_teacher'], true)) {
        http_response_code(403);
        exit('Assessment access denied.');
    }
    if ($action === 'create') {
        if (!in_array($role, ['school_admin','headteacher','dos','teacher'], true)) {
            http_response_code(403);
            exit('You cannot create assessments.');
        }
        $terms = $db->prepare('SELECT t.id,CONCAT(t.term_name," · ",y.year_name) label FROM terms t JOIN academic_years y ON y.id=t.academic_year_id AND y.school_id=t.school_id WHERE t.school_id=?');
        $terms->execute([$sid]);
        $classes = $db->prepare("SELECT id, CONCAT(class_name, ' (',
            CASE section
                WHEN 'nursery' THEN 'Nursery'
                WHEN 'lower_primary' THEN 'Lower Primary'
                WHEN 'upper_primary' THEN 'Upper Primary'
                WHEN 'a_level' THEN 'A-Level'
                ELSE 'O-Level'
            END, ')') AS label FROM classes WHERE school_id=? ORDER BY class_name");
        $classes->execute([$sid]);
        $subjects = $db->prepare('SELECT id,subject_name label FROM subjects WHERE school_id=?');
        $subjects->execute([$sid]);
        $options = ['terms' => $terms->fetchAll(), 'classes' => $classes->fetchAll(), 'subjects' => $subjects->fetchAll()];
        renderPage('assessment_create', ['title' => 'Create assessment', 'options' => $options]);
        exit;
    }
    if ($action === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $max = (float)$_POST['max_score'];
        if ($max <= 0) throw new RuntimeException('Maximum score must be greater than zero.');
        foreach (['term_id'=>'terms','class_id'=>'classes','subject_id'=>'subjects'] as $f => $t) {
            $v = $db->prepare("SELECT id FROM {$t} WHERE id=? AND school_id=?");
            $v->execute([(int)$_POST[$f], $sid]);
            if (!$v->fetchColumn()) throw new RuntimeException('Invalid ' . $f);
        }
        if (in_array($role, ['teacher','class_teacher'], true)) {
            $a = $db->prepare('SELECT academic_year_id FROM terms WHERE id=? AND school_id=?');
            $a->execute([(int)$_POST['term_id'], $sid]);
            $yearId = (int)$a->fetchColumn();
            $alloc = $db->prepare('SELECT id FROM teacher_allocations WHERE school_id=? AND teacher_user_id=? AND class_id=? AND subject_id=? AND academic_year_id=?');
            $alloc->execute([$sid, $user['id'], (int)$_POST['class_id'], (int)$_POST['subject_id'], $yearId]);
            if (!$alloc->fetchColumn()) throw new RuntimeException('You are not allocated to this class and subject for the selected academic year.');
        }
        $db->prepare('INSERT INTO assessments(school_id,term_id,class_id,subject_id,teacher_user_id,title,assessment_type,max_score,assessment_date) VALUES(?,?,?,?,?,?,?,?,?)')
            ->execute([$sid, (int)$_POST['term_id'], (int)$_POST['class_id'], (int)$_POST['subject_id'], $user['id'], trim($_POST['title']), (string)$_POST['assessment_type'], $max, $_POST['assessment_date'] ?: null]);
        $id = (int)$db->lastInsertId();
        $db->prepare('INSERT INTO workflow_history(school_id,assessment_id,actor_user_id,from_status,to_status,comment) VALUES(?,?,?,NULL,"draft","Assessment created")')->execute([$sid, $id, $user['id']]);
        audit($db, 'created', 'assessment', $id);
        msg('success', 'Assessment created.');
        go('assessments');
    }
    if ($action === 'marks') {
        if (!in_array($role, ['platform_admin','school_admin','headteacher','deputy_headteacher','dos','teacher','class_teacher'], true)) {
            http_response_code(403);
            exit('You cannot enter marks.');
        }
        $aid = (int)$_GET['id'];
        $q = $db->prepare('SELECT * FROM assessments WHERE id=? AND school_id=?');
        $q->execute([$aid, $sid]);
        $a = $q->fetch();
        if (!$a) exit('Assessment not found');
        if (!in_array($role, ['school_admin','headteacher'], true) && (int)$a['teacher_user_id'] !== (int)$user['id']) {
            http_response_code(403);
            exit('You may only enter marks for your own assessment.');
        }
        if (!in_array($a['status'], ['draft','returned'], true)) {
            http_response_code(409);
            exit('Marks are read-only after submission. The assessment must be returned for correction before editing.');
        }
        $l = $db->prepare('SELECT id,admission_no,first_name,last_name FROM learners WHERE school_id=? AND class_id=? AND status="active" ORDER BY last_name,first_name');
        $l->execute([$sid, $a['class_id']]);
        $learners = $l->fetchAll();
        $m = $db->prepare('SELECT learner_id,score,comment FROM assessment_marks WHERE school_id=? AND assessment_id=?');
        $m->execute([$sid, $aid]);
        $marks = [];
        foreach ($m->fetchAll() as $x) $marks[$x['learner_id']] = $x;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $db->beginTransaction();
            try {
                $save = $db->prepare('INSERT INTO assessment_marks(school_id,assessment_id,learner_id,score,comment,entered_by) VALUES(?,?,?,?,?,?) ON DUPLICATE KEY UPDATE score=VALUES(score),comment=VALUES(comment),entered_by=VALUES(entered_by)');
                foreach ($learners as $l) {
                    $raw = $_POST['score'][$l['id']] ?? '';
                    $score = AssessmentService::parseScore($raw, (float)$a['max_score']);
                    $save->execute([$sid, $aid, $l['id'], $score, trim($_POST['comment'][$l['id']] ?? ''), $user['id']]);
                }
                $db->commit();
                audit($db, 'marks_saved', 'assessment', $aid);
                msg('success', 'Marks saved. Blank scores remain unentered; zero is a valid score.');
                go('assessments');
            } catch (Throwable $e) {
                $db->rollBack();
                throw $e;
            }
        }
        renderPage('marks', ['title' => 'Enter assessment marks', 'assessment' => $a, 'learners' => $learners, 'marks' => $marks]);
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['operation'])) {
        $id = (int)($_POST['id'] ?? 0);
        $op = (string)($_POST['operation'] ?? '');
        $to = AssessmentService::transition($db, (int)$sid, $id, (int)$user['id'], $role, $op, (string)($_POST['comment'] ?? ''));
        audit($db, 'workflow_' . $op, 'assessment', $id);
        msg('success', 'Assessment moved to ' . $to . '.');
        go('assessments');
    }
    $sql = 'SELECT a.*,c.class_name,s.subject_name,u.full_name teacher_name,t.term_name FROM assessments a JOIN classes c ON c.id=a.class_id AND c.school_id=a.school_id JOIN subjects s ON s.id=a.subject_id AND s.school_id=a.school_id JOIN users u ON u.id=a.teacher_user_id AND u.school_id=a.school_id JOIN terms t ON t.id=a.term_id AND t.school_id=a.school_id WHERE a.school_id=?';
    $args = [$sid];
    if (in_array($role, ['teacher','class_teacher'], true)) {
        $sql .= ' AND a.teacher_user_id=?';
        $args[] = $user['id'];
    }
    $sql .= ' ORDER BY a.id DESC';
    $q = $db->prepare($sql);
    $q->execute($args);
    $rows = $q->fetchAll();
    renderPage('assessments', ['title' => 'Assessments', 'rows' => $rows, 'role' => $role]);
    exit;
}
if ($page === 'assessment_create') go('assessments');

// ─── Attendance ─────────────────────────────────────────────────────────────
if ($page === 'attendance') {
    if (!in_array($role, ['school_admin','headteacher','deputy_headteacher','dos','teacher','class_teacher'], true)) {
        http_response_code(403);
        exit('You cannot access attendance.');
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $class = (int)$_POST['class_id'];
        $date = (string)($_POST['attendance_date'] ?? '');
        $dateObj = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$dateObj || $dateObj->format('Y-m-d') !== $date) throw new RuntimeException('Enter a valid attendance date.');
        $c = $db->prepare('SELECT id FROM classes WHERE id=? AND school_id=?');
        $c->execute([$class, $sid]);
        if (!$c->fetchColumn()) throw new RuntimeException('Invalid class.');
        if (in_array($role, ['teacher','class_teacher'], true)) {
            $ay = $db->prepare('SELECT id FROM academic_years WHERE school_id=? AND is_current=1 ORDER BY id DESC LIMIT 1');
            $ay->execute([$sid]);
            $currentYear = (int)$ay->fetchColumn();
            if (!$currentYear) throw new RuntimeException('The school has not configured a current academic year. Contact the school administrator.');
            AssessmentService::assertTeacherAllocation($db, (int)$sid, (int)$user['id'], $class, $currentYear);
        }
        $q = $db->prepare('SELECT id FROM learners WHERE school_id=? AND class_id=? AND status="active"');
        $q->execute([$sid, $class]);
        $save = $db->prepare('INSERT INTO attendance(school_id,learner_id,class_id,attendance_date,status,reason,recorded_by) VALUES(?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE status=VALUES(status),reason=VALUES(reason),recorded_by=VALUES(recorded_by)');
        $db->beginTransaction();
        try {
            foreach ($q->fetchAll(PDO::FETCH_COLUMN) as $lid) {
                $st = $_POST['status'][$lid] ?? 'present';
                if (!in_array($st, ['present','absent','late','excused'], true)) $st = 'present';
                $save->execute([$sid, $lid, $class, $date, $st, trim($_POST['reason'][$lid] ?? ''), $user['id']]);
            }
            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
        audit($db, 'attendance_recorded', 'attendance', null, ['class_id' => $class, 'date' => $date]);
        msg('success', 'Attendance saved.');
        go('attendance');
    }
    $classSql = "SELECT id, CONCAT(class_name, ' (',
        CASE section
            WHEN 'nursery' THEN 'Nursery'
            WHEN 'lower_primary' THEN 'Lower Primary'
            WHEN 'upper_primary' THEN 'Upper Primary'
            WHEN 'a_level' THEN 'A-Level'
            ELSE 'O-Level'
        END, ')') AS class_name FROM classes WHERE school_id=?";
    $classArgs = [$sid];
    if (in_array($role, ['teacher','class_teacher'], true)) {
        $ay = $db->prepare('SELECT id FROM academic_years WHERE school_id=? AND is_current=1 ORDER BY id DESC LIMIT 1');
        $ay->execute([$sid]);
        $currentYear = (int)$ay->fetchColumn();
        if ($currentYear) {
            $classSql .= ' AND id IN (SELECT class_id FROM teacher_allocations WHERE school_id=? AND teacher_user_id=? AND academic_year_id=?)';
            array_push($classArgs, $sid, $user['id'], $currentYear);
        } else {
            $classSql .= ' AND 1=0';
        }
    }
    $classSql .= ' ORDER BY class_name';
    $q = $db->prepare($classSql);
    $q->execute($classArgs);
    $classes = $q->fetchAll();
    $records = [];
    if (isset($_GET['class_id'])) {
        $selectedClass = (int)$_GET['class_id'];
        $permittedIds = array_map(static fn($x) => (int)$x['id'], $classes);
        if (!in_array($selectedClass, $permittedIds, true)) { http_response_code(403); exit('You are not assigned to this class.'); }
        $l = $db->prepare('SELECT id,admission_no,first_name,last_name FROM learners WHERE school_id=? AND class_id=? AND status="active" ORDER BY last_name');
        $l->execute([$sid, $selectedClass]);
        $records = $l->fetchAll();
    }
    $title = 'Attendance';
    renderPage('attendance', compact('title', 'classes', 'records'));
    exit;
}

// ─── Reports ────────────────────────────────────────────────────────────────
if ($page === 'reports') {
    if (!in_array($role, ['school_admin','headteacher','deputy_headteacher','dos','teacher','class_teacher'], true)) {
        http_response_code(403);
        exit('You cannot access reports.');
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['snapshot'])) {
        $lid = (int)$_POST['learner_id'];
        $tid = (int)$_POST['term_id'];

        $l = $db->prepare('
            SELECT l.*,
                   CONCAT(c.class_name, " (",
                       CASE c.section
                           WHEN "nursery" THEN "Nursery"
                           WHEN "lower_primary" THEN "Lower Primary"
                           WHEN "upper_primary" THEN "Upper Primary"
                           WHEN "a_level" THEN "A-Level"
                           ELSE "O-Level"
                       END, ")") AS class_display,
                   c.class_name, c.section, st.stream_name
            FROM learners l
            LEFT JOIN classes c ON c.id = l.class_id AND c.school_id = l.school_id
            LEFT JOIN streams st ON st.id = l.stream_id AND st.school_id = l.school_id
            WHERE l.id = ? AND l.school_id = ?
        ');
        $l->execute([$lid, $sid]);
        $learner = $l->fetch();

        $t = $db->prepare('
            SELECT t.*, y.year_name
            FROM terms t
            LEFT JOIN academic_years y ON y.id = t.academic_year_id AND y.school_id = t.school_id
            WHERE t.id = ? AND t.school_id = ?
        ');
        $t->execute([$tid, $sid]);
        $term = $t->fetch();

        if (!$learner || !$term) {
            exit('Learner or term not found.');
        }

        if (in_array($role, ['teacher','class_teacher'], true)) {
            if (empty($learner['class_id'])) {
                throw new RuntimeException('This learner has no current class placement.');
            }
            AssessmentService::assertTeacherAllocation($db, (int)$sid, (int)$user['id'], (int)$learner['class_id'], (int)$term['academic_year_id']);
        }

        $m = $db->prepare('
            SELECT s.subject_name, a.title, a.max_score, m.score, m.comment
            FROM assessment_marks m
            JOIN assessments a ON a.id = m.assessment_id AND a.school_id = m.school_id
            JOIN subjects s ON s.id = a.subject_id AND s.school_id = a.school_id
            WHERE m.school_id = ?
              AND m.learner_id = ?
              AND a.term_id = ?
            ORDER BY s.subject_name, a.id
        ');
        $m->execute([$sid, $lid, $tid]);
        $results = $m->fetchAll();

        // Fetch grading scales for automatic grades
        $scales = $db->prepare('SELECT * FROM grading_scales WHERE school_id = ? ORDER BY min_score DESC');
        $scales->execute([$sid]);
        $scales = $scales->fetchAll();

        $gradeFor = function(float $pct) use ($scales): array {
            foreach ($scales as $s) {
                if ($pct >= (float)$s['min_score'] && $pct <= (float)$s['max_score']) {
                    return ['grade' => $s['achievement_level'], 'descriptor' => $s['descriptor']];
                }
            }
            return ['grade' => '—', 'descriptor' => ''];
        };

        $totalScore = 0;
        $totalMax = 0;
        foreach ($results as &$r) {
            $max = (float)($r['max_score'] ?? 0);
            $score = ($r['score'] !== null && $r['score'] !== '') ? (float)$r['score'] : null;
            $pct = ($max > 0 && $score !== null) ? round(($score / $max) * 100, 1) : null;
            $r['percentage'] = $pct;
            $r['grade_info'] = $pct !== null ? $gradeFor($pct) : ['grade' => '—', 'descriptor' => ''];
            if ($score !== null && $max > 0) {
                $totalScore += $score;
                $totalMax += $max;
            }
        }
        unset($r);

        $overallPct = $totalMax > 0 ? round(($totalScore / $totalMax) * 100, 1) : null;
        $overallGrade = $overallPct !== null ? $gradeFor($overallPct) : ['grade' => '—', 'descriptor' => ''];

        // Automated comments
        $autoTeacher = '';
        $autoHead = '';
        if ($overallPct !== null) {
            if ($overallPct >= 80) {
                $autoTeacher = 'Excellent performance. Keep up the outstanding work.';
                $autoHead    = 'An excellent result. Maintain this high standard.';
            } elseif ($overallPct >= 70) {
                $autoTeacher = 'Very good performance. Continue working hard.';
                $autoHead    = 'A very good result. Aim even higher next term.';
            } elseif ($overallPct >= 60) {
                $autoTeacher = 'Good performance. More revision will improve the result further.';
                $autoHead    = 'A good result. Focus on weaker subjects for improvement.';
            } elseif ($overallPct >= 50) {
                $autoTeacher = 'Fair performance. Increase effort and revision.';
                $autoHead    = 'You can do better. Work closely with your teachers.';
            } elseif ($overallPct >= 40) {
                $autoTeacher = 'Below average. More effort is needed.';
                $autoHead    = 'This result needs improvement. Seek academic support.';
            } else {
                $autoTeacher = 'Unsatisfactory. Significant improvement required.';
                $autoHead    = 'Immediate action is required. Meet with your teachers for guidance.';
            }
        }

        $classPosition = null;
        $totalLearners = null;
        if (!empty($learner['class_id'])) {
            $cnt = $db->prepare('SELECT COUNT(*) FROM learners WHERE school_id=? AND class_id=? AND status="active"');
            $cnt->execute([$sid, $learner['class_id']]);
            $totalLearners = (int)$cnt->fetchColumn();

            $avgQ = $db->prepare('
                SELECT m.learner_id,
                       SUM(m.score) AS total_score,
                       SUM(a.max_score) AS total_max
                FROM assessment_marks m
                JOIN assessments a ON a.id = m.assessment_id AND a.school_id = m.school_id
                JOIN learners l2 ON l2.id = m.learner_id AND l2.school_id = m.school_id
                WHERE m.school_id = ?
                  AND l2.class_id = ?
                  AND l2.status = "active"
                  AND a.term_id = ?
                  AND a.status IN ("approved","published")
                  AND m.score IS NOT NULL
                GROUP BY m.learner_id
            ');
            $avgQ->execute([$sid, $learner['class_id'], $tid]);
            $rows = $avgQ->fetchAll();

            $ranking = [];
            foreach ($rows as $r) {
                $max = (float)$r['total_max'];
                if ($max <= 0) continue;
                $pct = ((float)$r['total_score'] / $max) * 100;
                $ranking[] = ['learner_id' => (int)$r['learner_id'], 'pct' => $pct];
            }
            usort($ranking, fn($a, $b) => $b['pct'] <=> $a['pct']);

            foreach ($ranking as $idx => $entry) {
                if ($entry['learner_id'] === $lid) {
                    $classPosition = $idx + 1;
                    break;
                }
            }
        }

        $payload = [
            'learner' => $learner,
            'term' => $term,
            'results' => $results,
            'overall_pct' => $overallPct,
            'overall_grade' => $overallGrade,
            'auto_teacher_comment' => $autoTeacher,
            'auto_head_comment' => $autoHead,
            'generated_at' => date('c'),
            'class_position' => $classPosition,
            'total_learners' => $totalLearners,
        ];

        $db->prepare('INSERT INTO report_snapshots(school_id,learner_id,term_id,snapshot_json,generated_by) VALUES(?,?,?,?,?)')
            ->execute([$sid, $lid, $tid, json_encode($payload), $user['id']]);
        audit($db, 'report_snapshot_created', 'report_snapshot', $lid, ['term_id' => $tid]);

        $schoolRow = $db->prepare('SELECT name, address, phone, email, logo FROM schools WHERE id=?');
        $schoolRow->execute([$sid]);
        $schoolData = $schoolRow->fetch() ?: [];

        renderPage('report_snapshot', [
            'title' => 'Report card snapshot',
            'snapshot' => $payload,
            'schoolName' => $schoolData['name'] ?? $schoolName,
            'schoolAddress' => $schoolData['address'] ?? '',
            'schoolPhone' => $schoolData['phone'] ?? '',
            'schoolEmail' => $schoolData['email'] ?? '',
            'schoolLogo' => $schoolData['logo'] ?? '',
        ]);
        exit;
    }

    $learnerSql = 'SELECT l.id, l.admission_no, CONCAT(l.first_name," ",l.last_name) AS name
                   FROM learners l
                   WHERE l.school_id=? AND l.status="active"';
    $learnerArgs = [$sid];
    if (in_array($role, ['teacher','class_teacher'], true)) {
        $learnerSql .= ' AND l.class_id IN (
            SELECT class_id FROM teacher_allocations
            WHERE school_id=? AND teacher_user_id=?
              AND academic_year_id IN (SELECT id FROM academic_years WHERE school_id=? AND is_current=1)
        )';
        array_push($learnerArgs, $sid, $user['id'], $sid);
    }
    $learnerSql .= ' ORDER BY name';
    $l = $db->prepare($learnerSql);
    $l->execute($learnerArgs);
    $learners = $l->fetchAll();

    $t = $db->prepare('SELECT t.id, CONCAT(t.term_name," · ",y.year_name) AS label
                       FROM terms t
                       JOIN academic_years y ON y.id=t.academic_year_id AND y.school_id=t.school_id
                       WHERE t.school_id=? ORDER BY t.id DESC');
    $t->execute([$sid]);
    $terms = $t->fetchAll();

    renderPage('reports', ['title' => 'Reports', 'learners' => $learners, 'terms' => $terms]);
    exit;
}

// ─── Parent portal ──────────────────────────────────────────────────────────
if ($page === 'parent') {
    if ($role !== 'parent') { http_response_code(403); exit('Parent access required.'); }
    $q = $db->prepare('
        SELECT g.*, l.id learner_id, l.admission_no, l.first_name, l.last_name,
               c.class_name, c.section
        FROM guardians g
        JOIN learners l ON l.id = g.learner_id AND l.school_id = g.school_id
        LEFT JOIN classes c ON c.id = l.class_id AND c.school_id = l.school_id
        WHERE g.school_id = ? AND g.email = ?
        ORDER BY l.first_name
    ');
    $q->execute([$sid, $user['email']]);
    $children = $q->fetchAll();
    renderPage('parent_children', ['title' => 'My children', 'children' => $children]);
    exit;
}

// ─── Communication centre (send) ────────────────────────────────────────────
if ($page === 'communications' || $page === 'communication') {
    if (!in_array($role, ['platform_admin','school_admin','headteacher','deputy_headteacher','dos','teacher','class_teacher'], true)) {
        http_response_code(403);
        exit('Communication access denied.');
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['comm_action'] ?? '') === 'send') {
        $subject  = trim($_POST['subject'] ?? '');
        $body     = trim($_POST['body'] ?? '');
        $audience = $_POST['audience'] ?? 'all';
        $channel  = $_POST['channel'] ?? 'in_app';
        $classId  = (int)($_POST['class_id'] ?? 0) ?: null;

        if ($subject === '' || $body === '') {
            throw new RuntimeException('Subject and message are required.');
        }
        if (!in_array($audience, ['all','teachers','learners','parents','class'], true)) {
            throw new RuntimeException('Invalid audience.');
        }
        if (!in_array($channel, ['in_app','email','sms','all'], true)) {
            throw new RuntimeException('Invalid channel.');
        }
        if ($audience === 'class' && !$classId) {
            throw new RuntimeException('Select a class for class-specific messages.');
        }

        $db->beginTransaction();
        try {
            $db->prepare('INSERT INTO communications(school_id, sender_id, audience, class_id, subject, body, channel, status, sent_at) VALUES(?,?,?,?,?,?,?,"sent",NOW())')
               ->execute([$sid, $user['id'], $audience, $classId, $subject, $body, $channel]);
            $commId = (int)$db->lastInsertId();

            if ($audience === 'class') {
                $r = $db->prepare('SELECT u.id FROM users u JOIN learners l ON l.user_id = u.id WHERE l.class_id = ? AND l.school_id = ?');
                $r->execute([$classId, $sid]);
            } elseif ($audience === 'teachers') {
                $r = $db->prepare("SELECT id FROM users WHERE school_id = ? AND role IN ('teacher','class_teacher','dos','deputy_headteacher','headteacher','school_admin')");
                $r->execute([$sid]);
            } elseif ($audience === 'learners') {
                $r = $db->prepare('SELECT u.id FROM users u JOIN learners l ON l.user_id = u.id WHERE l.school_id = ?');
                $r->execute([$sid]);
            } elseif ($audience === 'parents') {
                $r = $db->prepare("SELECT id FROM users WHERE school_id = ? AND role = 'parent'");
                $r->execute([$sid]);
            } else {
                $r = $db->prepare('SELECT id FROM users WHERE school_id = ?');
                $r->execute([$sid]);
            }

            $recipients = $r->fetchAll(PDO::FETCH_COLUMN);
            $insert = $db->prepare('INSERT INTO communication_recipients(communication_id, user_id) VALUES(?,?)');
            foreach ($recipients as $rid) {
                $insert->execute([$commId, $rid]);
            }

            $db->commit();
            audit($db, 'communication_sent', 'communications', $commId, ['audience' => $audience, 'recipients' => count($recipients)]);
            msg('success', 'Message sent to ' . count($recipients) . ' recipient(s).');
            go('communication');
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    $classes = $db->prepare("SELECT id, CONCAT(class_name, ' (',
        CASE section
            WHEN 'nursery' THEN 'Nursery'
            WHEN 'lower_primary' THEN 'Lower Primary'
            WHEN 'upper_primary' THEN 'Upper Primary'
            WHEN 'a_level' THEN 'A-Level'
            ELSE 'O-Level'
        END, ')') AS class_name FROM classes WHERE school_id = ? ORDER BY class_name");
    $classes->execute([$sid]);
    $classes = $classes->fetchAll();

    $messages = $db->prepare('
        SELECT c.*, u.full_name AS sender_name,
               (SELECT COUNT(*) FROM communication_recipients cr WHERE cr.communication_id = c.id) AS recipient_count
        FROM communications c
        JOIN users u ON u.id = c.sender_id
        WHERE c.school_id = ?
        ORDER BY c.id DESC
        LIMIT 100
    ');
    $messages->execute([$sid]);
    $messages = $messages->fetchAll();

    renderPage('communication', [
        'title'    => 'Communication centre',
        'classes'  => $classes,
        'messages' => $messages,
    ]);
    exit;
}

// ─── Inbox ──────────────────────────────────────────────────────────────────
if ($page === 'inbox') {
    $stmt = $db->prepare('
        SELECT c.id, c.subject, c.body, c.sent_at, c.created_at,
               u.full_name AS sender_name,
               cr.read_at
        FROM communication_recipients cr
        JOIN communications c ON c.id = cr.communication_id
        JOIN users u ON u.id = c.sender_id
        WHERE cr.user_id = ?
        ORDER BY c.id DESC
    ');
    $stmt->execute([$user['id']]);
    $messages = $stmt->fetchAll();

    renderPage('inbox', ['title' => 'Inbox', 'messages' => $messages]);
    exit;
}

// ─── View a single message ─────────────────────────────────────────────────
if ($page === 'message_view') {
    $id = (int)($_GET['id'] ?? 0);

    $stmt = $db->prepare('
        SELECT c.*, u.full_name AS sender_name
        FROM communications c
        JOIN users u ON u.id = c.sender_id
        LEFT JOIN communication_recipients cr ON cr.communication_id = c.id AND cr.user_id = ?
        WHERE c.id = ? AND (cr.user_id = ? OR c.sender_id = ?)
    ');
    $stmt->execute([$user['id'], $id, $user['id'], $user['id']]);
    $msg = $stmt->fetch();

    if (!$msg) {
        http_response_code(404);
        exit('Message not found.');
    }

    $db->prepare('UPDATE communication_recipients SET read_at = NOW() WHERE communication_id = ? AND user_id = ? AND read_at IS NULL')
       ->execute([$id, $user['id']]);

    renderPage('message_view', ['title' => $msg['subject'], 'message' => $msg]);
    exit;
}

// ─── Fees module ─────────────────────────────────────────────────────────────
if ($page === 'fees') {
    if (!in_array($role, ['school_admin','headteacher','deputy_headteacher','dos'], true)) {
        http_response_code(403);
        exit('Fees access denied.');
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['fee_action'] ?? '') === 'pay') {
        $learnerId = (int)($_POST['learner_id'] ?? 0);
        $termId    = (int)($_POST['term_id'] ?? 0);
        $amount    = (float)($_POST['amount'] ?? 0);
        $date      = $_POST['payment_date'] ?? date('Y-m-d');
        $method    = $_POST['method'] ?? 'cash';
        $reference = trim($_POST['reference'] ?? '');

        if (!$learnerId || !$termId || $amount <= 0) {
            throw new RuntimeException('Enter a learner, term and positive amount.');
        }

        $db->prepare('INSERT INTO fee_payments(school_id, learner_id, term_id, amount, payment_date, method, reference, recorded_by) VALUES(?,?,?,?,?,?,?,?)')
           ->execute([$sid, $learnerId, $termId, $amount, $date, $method, $reference, $user['id']]);
        audit($db, 'fee_payment_recorded', 'fee_payments', (int)$db->lastInsertId());
        msg('success', 'Payment recorded.');
        go('fees');
    }

    $learners = $db->prepare("
        SELECT l.id, CONCAT(l.admission_no,' · ',l.first_name,' ',l.last_name) AS label,
               c.class_name
        FROM learners l
        LEFT JOIN classes c ON c.id = l.class_id AND c.school_id = l.school_id
        WHERE l.school_id = ? AND l.status = 'active'
        ORDER BY l.first_name
    ");
    $learners->execute([$sid]);
    $learners = $learners->fetchAll();

    $terms = $db->prepare('SELECT t.id, CONCAT(t.term_name," · ",y.year_name) AS label FROM terms t JOIN academic_years y ON y.id=t.academic_year_id WHERE t.school_id=? ORDER BY t.id DESC');
    $terms->execute([$sid]);
    $terms = $terms->fetchAll();

    $payments = $db->prepare("
        SELECT p.*, l.first_name, l.last_name, l.admission_no, t.term_name
        FROM fee_payments p
        JOIN learners l ON l.id = p.learner_id
        JOIN terms t ON t.id = p.term_id
        WHERE p.school_id = ?
        ORDER BY p.id DESC LIMIT 300
    ");
    $payments->execute([$sid]);
    $payments = $payments->fetchAll();

    renderPage('fees', compact('learners','terms','payments'));
    exit;
}

// ─── School reports ──────────────────────────────────────────────────────────
if ($page === 'school_reports') {
    if (!in_array($role, ['school_admin','headteacher','deputy_headteacher','dos'], true)) {
        http_response_code(403);
        exit('Access denied.');
    }

    // Enrolment by class with section
    $stmt = $db->prepare("
        SELECT c.id, c.class_name, c.section,
               COUNT(DISTINCT l.id) AS learners,
               COUNT(DISTINCT st.id) AS streams
        FROM classes c
        LEFT JOIN learners l ON l.class_id = c.id AND l.school_id = c.school_id AND l.status='active'
        LEFT JOIN streams st ON st.class_id = c.id AND st.school_id = c.school_id
        WHERE c.school_id = ?
        GROUP BY c.id
        ORDER BY c.class_name
    ");
    $stmt->execute([$sid]);
    $enrolment = $stmt->fetchAll();

    // Totals per section
    $sectionTotals = [];
    $grandTotal = 0;
    foreach ($enrolment as $e) {
        $sec = $e['section'] ?? 'other';
        if (!isset($sectionTotals[$sec])) $sectionTotals[$sec] = 0;
        $sectionTotals[$sec] += (int)$e['learners'];
        $grandTotal += (int)$e['learners'];
    }

    // Fees collected per term
    $stmt = $db->prepare("
        SELECT t.id, t.term_name, y.year_name,
               COALESCE(SUM(p.amount), 0) AS total,
               COUNT(p.id) AS payments_count
        FROM terms t
        JOIN academic_years y ON y.id = t.academic_year_id
        LEFT JOIN fee_payments p ON p.term_id = t.id AND p.school_id = t.school_id
        WHERE t.school_id = ?
        GROUP BY t.id
        ORDER BY t.id DESC
    ");
    $stmt->execute([$sid]);
    $fees = $stmt->fetchAll();

    $feesGrand = 0;
    foreach ($fees as $f) $feesGrand += (float)$f['total'];

    // Fees per class (for the term)
    $stmt = $db->prepare("
        SELECT c.class_name, c.section,
               COALESCE(SUM(p.amount), 0) AS total
        FROM classes c
        LEFT JOIN learners l ON l.class_id = c.id AND l.school_id = c.school_id
        LEFT JOIN fee_payments p ON p.learner_id = l.id AND p.school_id = c.school_id
        WHERE c.school_id = ?
        GROUP BY c.id
        ORDER BY c.class_name
    ");
    $stmt->execute([$sid]);
    $feesByClass = $stmt->fetchAll();

    // School info for header
    $schoolRow = $db->prepare('SELECT name, address, phone, email, logo FROM schools WHERE id=?');
    $schoolRow->execute([$sid]);
    $schoolData = $schoolRow->fetch() ?: [];

    renderPage('school_reports', [
        'title'         => 'School reports',
        'enrolment'     => $enrolment,
        'sectionTotals' => $sectionTotals,
        'grandTotal'    => $grandTotal,
        'fees'          => $fees,
        'feesGrand'     => $feesGrand,
        'feesByClass'   => $feesByClass,
        'schoolData'    => $schoolData,
        'print'         => isset($_GET['print']),
    ]);
    exit;
}

// ─── Audit ──────────────────────────────────────────────────────────────────
if ($page === 'audit') {
    if (!in_array($role, ['platform_admin','school_admin','headteacher'], true)) {
        http_response_code(403);
        exit('Audit access denied.');
    }
    if ($role === 'platform_admin' && $sid === null) {
        $rows = $db->query('SELECT a.*,u.full_name FROM audit_logs a LEFT JOIN users u ON u.id=a.user_id ORDER BY a.id DESC LIMIT 300')->fetchAll();
    } else {
        $q = $db->prepare('SELECT a.*,u.full_name FROM audit_logs a LEFT JOIN users u ON u.id=a.user_id WHERE a.school_id=? ORDER BY a.id DESC LIMIT 300');
        $q->execute([$sid]);
        $rows = $q->fetchAll();
    }
    renderPage('audit', ['title' => 'Audit trail', 'rows' => $rows]);
    exit;
}

// ─── Settings ───────────────────────────────────────────────────────────────
if ($page === 'settings') {
    if (!in_array($role, ['platform_admin','school_admin','headteacher'], true)) {
        http_response_code(403);
        exit('Access denied');
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        if (!$name) throw new RuntimeException('School name is required.');
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Enter a valid school email.');
        if ($sid === null) {
            msg('success', 'Platform settings saved (no school row).');
            go('settings');
        }
        $db->prepare('UPDATE schools SET name=?,email=?,phone=?,address=? WHERE id=?')->execute([$name, $email, $phone, $address, $sid]);
        audit($db, 'school_profile_updated', 'schools', $sid);
        msg('success', 'School profile updated.');
        go('settings');
    }
    if ($sid === null) {
        $school = ['name' => 'Platform administration', 'email' => '', 'phone' => '', 'address' => ''];
    } else {
        $q = $db->prepare('SELECT * FROM schools WHERE id=?');
        $q->execute([$sid]);
        $school = $q->fetch() ?: [];
    }
    renderPage('settings', ['title' => 'School settings', 'school' => $school, 'isPlatform' => $sid === null]);
    exit;
}

// ─── Budget module ──────────────────────────────────────────────────────────
if ($page === 'budget') {
    if (!in_array($role, ['school_admin','headteacher','deputy_headteacher'], true)) {
        http_response_code(403);
        exit('Budget access denied.');
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['budget_action'] ?? '') === 'save_category') {
        $name = trim($_POST['category_name'] ?? '');
        $type = $_POST['category_type'] ?? '';
        if ($name === '' || !in_array($type, ['income','expense'], true)) {
            throw new RuntimeException('Enter a valid category name and type.');
        }
        $db->prepare('INSERT INTO budget_categories(school_id, name, type) VALUES(?,?,?)')
           ->execute([$sid, $name, $type]);
        audit($db, 'budget_category_created', 'budget_categories', (int)$db->lastInsertId());
        msg('success', 'Budget category created.');
        go('budget');
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['budget_action'] ?? '') === 'save_entry') {
        $catId = (int)($_POST['category_id'] ?? 0);
        $desc  = trim($_POST['description'] ?? '');
        $amount= (float)($_POST['amount'] ?? 0);
        $date  = $_POST['entry_date'] ?? '';
        $year  = (int)($_POST['academic_year_id'] ?? 0) ?: null;
        $term  = (int)($_POST['term_id'] ?? 0) ?: null;

        $v = $db->prepare('SELECT id FROM budget_categories WHERE id=? AND school_id=?');
        $v->execute([$catId, $sid]);
        if (!$v->fetchColumn()) throw new RuntimeException('Invalid category.');
        if ($desc === '' || $amount <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            throw new RuntimeException('Enter a description, a positive amount, and a valid date.');
        }
        if ($year !== null) {
            $v = $db->prepare('SELECT id FROM academic_years WHERE id=? AND school_id=?');
            $v->execute([$year, $sid]);
            if (!$v->fetchColumn()) throw new RuntimeException('Invalid academic year.');
        }
        if ($term !== null) {
            $v = $db->prepare('SELECT id FROM terms WHERE id=? AND school_id=?');
            $v->execute([$term, $sid]);
            if (!$v->fetchColumn()) throw new RuntimeException('Invalid term.');
        }
        $db->prepare('INSERT INTO budget_entries(school_id, category_id, academic_year_id, term_id, description, amount, entry_date, created_by) VALUES(?,?,?,?,?,?,?,?)')
           ->execute([$sid, $catId, $year, $term, $desc, $amount, $date, $user['id']]);
        audit($db, 'budget_entry_created', 'budget_entries', (int)$db->lastInsertId());
        msg('success', 'Budget entry saved.');
        go('budget');
    }

    $categories = $db->prepare('SELECT * FROM budget_categories WHERE school_id=? ORDER BY type, name');
    $categories->execute([$sid]);
    $categories = $categories->fetchAll();

    $entries = $db->prepare('SELECT e.*, c.name AS category_name, c.type AS category_type, y.year_name, t.term_name
                             FROM budget_entries e
                             JOIN budget_categories c ON c.id = e.category_id
                             LEFT JOIN academic_years y ON y.id = e.academic_year_id
                             LEFT JOIN terms t ON t.id = e.term_id
                             WHERE e.school_id=?
                             ORDER BY e.entry_date DESC, e.id DESC LIMIT 300');
    $entries->execute([$sid]);
    $entries = $entries->fetchAll();

    $years = $db->prepare('SELECT id, year_name FROM academic_years WHERE school_id=? ORDER BY id DESC');
    $years->execute([$sid]);
    $years = $years->fetchAll();

    $terms = $db->prepare('SELECT t.id, CONCAT(t.term_name, " · ", y.year_name) AS label FROM terms t JOIN academic_years y ON y.id=t.academic_year_id WHERE t.school_id=? ORDER BY t.id DESC');
    $terms->execute([$sid]);
    $terms = $terms->fetchAll();

    $totalIncome = 0.0; $totalExpense = 0.0;
    foreach ($entries as $e) {
        if ($e['category_type'] === 'income')  $totalIncome  += (float)$e['amount'];
        if ($e['category_type'] === 'expense') $totalExpense += (float)$e['amount'];
    }
    $balance = $totalIncome - $totalExpense;

    renderPage('budget', [
        'title' => 'School budget',
        'categories' => $categories,
        'entries' => $entries,
        'years' => $years,
        'terms' => $terms,
        'totalIncome' => $totalIncome,
        'totalExpense' => $totalExpense,
        'balance' => $balance,
    ]);
    exit;
}

// ─── 404 ────────────────────────────────────────────────────────────────────
http_response_code(404);
renderPage('not_found', ['title' => 'Page not found']);