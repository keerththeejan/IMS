<?php
/**
 * Dashboard Controller
 */

class DashboardController {
    private $db;
    private $auth;

    public function __construct() {
        $this->db = Database::getInstance();
        $this->auth = new Auth();
    }

    public function index() {
        // Check authorization
        if (!$this->auth->isAuthenticated()) {
            Response::redirect(BASE_URL . 'auth/login');
        }

        $user = $this->auth->getCurrentUser();

        // Get statistics
        $stats = $this->getStatistics();

        // Get recent activities
        $recentActivities = $this->getRecentActivities();

        // Get asset distribution by category
        $categoryDistribution = $this->getCategoryDistribution();

        // Get asset status distribution
        $statusDistribution = $this->getStatusDistribution();

        // Get recent assets
        $recentAssets = $this->getRecentAssets(5);

        // Render inside shared layout
        $module = 'dashboard';
        $viewFile = __DIR__ . '/views/index.php';
        include ROOT_PATH . '/views/layout.php';
    }

    private function getStatistics() {
        return [
            'total_assets' => $this->db->count('assets', 'is_active = 1'),
            'active_assets' => $this->db->count('assets', "is_active = 1 AND status = 'active'"),
            'in_use' => $this->db->count('assets', "is_active = 1 AND status = 'in_use'"),
            'damaged' => $this->db->count('assets', "is_active = 1 AND status = 'damaged'"),
            'missing' => $this->db->count('assets', "is_active = 1 AND status = 'missing'"),
            'under_repair' => $this->db->count('assets', "is_active = 1 AND status = 'repair'"),
            'surplus' => $this->db->count('assets', "is_active = 1 AND status = 'surplus'"),
            'categories' => $this->db->count('categories', 'is_active = 1'),
            'departments' => $this->db->count('departments', 'is_active = 1'),
            'users' => $this->db->count('users', 'is_active = 1'),
            'total_asset_value' => $this->getTotalAssetValue(),
            'qr_scans_today' => $this->getQRScansToday()
        ];
    }

    private function getTotalAssetValue() {
        $result = $this->db->fetchOne(
            "SELECT SUM(asset_value) as total FROM assets WHERE is_active = 1"
        );
        return $result['total'] ?? 0;
    }

    private function getQRScansToday() {
        $today = date('Y-m-d');
        return $this->db->count(
            'qr_scan_history',
            "DATE(scan_timestamp) = ?",
            [$today]
        );
    }

    private function getRecentActivities() {
        return $this->db->fetchAll(
            "SELECT al.*, u.first_name, u.last_name
            FROM activity_logs al
            LEFT JOIN users u ON al.user_id = u.id
            ORDER BY al.created_at DESC
            LIMIT 10"
        );
    }

    private function getCategoryDistribution() {
        return $this->db->fetchAll(
            "SELECT c.name, COUNT(a.id) as count
            FROM categories c
            LEFT JOIN assets a ON c.id = a.category_id AND a.is_active = 1
            WHERE c.is_active = 1
            GROUP BY c.id
            ORDER BY count DESC
            LIMIT 10"
        );
    }

    private function getStatusDistribution() {
        return $this->db->fetchAll(
            "SELECT status, COUNT(*) as count
            FROM assets
            WHERE is_active = 1
            GROUP BY status"
        );
    }

    private function getRecentAssets($limit = 5) {
        return $this->db->fetchAll(
            "SELECT a.*, c.name as category_name, r.name as room_name
            FROM assets a
            LEFT JOIN categories c ON a.category_id = c.id
            LEFT JOIN rooms r ON a.room_id = r.id
            WHERE a.is_active = 1
            ORDER BY a.created_at DESC
            LIMIT ?",
            [$limit]
        );
    }
}

$controller = new DashboardController();
$controller->index();
