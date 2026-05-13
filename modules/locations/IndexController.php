<?php
/**
 * Locations Module Controller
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

        if (
            !$this->auth->hasPermission('locations.manage') &&
            !$this->auth->hasPermission('movements.view')
        ) {
            Response::redirect(BASE_URL . 'dashboard');
        }

        $user = $this->auth->getCurrentUser();
        $module = 'locations';

        $stats = [
            'buildings' => $this->db->count('buildings', 'is_active = 1'),
            'rooms' => $this->db->count('rooms', 'is_active = 1'),
            'labs' => $this->db->count('rooms', "is_active = 1 AND room_type = 'lab'"),
            'assets_assigned' => $this->db->count('assets', 'is_active = 1 AND room_id IS NOT NULL')
        ];

        $locations = $this->db->fetchAll(
            "SELECT r.id, r.name, r.code, r.room_type, r.floor_number, b.name AS building_name,
                    COUNT(a.id) AS asset_count
             FROM rooms r
             LEFT JOIN buildings b ON b.id = r.building_id
             LEFT JOIN assets a ON a.room_id = r.id AND a.is_active = 1
             WHERE r.is_active = 1
             GROUP BY r.id
             ORDER BY b.name ASC, r.name ASC"
        );

        $viewFile = __DIR__ . '/views/index.php';
        include ROOT_PATH . '/views/layout.php';
    }
}

$controller = new IndexController();
$controller->index();
