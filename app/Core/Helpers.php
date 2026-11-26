<?php
declare(strict_types=1);
namespace App\Core;
use PDO;
function redirect(string $page): never { header('Location: index.php?page='.urlencode($page)); exit; }
function flash(string $type,string $message): void { $_SESSION['_flash']=['type'=>$type,'message'=>$message]; }
function takeFlash(): ?array { $f=$_SESSION['_flash']??null; unset($_SESSION['_flash']); return $f; }
function setting(PDO $db,string $key,string $default=''): string { $q=$db->prepare('SELECT setting_value FROM settings WHERE school_id <=> ? AND setting_key=? LIMIT 1'); $q->execute([Security::user()['school_id']??null,$key]); return (string)($q->fetchColumn() ?: $default); }