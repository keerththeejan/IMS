<?php

class IndexController
{
    private $auth;

    public function __construct()
    {
        $this->auth = new Auth();
    }

    public function index(): void
    {
        if (!$this->auth->isAuthenticated()) {
            Response::redirect(BASE_URL . 'auth/login');
            return;
        }
        if (!$this->auth->hasPermission('assets.view')) {
            Response::redirect(BASE_URL . 'dashboard');
            return;
        }

        $user = $this->auth->getCurrentUser();
        $module = 'scanner';
        $csrfToken = Session::generateCSRFToken();
        $viewFile = __DIR__ . '/views/scanner.php';
        include ROOT_PATH . '/views/layout.php';
    }
}

$controller = new IndexController();
$controller->index();
