<?php
declare(strict_types=1);

namespace App\Services;

use PDO;
use RuntimeException;
use Throwable;

/**
 * SchoolAssess UG
 *
 * Central service for assessment validation, teacher allocation
 * and secure assessment approval and publishing workflows.
 */
final class AssessmentService
{
    /**
     * Permitted workflow transitions.
     *
     * - open:     draft → open (teacher or approver)
     * - submit:   draft/returned/open → submitted (teacher or approver)
     * - review:   submitted → reviewed (DoS, deputy, headteacher, admin)
     * - return:   submitted/reviewed → returned (approvers)
     * - approve:  reviewed → approved (headteacher, admin)
     * - lock:     approved → locked (admin only)
     * - publish:  approved/locked → published (headteacher, admin)
     */
    private const TRANSITIONS = [
        'open' => [
            'from'  => ['draft'],
            'to'    => 'open',
            'roles' => ['teacher', 'class_teacher', 'dos', 'school_admin', 'headteacher'],
        ],

        'submit' => [
            'from'  => ['draft', 'returned', 'open'],
            'to'    => 'submitted',
            'roles' => ['teacher', 'class_teacher', 'dos', 'school_admin', 'headteacher'],
        ],

        'review' => [
            'from'  => ['submitted'],
            'to'    => 'reviewed',
            'roles' => ['dos', 'deputy_headteacher', 'headteacher', 'school_admin'],
        ],

        'return' => [
            'from'  => ['submitted', 'reviewed'],
            'to'    => 'returned',
            'roles' => ['dos', 'deputy_headteacher', 'headteacher', 'school_admin'],
        ],

        'approve' => [
            'from'  => ['reviewed'],
            'to'    => 'approved',
            'roles' => ['headteacher', 'school_admin'],
        ],

        'lock' => [
            'from'  => ['approved'],
            'to'    => 'locked',
            'roles' => ['school_admin'],
        ],

        'publish' => [
            'from'  => ['approved', 'locked'],
            'to'    => 'published',
            'roles' => ['headteacher', 'school_admin'],
        ],
    ];

    /**
     * Validate assessment scores.
     *
     * Blank values remain NULL.
     * Zero is a valid score.
     */
    public static function parseScore(
        mixed $raw,
        float $maximum
    ): ?float {

        $value = trim((string) $raw);

        if ($value === '') {
            return null;
        }

        if (!is_finite($maximum) || $maximum <= 0) {
            throw new RuntimeException('Invalid assessment maximum score.');
        }

        if (!is_numeric($value) || !is_finite((float) $value)) {
            throw new RuntimeException(
                'Enter a valid numeric score or leave the field blank.'
            );
        }

        $score = (float) $value;

        if ($score < 0 || $score > $maximum) {
            throw new RuntimeException(
                "Scores must be between 0 and {$maximum}."
            );
        }

        return $score;
    }

    /**
     * Verify that a teacher is allocated to a class
     * for the selected academic year.
     */
    public static function assertTeacherAllocation(
        PDO $db,
        int $schoolId,
        int $teacherId,
        int $classId,
        int $academicYearId,
        ?int $subjectId = null
    ): void {

        if ($schoolId <= 0 || $teacherId <= 0 || $classId <= 0 || $academicYearId <= 0) {
            throw new RuntimeException('Invalid teacher allocation details.');
        }

        $sql = "
            SELECT id
            FROM teacher_allocations
            WHERE school_id = ?
              AND teacher_user_id = ?
              AND class_id = ?
              AND academic_year_id = ?
        ";

        $params = [$schoolId, $teacherId, $classId, $academicYearId];

        if ($subjectId !== null) {
            $sql .= " AND subject_id = ?";
            $params[] = $subjectId;
        }

        $sql .= " LIMIT 1";

        $query = $db->prepare($sql);
        $query->execute($params);

        if (!$query->fetchColumn()) {
            throw new RuntimeException(
                'You are not allocated to this class for the selected academic year.'
            );
        }
    }

