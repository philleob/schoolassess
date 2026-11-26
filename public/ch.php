<?php
header('Content-Type: text/plain; charset=utf-8');

$root = dirname(__DIR__);
echo "Project root: $root\n\n";

$expected = [
    'config/config.php',
    'config/database.php',
    'config/routes.php',
    'core/Database.php',
    'core/Router.php',
    'core/Auth.php',
    'core/Session.php',
    'core/Csrf.php',
    'core/Helpers/functions.php',
    'public/index.php',
    'public/.htaccess',
    'app/Views/layouts/app.php',
    'app/Views/auth/login.php',
];

echo "=== Expected files ===\n";
foreach ($expected as $rel) {
    $full = $root . '/' . $rel;
    if (file_exists($full)) {
        $size = filesize($full);
        echo sprintf("  ✅ %-40s %6d bytes\n", $rel, $size);
    } else {
        echo sprintf("  ❌ %-40s MISSING\n", $rel);
    }
}

echo "\n=== Actual contents of project root ===\n";
$items = scandir($root);
foreach ($items as $item) {
    if ($item === '.' || $item === '..') continue;
    $full = $root . '/' . $item;
    printf("  %s %s\n", is_dir($full) ? '[DIR] ' : '[FILE]', $item);
}

echo "\n=== config/ folder contents ===\n";
$cfgDir = $root . '/config';
if (is_dir($cfgDir)) {
    foreach (scandir($cfgDir) as $item) {
        if ($item === '.' || $item === '..') continue;
        $full = $cfgDir . '/' . $item;
        printf("  %s %s\n", is_dir($full) ? '[DIR] ' : '[FILE]', $item);
    }
} else {
    echo "  ❌ config/ folder does NOT exist at $cfgDir\n";
}

echo "\n=== core/ folder contents ===\n";
$coreDir = $root . '/core';
if (is_dir($coreDir)) {
    foreach (scandir($coreDir) as $item) {
        if ($item === '.' || $item === '..') continue;
        $full = $coreDir . '/' . $item;
        printf("  %s %s\n", is_dir($full) ? '[DIR] ' : '[FILE]', $item);
    }
} else {
    echo "  ❌ core/ folder does NOT exist at $coreDir\n";
}

echo "\n=== public/ folder contents ===\n";
$pubDir = $root . '/public';
if (is_dir($pubDir)) {
    foreach (scandir($pubDir) as $item) {
        if ($item === '.' || $item === '..') continue;
        $full = $pubDir . '/' . $item;
        printf("  %s %s\n", is_dir($full) ? '[DIR] ' : '[FILE]', $item);
    }
} else {
    echo "  ❌ public/ folder does NOT exist at $pubDir\n";
}