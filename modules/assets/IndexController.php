<?php
/**
 * Assets Listing Controller
 */

class IndexController {
    private $db;
    private $auth;
    private $asset;

    public function __construct() {
        $this->db = Database::getInstance();
        $this->auth = new Auth();
        $this->asset = new Asset();
    }

    public function index() {
        if (!$this->auth->isAuthenticated()) {
            Response::redirect(BASE_URL . 'auth/login');
        }

        if (!$this->auth->hasPermission('assets.view')) {
            Response::redirect(BASE_URL . 'dashboard');
        }

        $page = $_GET['page'] ?? 1;
        $page = max(1, intval($page));

        // Build filters
        $filters = [];
        if (!empty($_GET['search'])) {
            $filters['search'] = $_GET['search'];
        }
        if (!empty($_GET['category'])) {
            $filters['category_id'] = $_GET['category'];
        }
        if (!empty($_GET['status'])) {
            $filters['status'] = $_GET['status'];
        }
        if (!empty($_GET['condition'])) {
            $filters['condition'] = $_GET['condition'];
        }
        if (!empty($_GET['room'])) {
            $filters['room_id'] = $_GET['room'];
        }

        // Get assets with pagination
        $result = $this->asset->getAll($filters, $page);
        $assets = $result['assets'];
        $pagination = $result['pagination'];

        // Get filter options
        $categories = $this->db->fetchAll("SELECT id, name FROM categories WHERE is_active = 1 ORDER BY name");
        $rooms = $this->db->fetchAll("SELECT id, name FROM rooms WHERE is_active = 1 ORDER BY name");
        $statuses = $GLOBALS['ASSET_STATUS'];

        $user = $this->auth->getCurrentUser();

        $module = 'assets';
        $viewFile = __DIR__ . '/views/index.php';
        include ROOT_PATH . '/views/layout.php';
    }
}

$controller = new IndexController();
$controller->index();
