<?php
// reset_admin.php — delete this file after use
require __DIR__ . '/config/installed.php';
$dbConfig = require __DIR__ . '/config/installed.php';

$pdo = new PDO(
    "mysql:host={$dbConfig['host']};dbname={$dbConfig['database']};charset=utf8mb4",
    $dbConfig['username'],
    $dbConfig['password'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$email    = $_GET['email'] ?? '';
$password = $_GET['password'] ?? '';

if (!$email || !$password) {
    exit('Usage: reset_admin.php?email=olokseedss@sbas.ug&password=olokseedss@sbas.ug100%%');
}

$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $pdo->prepare("UPDATE users SET password_hash = ?, failed_attempts = 0, locked_until = NULL WHERE email = ? AND role = 'school_admin'");
$stmt->execute([$hash, $email]);

echo $stmt->rowCount()
    ? "Password reset for {$email}. You can now sign in."
    : "No matching school_admin found for {$email}.";