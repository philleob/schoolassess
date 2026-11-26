<?php
declare(strict_types=1);
namespace App\Core;
use PDO;
final class Audit {
    public static function log(PDO $db, ?int $schoolId, ?int $userId, string $action, string $entity, ?int $entityId=null, array $details=[]): void {
        $q=$db->prepare('INSERT INTO audit_logs (school_id,user_id,action,entity,entity_id,details,ip_address,created_at) VALUES (?,?,?,?,?,?,?,NOW())');
        $q->execute([$schoolId,$userId,$action,$entity,$entityId,json_encode($details,JSON_UNESCAPED_SLASHES),substr((string)($_SERVER['REMOTE_ADDR']??''),0,45)]);
    }
}
