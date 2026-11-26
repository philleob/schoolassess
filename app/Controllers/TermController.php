<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\AcademicYear;
use App\Models\Term;
use App\Services\AuditService;
use Core\Auth;
use Core\Request;
use Core\Validator;

final class TermController extends BaseController
{
    public function index(Request $request): void
    {
        $this->requireSchool();
        $schoolId = $this->schoolId();

        $yearId = (int) $request->input('year_id', 0) ?: null;

        $years = AcademicYear::allForSchool($schoolId);
        $terms = Term::allForSchool($schoolId, $yearId);

        $this->view('academics/terms/index', [
            'title'     => 'Terms',
            'years'     => $years,
            'terms'     => $terms,
            'year_id'   => $yearId,
        ]);
    }

    public function create(Request $request): void
    {
        $this->requireSchool();
        $schoolId = $this->schoolId();

        $years = AcademicYear::allForSchool($schoolId);

        if (empty($years)) {
            flash('error', 'Create an academic year first.');
            $this->redirect('/academics/years/create');
        }

        $this->view('academics/terms/form', [
            'title' => 'Add Term',
            'term'  => null,
            'years' => $years,
        ]);
    }

    public function store(Request $request): void
    {
        $this->requireSchool();
        $schoolId = $this->schoolId();

        $data = [
            'school_id'        => $schoolId,
            'academic_year_id' => (int) $request->input('academic_year_id'),
            'name'             => trim((string) $request->input('name')),
            'start_date'       => (string) $request->input('start_date'),
            'end_date'         => (string) $request->input('end_date'),
            'is_current'       => (bool) $request->input('is_current'),
        ];

        $v = new Validator($data);
        $v->required('academic_year_id')->integer();
        $v->required('name')->max(50);
        $v->required('start_date')->date();
        $v->required('end_date')->date()->afterOrEqual('start_date');

        // Ensure year belongs to this school
        if (!AcademicYear::findForSchool($data['academic_year_id'], $schoolId)) {
            $v->addError('academic_year_id', 'Invalid academic year.');
        }

        if ($v->fails()) {
            $this->withErrors($v->errors(), $data);
            $this->redirect('/academics/terms/create');
        }

        if ($data['is_current']) {
            $data['is_current'] = false;
        }

        $id = Term::create($data);

        if ($request->input('is_current')) {
            Term::setCurrent($id, $schoolId);
        }

        AuditService::log($schoolId, Auth::id(), 'term.created', 'term', $id, $data);

        flash('success', 'Term created.');
        $this->redirect('/academics/terms');
    }

    public function edit(Request $request, int $id): void
    {
        $this->requireSchool();
        $schoolId = $this->schoolId();

        $term = Term::findForSchool($id, $schoolId);
        if (!$term) {
            $this->notFound();
        }

        $years = AcademicYear::allForSchool($schoolId);

        $this->view('academics/terms/form', [
            'title' => 'Edit Term',
            'term'  => $term,
            'years' => $years,
        ]);
    }

    public function update(Request $request, int $id): void
    {
        $this->requireSchool();
        $schoolId = $this->schoolId();

        if (!Term::findForSchool($id, $schoolId)) {
            $this->notFound();
        }

        $data = [
            'academic_year_id' => (int) $request->input('academic_year_id'),
            'name'             => trim((string) $request->input('name')),
            'start_date'       => (string) $request->input('start_date'),
            'end_date'         => (string) $request->input('end_date'),
        ];

        $v = new Validator($data);
        $v->required('academic_year_id')->integer();
        $v->required('name')->max(50);
        $v->required('start_date')->date();
        $v->required('end_date')->date()->afterOrEqual('start_date');

        if (!AcademicYear::findForSchool($data['academic_year_id'], $schoolId)) {
            $v->addError('academic_year_id', 'Invalid academic year.');
        }

        if ($v->fails()) {
            $this->withErrors($v->errors(), $data);
            $this->redirect('/academics/terms/' . $id . '/edit');
        }

        Term::update($id, $schoolId, $data);
        AuditService::log($schoolId, Auth::id(), 'term.updated', 'term', $id, $data);

        flash('success', 'Term updated.');
        $this->redirect('/academics/terms');
    }

    public function setCurrent(Request $request, int $id): void
    {
        $this->requireSchool();
        $schoolId = $this->schoolId();

        if (!Term::findForSchool($id, $schoolId)) {
            $this->notFound();
        }

        Term::setCurrent($id, $schoolId);
        AuditService::log($schoolId, Auth::id(), 'term.set_current', 'term', $id, []);

        flash('success', 'Term set as current.');
        $this->redirect('/academics/terms');
    }

    public function archive(Request $request, int $id): void
    {
        $this->requireSchool();
        $schoolId = $this->schoolId();

        if (!Term::findForSchool($id, $schoolId)) {
            $this->notFound();
        }

        Term::archive($id, $schoolId);
        AuditService::log($schoolId, Auth::id(), 'term.archived', 'term', $id, []);

        flash('success', 'Term archived.');
        $this->redirect('/academics/terms');
    }
}