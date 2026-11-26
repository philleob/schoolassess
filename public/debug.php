<?php
declare(strict_types=1);
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

use App\Core\Database;
use App\Core\Security;
use App\Core\Audit;
use App\Services\AssessmentService;

echo '<pre>';
echo "PHP " . PHP_VERSION . "\n\n";

require dirname(__DIR__) . '/app/Core/Database.php';
require dirname(__DIR__) . '/app/Core/Security.php';
require dirname(__DIR__) . '/app/Core/Audit.php';
require dirname(__DIR__) . '/app/Services/AssessmentService.php';
echo "Classes loaded.\n";

$app = require dirname(__DIR__) . '/config/app.php';
echo "App config loaded.\n";

$installed = dirname(__DIR__) . '/config/installed.php';
if (!is_file($installed)) { echo "MISSING installed.php\n"; exit; }

$dbConfig = require $installed;
echo "Installed config loaded.\n";

$db = Database::connect($dbConfig);
echo "DB connected.\n";

Security::boot($app);
echo "Security booted.\n";

echo "All OK.\n";