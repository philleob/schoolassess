<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Report;
use App\Models\Term;
use Core\Request;

final class ReportController extends BaseController
{
    /**
     * Display an individual learner's academic report.
     *
     * Example:
     * /reports/learners/5?term_id=2
     */
    public function show(Request $request, int $id): void
    {
        $this->requireSchool();

        $schoolId = $this->schoolId();

        if (!$schoolId || $id <= 0) {
            $this->notFound();
        }

        $termId = (int) $request->input('term_id', 0);

        /*
         * If no term was supplied, use the school's
         * currently selected active term.
         */
        if ($termId <= 0) {
            $currentTerm = Term::currentForSchool($schoolId);

            if (!$currentTerm) {
                flash(
                    'error',
                    'No current academic term is available. Please select a term first.'
                );

                $this->redirect('/academics/terms');
            }

            $termId = (int) $currentTerm['id'];
        }

        /*
         * Build report using the current school's data.
         */
        $snapshot = Report::buildSnapshot(
            $schoolId,
            $id,
            $termId
        );

        if (!$snapshot) {
            $this->notFound();
        }

        /*
         * Load the existing report view.
         */
        $this->view('report_snapshot', [
            'title' => 'Learner Academic Report',

            'snapshot' => $snapshot,

            'learner' => $snapshot['learner'],

            'term' => $snapshot['term'],

            'results' => $snapshot['results'],
        ]);
    }
}