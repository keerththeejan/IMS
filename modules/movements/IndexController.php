<?php
/**
 * Asset Movements Module Controller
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
            !$this->auth->hasPermission('movements.view') &&
            !$this->auth->hasPermission('assets.view') &&
            !$this->auth->hasPermission('locations.manage')
        ) {
            Response::redirect(BASE_URL . 'dashboard');
        }

        $module = 'movements';
        $user = $this->auth->getCurrentUser();

        $stats = [
            'total' => (int)$this->db->fetchOne("SELECT COUNT(*) AS c FROM asset_movements")['c'],
            'today' => (int)$this->db->fetchOne("SELECT COUNT(*) AS c FROM asset_movements WHERE moved_date = CURDATE()")['c'],
            'transfers' => (int)$this->db->fetchOne("SELECT COUNT(*) AS c FROM asset_movements WHERE movement_type = 'transfer'")['c'],
            'borrowed' => (int)$this->db->fetchOne("SELECT COUNT(*) AS c FROM asset_movements WHERE movement_type = 'borrow'")['c']
        ];

        $movements = $this->db->fetchAll(
            "SELECT am.id, am.movement_type, am.moved_date, am.moved_time, am.old_status, am.new_status,
                    am.old_assigned_person, am.new_assigned_person, am.reason, am.notes, am.created_at,
                    a.asset_id, a.item_name,
                    fr.name AS from_room_name,
                    tr.name AS to_room_name,
                    u.username
             FROM asset_movements am
             JOIN assets a ON a.id = am.asset_id
             LEFT JOIN rooms fr ON fr.id = am.from_room_id
             LEFT JOIN rooms tr ON tr.id = am.to_room_id
             LEFT JOIN users u ON u.id = am.created_by
             ORDER BY am.created_at DESC
             LIMIT 500"
        );

        $viewFile = __DIR__ . '/views/index.php';
        include ROOT_PATH . '/views/layout.php';
    }
}

$controller = new IndexController();
$controller->index();
