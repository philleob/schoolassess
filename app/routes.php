// Academic Years
$router->get ('/academics/years',              [AcademicYearController::class, 'index']);
$router->get ('/academics/years/create',       [AcademicYearController::class, 'create']);
$router->post('/academics/years',              [AcademicYearController::class, 'store']);
$router->get ('/academics/years/{id}/edit',    [AcademicYearController::class, 'edit']);
$router->post('/academics/years/{id}',         [AcademicYearController::class, 'update']);
$router->post('/academics/years/{id}/current', [AcademicYearController::class, 'setCurrent']);
$router->post('/academics/years/{id}/archive', [AcademicYearController::class, 'archive']);

// Terms
$router->get ('/academics/terms',              [TermController::class, 'index']);
$router->get ('/academics/terms/create',       [TermController::class, 'create']);
$router->post('/academics/terms',              [TermController::class, 'store']);
$router->get ('/academics/terms/{id}/edit',    [TermController::class, 'edit']);
$router->post('/academics/terms/{id}',         [TermController::class, 'update']);
$router->post('/academics/terms/{id}/current', [TermController::class, 'setCurrent']);
$router->post('/academics/terms/{id}/archive', [TermController::class, 'archive']);

// Learner Reports
$router->get(
    '/reports/learners/{id}',
    [\App\Controllers\ReportController::class, 'show']
);