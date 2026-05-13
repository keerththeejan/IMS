<?php
/**
 * Settings Module Controller
 */

class IndexController
{
    private $db;
    private $auth;

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->auth = new Auth();
    }

    public function index(): void
    {
        if (!$this->auth->isAuthenticated()) {
            Response::redirect(BASE_URL . 'auth/login');
        }

        if (
            !$this->auth->hasPermission('users.manage') &&
            !$this->auth->hasPermission('categories.manage')
        ) {
            Response::redirect(BASE_URL . 'dashboard');
        }

        $module = 'settings';
        $user = $this->auth->getCurrentUser();

        $stats = [
            'users' => (int)$this->db->fetchOne("SELECT COUNT(*) AS c FROM users")['c'],
            'assets' => (int)$this->db->fetchOne("SELECT COUNT(*) AS c FROM assets WHERE is_active = 1")['c'],
            'categories' => (int)$this->db->fetchOne("SELECT COUNT(*) AS c FROM categories WHERE is_active = 1")['c'],
            'rooms' => (int)$this->db->fetchOne("SELECT COUNT(*) AS c FROM rooms WHERE is_active = 1")['c']
        ];

        $envInfo = [
            'app_name' => APP_NAME,
            'app_version' => APP_VERSION,
            'app_env' => APP_ENV,
            'base_url' => BASE_URL,
            'timezone' => date_default_timezone_get(),
            'php_version' => PHP_VERSION,
            'db_host' => DB_HOST,
            'db_name' => DB_NAME,
            'max_upload_mb' => (int)round(MAX_UPLOAD_SIZE / (1024 * 1024)),
            'session_timeout_min' => (int)round(SESSION_TIMEOUT / 60)
        ];

        $roles = $GLOBALS['ROLES'] ?? [];
        $permissions = $GLOBALS['PERMISSIONS'] ?? [];

        $viewFile = __DIR__ . '/views/index.php';
        include ROOT_PATH . '/views/layout.php';
    }
}

$controller = new IndexController();
$controller->index();
