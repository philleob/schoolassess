<?php
declare(strict_types=1);
namespace App\Core;
final class Security {
    public static function boot(array $config): void {
        date_default_timezone_set($config['timezone'] ?? 'Africa/Kampala');
        session_name($config['session_name'] ?? 'schoolassess_session');
        session_set_cookie_params(['httponly'=>true,'secure'=>(bool)($config['session_secure'] ?? false),'samesite'=>'Lax','path'=>'/']);
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();
        if (!isset($_SESSION['_csrf'])) $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header("Content-Security-Policy: default-src 'self' https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com https://cdn.jsdelivr.net; script-src 'self' https://cdn.jsdelivr.net; img-src 'self' data:");
    }
    public static function csrf(): string { return (string)($_SESSION['_csrf'] ?? ''); }
    public static function verifyCsrf(): void {
        $token = (string)($_POST['_csrf'] ?? '');
        if (!$token || !hash_equals(self::csrf(), $token)) { http_response_code(419); exit('Your form session expired. Go back, refresh and try again.'); }
    }
    public static function user(): ?array { return $_SESSION['user'] ?? null; }
    public static function requireLogin(): array { $u=self::user(); if(!$u){header('Location: index.php?page=login');exit;} return $u; }
    public static function requireRole(array $roles): array { $u=self::requireLogin(); if(!in_array($u['role'],$roles,true)){http_response_code(403);exit('Access denied.');} return $u; }
    public static function e(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8'); }
    public static function hashPassword(string $password): string { $algo=defined('PASSWORD_ARGON2ID')?PASSWORD_ARGON2ID:PASSWORD_DEFAULT; return password_hash($password,$algo); }
}
