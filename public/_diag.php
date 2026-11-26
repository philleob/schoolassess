<?php
declare(strict_types=1);

// Reuse the same autoloader your app uses — copy the block from index.php
spl_autoload_register(function (string $class) {
    $prefixes = [
        'Core\\' => __DIR__ . '/../core/',
        'App\\'  => __DIR__ . '/../app/',
    ];
    foreach ($prefixes as $prefix => $baseDir) {
        if (str_starts_with($class, $prefix)) {
            $relative = substr($class, strlen($prefix));
            $file = $baseDir . str_replace('\\', '/', $relative) . '.php';
            if (is_file($file)) {
                require_once $file;
            }
            return;
        }
    }
});

header('Content-Type: text/plain');

echo "PHP version: " . PHP_VERSION . "\n\n";

$checks = [
    'Core\Auth',
    'Core\Session',
    'Core\Csrf',
    'Core\Database',
    'Core\View',
];

foreach ($checks as $class) {
    $exists = class_exists($class);
    echo ($exists ? '✅' : '❌') . " {$class}\n";
    if (!$exists) {
        $prefix = 'Core\\';
        $relative = substr($class, strlen($prefix));
        $guess = __DIR__ . '/../core/' . str_replace('\\', '/', $relative) . '.php';
        echo "   Expected file: {$guess}\n";
        echo "   File exists: " . (is_file($guess) ? 'YES' : 'NO') . "\n\n";
    }
}