    /**
     * Record an assessment workflow history entry.
     */
    private static function recordHistory(
        PDO $db,
        int $schoolId,
        int $assessmentId,
        int $actorId,
        string $from,
        string $to,
        string $comment
    ): void {

        $query = $db->prepare("
            INSERT INTO workflow_history (
                school_id,
                assessment_id,
                actor_user_id,
                from_status,
                to_status,
                comment
            ) VALUES (?, ?, ?, ?, ?, ?)
        ");

        $query->execute([
            $schoolId,
            $assessmentId,
            $actorId,
            $from,
            $to,
            trim($comment)
        ]);
    }

    /**
     * Perform an assessment workflow transition.
     *
     * Supported operations:
     * open, submit, review, return, approve, lock, publish.
     *
     * School administrators can publish an approved assessment
     * directly. The service automatically records:
     * approved -> locked -> published.
     *
     * Headteachers must publish an already locked assessment.
     */
    public static function transition(
        PDO $db,
        int $schoolId,
        int $assessmentId,
        int $actorId,
        string $role,
        string $operation,
        string $comment = ''
    ): string {

        $role = strtolower(trim($role));
        $operation = strtolower(trim($operation));

        if ($schoolId <= 0 || $assessmentId <= 0 || $actorId <= 0) {
            throw new RuntimeException('Invalid assessment workflow request.');
        }

        $rule = self::TRANSITIONS[$operation] ?? null;

        if ($rule === null || !in_array($role, $rule['roles'], true)) {
            throw new RuntimeException('Your role cannot perform this workflow action.');
        }

        if ($db->inTransaction()) {
            throw new RuntimeException(
                'Assessment workflow cannot start inside another database transaction.'
            );
        }

        $db->beginTransaction();

        try {

            // Lock the assessment row to prevent simultaneous conflicting operations
            $query = $db->prepare("
                SELECT id, status, teacher_user_id
                FROM assessments
                WHERE id = ? AND school_id = ?
                FOR UPDATE
            ");

            $query->execute([$assessmentId, $schoolId]);
            $assessment = $query->fetch(PDO::FETCH_ASSOC);

            if (!$assessment) {
                throw new RuntimeException('Assessment not found in this school.');
            }

            // Teachers can only open/submit their own assessments
            if (
                in_array($role, ['teacher', 'class_teacher'], true)
                && in_array($operation, ['open', 'submit'], true)
                && (int) $assessment['teacher_user_id'] !== $actorId
            ) {
                throw new RuntimeException('You may only manage your own assessment.');
            }

            $currentStatus = strtolower(trim((string) $assessment['status']));

            // Validate the requested transition
            if (!in_array($currentStatus, $rule['from'], true)) {
                throw new RuntimeException(
                    "Cannot perform '{$operation}' on this assessment. "
                    . "Current status: {$currentStatus}. "
                    . "Expected status: " . implode(' or ', $rule['from']) . '.'
                );
            }

            // Special: school_admin publishing an approved assessment auto-locks first
            if (
                $operation === 'publish'
                && $currentStatus === 'approved'
                && $role === 'school_admin'
            ) {
                $lock = $db->prepare("
                    UPDATE assessments
                    SET status = 'locked'
                    WHERE id = ? AND school_id = ? AND status = 'approved'
                ");
                $lock->execute([$assessmentId, $schoolId]);

                if ($lock->rowCount() !== 1) {
                    throw new RuntimeException('Unable to lock the approved assessment.');
                }

                self::recordHistory(
                    $db,
                    $schoolId,
                    $assessmentId,
                    $actorId,
                    'approved',
                    'locked',
                    'Automatically locked before publishing. ' . $comment
                );

                $currentStatus = 'locked';
            }

            // Complete the requested transition
            $newStatus = $rule['to'];

            $update = $db->prepare("
                UPDATE assessments
                SET status = ?
                WHERE id = ? AND school_id = ? AND status = ?
            ");

            $update->execute([
                $newStatus,
                $assessmentId,
                $schoolId,
                $currentStatus
            ]);

            if ($update->rowCount() !== 1) {
                throw new RuntimeException(
                    'The assessment changed during this request. Refresh and try again.'
                );
            }

            self::recordHistory(
                $db,
                $schoolId,
                $assessmentId,
                $actorId,
                $currentStatus,
                $newStatus,
                $comment
            );

            $db->commit();

            return $newStatus;

        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }
}