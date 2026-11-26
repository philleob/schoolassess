<?php
declare(strict_types=1);

namespace App\Models;

use Core\Database;

final class AcademicYear
{
    public static function allForSchool(int $schoolId): array
    {
        return Database::connection()->query(
            "SELECT ay.*,
                    (SELECT COUNT(*) FROM terms t WHERE t.academic_year_id = ay.id) AS term_count
             FROM academic_years ay
             WHERE ay.school_id = ?
             ORDER BY ay.start_date DESC",
            [$schoolId]
        )->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $row = Database::connection()->query(
            "SELECT * FROM academic_years WHERE id = ? LIMIT 1",
            [$id]
        )->fetch();
        return $row ?: null;
    }

    public static function findForSchool(int $id, int $schoolId): ?array
    {
        $row = Database::connection()->query(
            "SELECT * FROM academic_years WHERE id = ? AND school_id = ? LIMIT 1",
            [$id, $schoolId]
        )->fetch();
        return $row ?: null;
    }

    public static function create(array $data): int
    {
        $pdo = Database::connection();
        $pdo->query(
            "INSERT INTO academic_years (school_id, name, start_date, end_date, is_current, status)
             VALUES (?, ?, ?, ?, ?, 'active')",
            [
                $data['school_id'],
                $data['name'],
                $data['start_date'],
                $data['end_date'],
                !empty($data['is_current']) ? 1 : 0,
            ]
        );
        return (int) $pdo->lastInsertId();
    }

    public static function update(int $id, int $schoolId, array $data): void
    {
        Database::connection()->query(
            "UPDATE academic_years
             SET name = ?, start_date = ?, end_date = ?, updated_at = NOW()
             WHERE id = ? AND school_id = ?",
            [
                $data['name'],
                $data['start_date'],
                $data['end_date'],
                $id,
                $schoolId,
            ]
        );
    }

    public static function setCurrent(int $id, int $schoolId): void
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $pdo->query(
                "UPDATE academic_years SET is_current = 0 WHERE school_id = ?",
                [$schoolId]
            );
            $pdo->query(
                "UPDATE academic_years SET is_current = 1 WHERE id = ? AND school_id = ?",
                [$id, $schoolId]
            );
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function archive(int $id, int $schoolId): void
    {
        Database::connection()->query(
            "UPDATE academic_years SET status = 'archived', is_current = 0
             WHERE id = ? AND school_id = ?",
            [$id, $schoolId]
        );
    }

    public static function currentForSchool(int $schoolId): ?array
    {
        $row = Database::connection()->query(
            "SELECT * FROM academic_years
             WHERE school_id = ? AND is_current = 1 AND status = 'active'
             LIMIT 1",
            [$schoolId]
        )->fetch();
        return $row ?: null;
    }
}