<?php
/**
 * Users Module Controller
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
            !$this->auth->hasPermission('reports.view')
        ) {
            Response::redirect(BASE_URL . 'dashboard');
        }

        $module = 'users';
        $user = $this->auth->getCurrentUser();

        $stats = [
            'total' => (int)$this->db->fetchOne("SELECT COUNT(*) AS c FROM users")['c'],
            'active' => (int)$this->db->fetchOne("SELECT COUNT(*) AS c FROM users WHERE is_active = 1")['c'],
            'verified' => (int)$this->db->fetchOne("SELECT COUNT(*) AS c FROM users WHERE is_verified = 1")['c'],
            'locked' => (int)$this->db->fetchOne("SELECT COUNT(*) AS c FROM users WHERE locked_until IS NOT NULL AND locked_until > NOW()")['c']
        ];

        $users = $this->db->fetchAll(
            "SELECT id, username, email, first_name, last_name, role, department, phone,
                    is_active, is_verified, last_login, created_at
             FROM users
             ORDER BY created_at DESC
             LIMIT 500"
        );

        $viewFile = __DIR__ . '/views/index.php';
        include ROOT_PATH . '/views/layout.php';
    }
}

$controller = new IndexController();
$controller->index();
