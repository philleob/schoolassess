<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\AcademicYear;
use App\Services\AuditService;
use Core\Auth;
use Core\Request;
use Core\Validator;

final class AcademicYearController extends BaseController
{
    public function index(Request $request): void
    {
        $this->requireSchool();
        $schoolId = $this->schoolId();

        $years = AcademicYear::allForSchool($schoolId);

        $this->view('academics/years/index', [
            'title'  => 'Academic Years',
            'years'  => $years,
        ]);
    }

    public function create(Request $request): void
    {
        $this->requireSchool();
        $this->view('academics/years/form', [
            'title' => 'Add Academic Year',
            'year'  => null,
        ]);
    }

    public function store(Request $request): void
    {
        $this->requireSchool();
        $schoolId = $this->schoolId();

        $data = [
            'school_id'  => $schoolId,
            'name'       => trim((string) $request->input('name')),
            'start_date' => (string) $request->input('start_date'),
            'end_date'   => (string) $request->input('end_date'),
            'is_current' => (bool) $request->input('is_current'),
        ];

        $v = new Validator($data);
        $v->required('name')->max(50);
        $v->required('start_date')->date();
        $v->required('end_date')->date()->afterOrEqual('start_date');

        if ($v->fails()) {
            $this->withErrors($v->errors(), $data);
            $this->redirect('/academics/years/create');
        }

        if ($data['is_current']) {
            // We'll create as not current, then set current after insert
            $data['is_current'] = false;
        }

        $id = AcademicYear::create($data);

        if ($request->input('is_current')) {
            AcademicYear::setCurrent($id, $schoolId);
        }

        AuditService::log($schoolId, Auth::id(), 'academic_year.created', 'academic_year', $id, $data);

        flash('success', 'Academic year created.');
        $this->redirect('/academics/years');
    }

    public function edit(Request $request, int $id): void
    {
        $this->requireSchool();
        $schoolId = $this->schoolId();

        $year = AcademicYear::findForSchool($id, $schoolId);
        if (!$year) {
            $this->notFound();
        }

        $this->view('academics/years/form', [
            'title' => 'Edit Academic Year',
            'year'  => $year,
        ]);
    }

    public function update(Request $request, int $id): void
    {
        $this->requireSchool();
        $schoolId = $this->schoolId();

        $year = AcademicYear::findForSchool($id, $schoolId);
        if (!$year) {
            $this->notFound();
        }

        $data = [
            'name'       => trim((string) $request->input('name')),
            'start_date' => (string) $request->input('start_date'),
            'end_date'   => (string) $request->input('end_date'),
        ];

        $v = new Validator($data);
        $v->required('name')->max(50);
        $v->required('start_date')->date();
        $v->required('end_date')->date()->afterOrEqual('start_date');

        if ($v->fails()) {
            $this->withErrors($v->errors(), $data);
            $this->redirect('/academics/years/' . $id . '/edit');
        }

        AcademicYear::update($id, $schoolId, $data);
        AuditService::log($schoolId, Auth::id(), 'academic_year.updated', 'academic_year', $id, $data);

        flash('success', 'Academic year updated.');
        $this->redirect('/academics/years');
    }

    public function setCurrent(Request $request, int $id): void
    {
        $this->requireSchool();
        $schoolId = $this->schoolId();

        if (!AcademicYear::findForSchool($id, $schoolId)) {
            $this->notFound();
        }

        AcademicYear::setCurrent($id, $schoolId);
        AuditService::log($schoolId, Auth::id(), 'academic_year.set_current', 'academic_year', $id, []);

        flash('success', 'Academic year set as current.');
        $this->redirect('/academics/years');
    }

    public function archive(Request $request, int $id): void
    {
        $this->requireSchool();
        $schoolId = $this->schoolId();

        if (!AcademicYear::findForSchool($id, $schoolId)) {
            $this->notFound();
        }

        AcademicYear::archive($id, $schoolId);
        AuditService::log($schoolId, Auth::id(), 'academic_year.archived', 'academic_year', $id, []);

        flash('success', 'Academic year archived.');
        $this->redirect('/academics/years');
    }
}