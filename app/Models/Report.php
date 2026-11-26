<?php
declare(strict_types=1);

namespace App\Models;

use Core\Database;

final class Report
{
    /**
     * Find a learner belonging to the current school.
     */
    public static function findLearner(
        int $learnerId,
        int $schoolId
    ): ?array {
        $sql = "
            SELECT
                l.id,
                l.school_id,
                l.user_id,
                l.admission_no,
                l.first_name,
                l.last_name,
                l.other_names,
                l.photo,
                l.gender,
                l.date_of_birth,
                l.class_id,
                l.stream_id,
                l.admission_date,
                l.status,

                CONCAT_WS(
                    ' ',
                    l.first_name,
                    NULLIF(l.other_names, ''),
                    l.last_name
                ) AS full_name,

                c.class_name,
                c.level_type,
                s.stream_name

            FROM learners l

            LEFT JOIN classes c
                ON c.id = l.class_id
                AND c.school_id = l.school_id

            LEFT JOIN streams s
                ON s.id = l.stream_id
                AND s.school_id = l.school_id
                AND s.class_id = l.class_id

            WHERE l.id = ?
              AND l.school_id = ?

            LIMIT 1
        ";

        $row = Database::connection()
            ->query($sql, [$learnerId, $schoolId])
            ->fetch();

        return $row ?: null;
    }

    /**
     * Find a term and its academic year.
     */
    public static function findTerm(
        int $termId,
        int $schoolId
    ): ?array {
        $sql = "
            SELECT
                t.id,
                t.school_id,
                t.academic_year_id,
                t.name,
                t.start_date,
                t.end_date,
                t.is_current,
                t.status,
                ay.name AS year_name,
                ay.name AS academic_year_name

            FROM terms t

            INNER JOIN academic_years ay
                ON ay.id = t.academic_year_id
                AND ay.school_id = t.school_id

            WHERE t.id = ?
              AND t.school_id = ?

            LIMIT 1
        ";

        $row = Database::connection()
            ->query($sql, [$termId, $schoolId])
            ->fetch();

        return $row ?: null;
    }

    /**
     * Retrieve the school's configured grading scales.
     */
    public static function gradingScales(int $schoolId): array
    {
        return Database::connection()->query(
            "SELECT
                id,
                school_id,
                scale_name,
                min_score,
                max_score,
                achievement_level,
                descriptor
             FROM grading_scales
             WHERE school_id = ?
             ORDER BY min_score DESC, max_score DESC",
            [$schoolId]
        )->fetchAll();
    }

    /**
     * Find the applicable grading scale for a percentage.
     */
    private static function findGrade(
        float $percentage,
        array $scales
    ): ?array {
        foreach ($scales as $scale) {
            $minimum = (float) $scale['min_score'];
            $maximum = (float) $scale['max_score'];

            if (
                $percentage >= $minimum &&
                $percentage <= $maximum
            ) {
                return $scale;
            }
        }

        return null;
    }

    /**
     * Retrieve a learner's approved and published results.
     *
     * Results are grouped by subject for the selected term.
     */
    public static function results(
        int $schoolId,
        int $learnerId,
        int $termId
    ): array {
        $sql = "
            SELECT
                sub.id AS subject_id,
                sub.subject_code,
                sub.subject_name,

                SUM(am.score) AS total_score,
                SUM(a.max_score) AS total_maximum,

                COUNT(DISTINCT a.id) AS assessment_count,

                GROUP_CONCAT(
                    DISTINCT NULLIF(am.comment, '')
                    SEPARATOR '; '
                ) AS teacher_comment

            FROM assessment_marks am

            INNER JOIN assessments a
                ON a.id = am.assessment_id
                AND a.school_id = am.school_id

            INNER JOIN subjects sub
                ON sub.id = a.subject_id
                AND sub.school_id = a.school_id

            WHERE am.school_id = ?
              AND am.learner_id = ?
              AND a.term_id = ?
              AND a.status IN ('approved', 'published')

            GROUP BY
                sub.id,
                sub.subject_code,
                sub.subject_name

            ORDER BY sub.subject_name ASC
        ";

        $rows = Database::connection()
            ->query(
                $sql,
                [$schoolId, $learnerId, $termId]
            )
            ->fetchAll();

        $scales = self::gradingScales($schoolId);

        foreach ($rows as &$row) {
            $score = (float) ($row['total_score'] ?? 0);
            $maximum = (float) ($row['total_maximum'] ?? 0);

            $percentage = $maximum > 0
                ? ($score / $maximum) * 100
                : 0;

            $percentage = round($percentage, 2);

            $grade = self::findGrade(
                $percentage,
                $scales
            );

            $row['total_score'] = $score;
            $row['total_maximum'] = $maximum;

            $row['max_score'] = $maximum;
            $row['maximum'] = $maximum;
            $row['score'] = $score;

            $row['percentage'] = $percentage;

            $row['subject'] = $row['subject_name'];

            $row['grade'] = $grade
                ? $grade['scale_name']
                : '';

            $row['achievement_level'] = $grade
                ? $grade['achievement_level']
                : '';

            $row['descriptor'] = $grade
                ? ($grade['descriptor'] ?? '')
                : '';

            $row['comment'] = $row['teacher_comment'] ?? '';

            // The report view can display combined marks.
            // Do not invent a coursework/examination split.
            $row['coursework_score'] = null;
            $row['exam_score'] = null;
        }

        unset($row);

        return $rows;
    }

    /**
     * Build the complete report data snapshot.
     */
    public static function buildSnapshot(
        int $schoolId,
        int $learnerId,
        int $termId
    ): ?array {
        $learner = self::findLearner(
            $learnerId,
            $schoolId
        );

        if (!$learner) {
            return null;
        }

        $term = self::findTerm(
            $termId,
            $schoolId
        );

        if (!$term) {
            return null;
        }

        $results = self::results(
            $schoolId,
            $learnerId,
            $termId
        );

        return [
            'learner' => $learner,
            'term' => $term,
            'results' => $results,
        ];
    }
}