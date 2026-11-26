protected function requireSchool(): void
{
    if (!$this->schoolId()) {
        flash('error', 'No school associated with your account.');
        $this->redirect('/dashboard');
    }
}

protected function schoolId(): ?int
{
    $u = \Core\Auth::user();
    return isset($u['school_id']) ? (int) $u['school_id'] : null;
}

protected function notFound(): void
{
    http_response_code(404);
    $this->view('errors/404', ['title' => 'Not Found']);
    exit;
}

protected function withErrors(array $errors, array $old = []): void
{
    $_SESSION['_errors'] = $errors;
    $_SESSION['_old'] = $old;
}

protected function redirect(string $path): void
{
    \Core\Response::redirect($path);
    exit;
}

protected function view(string $tpl, array $data = []): void
{
    \Core\View::render($tpl, $data);
}