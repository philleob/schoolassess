<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/Services/AssessmentService.php';
use App\Services\AssessmentService;

$assert = static function (bool $condition, string $message): void {
    if (!$condition) { fwrite(STDERR, "FAIL: {$message}\n"); exit(1); }
};
$assert(AssessmentService::parseScore('', 100) === null, 'blank score must remain NULL');
$assert(AssessmentService::parseScore('0', 100) === 0.0, 'zero must be a valid score');
$assert(AssessmentService::parseScore('72.5', 100) === 72.5, 'decimal score must be preserved');
foreach (['-1', '101', 'abc', 'INF'] as $bad) {
    try { AssessmentService::parseScore($bad, 100); $assert(false, "invalid score {$bad} must be rejected"); }
    catch (RuntimeException) { /* expected */ }
}
try { AssessmentService::parseScore('1', 0); $assert(false, 'zero maximum must be rejected'); }
catch (RuntimeException) { /* expected */ }
echo "PASS: assessment score rules (NULL, zero, decimals and invalid values).\n";
