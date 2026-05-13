<?php
/**
 * Single asset detail (read-only view)
 */

class ViewController
{
    private $auth;
    private $asset;

    public function __construct()
    {
        $this->auth = new Auth();
        $this->asset = new Asset();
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

        $assetId = $this->resolveAssetIdFromRequest();
        if ($assetId <= 0) {
            Response::redirect(BASE_URL . 'assets');
            return;
        }

        $asset = $this->asset->getById($assetId);
        if (!$asset) {
            Response::redirect(BASE_URL . 'assets');
            return;
        }

        $user = $this->auth->getCurrentUser();
        $module = 'assets';
        $viewFile = __DIR__ . '/views/view.php';
        include ROOT_PATH . '/views/layout.php';
    }

    private function resolveAssetIdFromRequest(): int
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        if (preg_match('#/assets/view/(\d+)\b#', $uri, $m)) {
            return (int)$m[1];
        }
        return 0;
    }
}

$controller = new ViewController();
$controller->index();
