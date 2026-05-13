<?php
/**
 * Categories Management Controller
 */

class IndexController {
    private $db;
    private $auth;

    public function __construct() {
        $this->db = Database::getInstance();
        $this->auth = new Auth();
    }

    public function index() {
        if (!$this->auth->isAuthenticated()) {
            Response::redirect(BASE_URL . 'auth/login');
        }

        if (!$this->auth->hasPermission('categories.manage')) {
            Response::redirect(BASE_URL . 'dashboard');
        }

        $user = $this->auth->getCurrentUser();

        // Get categories with usage statistics
        $categories = $this->db->fetchAll(
            "SELECT c.*, COUNT(a.id) as asset_count
            FROM categories c
            LEFT JOIN assets a ON c.id = a.category_id AND a.is_active = 1
            GROUP BY c.id
            ORDER BY c.created_at DESC, c.name ASC"
        );

        $parentCategories = $this->db->fetchAll(
            "SELECT id, name FROM categories WHERE is_active = 1 ORDER BY name ASC"
        );

        $csrfToken = Session::generateCSRFToken();
        $module = 'categories';
        $viewFile = __DIR__ . '/views/index.php';

        include ROOT_PATH . '/views/layout.php';
    }
}

$controller = new IndexController();
$controller->index();
