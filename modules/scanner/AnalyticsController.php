<?php

class AnalyticsController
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
        if (!$this->auth->hasPermission('reports.view')) {
            Response::redirect(BASE_URL . 'dashboard');
            return;
        }

        $user = $this->auth->getCurrentUser();
        $module = 'scanner';
        $summary = $this->svc->getScanAnalyticsSummary();
        $warranty = $this->svc->getWarrantySoon(30);
        $viewFile = __DIR__ . '/views/analytics.php';
        include ROOT_PATH . '/views/layout.php';
    }
}

$controller = new AnalyticsController();
$controller->index();
