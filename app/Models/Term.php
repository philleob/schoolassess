<?php
declare(strict_types=1);

namespace App\Models;

use Core\Database;

final class Term
{
    public static function allForSchool(int $schoolId, ?int $yearId = null): array
    {
        $sql = "SELECT t.*, ay.name AS year_name
                FROM terms t
                JOIN academic_years ay ON ay.id = t.academic_year_id
                WHERE t.school_id = ?";
        $params = [$schoolId];

        if ($yearId !== null) {
            $sql .= " AND t.academic_year_id = ?";
            $params[] = $yearId;
        }

        $sql .= " ORDER BY ay.start_date DESC, t.start_date ASC";
        return Database::connection()->query($sql, $params)->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $row = Database::connection()->query(
            "SELECT * FROM terms WHERE id = ? LIMIT 1",
            [$id]
        )->fetch();
        return $row ?: null;
    }

    public static function findForSchool(int $id, int $schoolId): ?array
    {
        $row = Database::connection()->query(
            "SELECT * FROM terms WHERE id = ? AND school_id = ? LIMIT 1",
            [$id, $schoolId]
        )->fetch();
        return $row ?: null;
    }

    public static function create(array $data): int
    {
        $pdo = Database::connection();
        $pdo->query(
            "INSERT INTO terms
                (school_id, academic_year_id, name, start_date, end_date, is_current, status)
             VALUES (?, ?, ?, ?, ?, ?, 'active')",
            [
                $data['school_id'],
                $data['academic_year_id'],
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
            "UPDATE terms
             SET academic_year_id = ?, name = ?, start_date = ?, end_date = ?, updated_at = NOW()
             WHERE id = ? AND school_id = ?",
            [
                $data['academic_year_id'],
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
            $pdo->query("UPDATE terms SET is_current = 0 WHERE school_id = ?", [$schoolId]);
            $pdo->query(
                "UPDATE terms SET is_current = 1 WHERE id = ? AND school_id = ?",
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
            "UPDATE terms SET status = 'archived', is_current = 0
             WHERE id = ? AND school_id = ?",
            [$id, $schoolId]
        );
    }

    public static function currentForSchool(int $schoolId): ?array
    {
        $row = Database::connection()->query(
            "SELECT * FROM terms
             WHERE school_id = ? AND is_current = 1 AND status = 'active'
             LIMIT 1",
            [$schoolId]
        )->fetch();
        return $row ?: null;
    }

    public static function forYear(int $schoolId, int $yearId): array
    {
        return Database::connection()->query(
            "SELECT * FROM terms
             WHERE school_id = ? AND academic_year_id = ?
             ORDER BY start_date ASC",
            [$schoolId, $yearId]
        )->fetchAll();
    }
}