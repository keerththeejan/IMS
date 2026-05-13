<?php

class ResultController
{
    private $auth;
    private $svc;

    public function __construct()
    {
        $this->auth = new Auth();
        $this->svc = new AssetTrackingService();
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

        $id = $this->resolveIdFromUri();
        if ($id <= 0) {
            Response::redirect(BASE_URL . 'scanner');
            return;
        }

        $asset = $this->svc->getAssetDetailForDisplay($id);
        if (!$asset) {
            Response::redirect(BASE_URL . 'scanner?err=notfound');
            return;
        }

        $user = $this->auth->getCurrentUser();
        $module = 'scanner';
        $isPublic = false;
        $pageTitle = 'Asset · Scanner';
        $viewFile = __DIR__ . '/views/result.php';
        include ROOT_PATH . '/views/layout.php';
    }

    private function resolveIdFromUri(): int
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        if (preg_match('#/scanner/result/(\d+)\b#', $uri, $m)) {
            return (int)$m[1];
        }
        return 0;
    }
}

$controller = new ResultController();
$controller->index();
