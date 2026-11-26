<?php
// public/diagnostic.php — temporary diagnostic, delete after fixing

header('Content-Type: text/plain; charset=utf-8');

echo "=== SchoolAssess UG Diagnostic ===\n\n";

// 1. PHP version
echo "PHP version: " . PHP_VERSION . "\n";
echo "Required:   8.4.x\n";
echo "Status:     " . (version_compare(PHP_VERSION, '8.4.0', '>=') ? "OK" : "FAIL — upgrade PHP") . "\n\n";

// 2. Required extensions
$required = ['pdo_mysql', 'mbstring', 'openssl', 'fileinfo', 'gd', 'json', 'session', 'ctype', 'curl'];
echo "Required extensions:\n";
foreach ($required as $ext) {
    printf("  %-12s %s\n", $ext, extension_loaded($ext) ? "OK" : "MISSING");
}
echo "\n";

// 3. Directory writability
$dirs = [
    '../storage',
    '../storage/logs',
    '../storage/backups',
    '../storage/exports',
    '../public/uploads',
    '../config',
];
echo "Directory writability:\n";
foreach ($dirs as $dir) {
    $real = realpath(__DIR__ . '/' . $dir);
    if (!$real) {
        printf("  %-25s NOT FOUND\n", $dir);
        continue;
    }
    printf("  %-25s %s\n", $dir, is_writable($real) ? "WRITABLE" : "NOT WRITABLE — chmod 775");
}
echo "\n";

// 4. .htaccess presence
echo "Critical files:\n";
$files = [
    '../.htaccess',
    '../public/.htaccess',
    '../config/config.php',
    '../config/database.php',
    '../core/Database.php',
    '../core/Router.php',
];
foreach ($files as $file) {
    $real = realpath(__DIR__ . '/' . $file);
    printf("  %-30s %s\n", $file, $real ? "EXISTS" : "MISSING");
}
echo "\n";

// 5. Database connection test
echo "Database connection:\n";
try {
    if (!file_exists(__DIR__ . '/../config/database.php')) {
        echo "  config/database.php not found\n";
    } else {
        $cfg = require __DIR__ . '/../config/database.php';
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $cfg['host'] ?? '127.0.0.1',
            $cfg['port'] ?? 3306,
            $cfg['database'] ?? 'schoolassess_ug'
        );
        $pdo = new PDO($dsn, $cfg['username'] ?? 'root', $cfg['password'] ?? '', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        echo "  CONNECTED to " . ($cfg['database'] ?? '?') . "\n";

        // Check key tables
        $tables = ['schools', 'users', 'learners', 'assessment_activities', 'assessment_scores', 'roles'];
        echo "  Tables:\n";
        foreach ($tables as $t) {
            $stmt = $pdo->query("SHOW TABLES LIKE '$t'");
            printf("    %-25s %s\n", $t, $stmt->fetch() ? "OK" : "MISSING");
        }
    }
} catch (Exception $e) {
    echo "  ERROR: " . $e->getMessage() . "\n";
}
echo "\n";

// 6. Autoloader test
echo "Autoloader:\n";
try {
    require __DIR__ . '/../vendor/autoload.php';
    echo "  vendor/autoload.php: OK\n";
} catch (Throwable $e) {
    echo "  vendor/autoload.php: MISSING — run composer install\n";
}
echo "\n";

echo "=== End diagnostic ===\n";