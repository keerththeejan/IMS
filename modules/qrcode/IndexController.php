<?php
/**
 * QR Code Module Controller
 */

class IndexController {
    private $db;
    private $auth;
    private $qrGen;

    public function __construct() {
        $this->db = Database::getInstance();
        $this->auth = new Auth();
        $this->qrGen = new QRCodeGenerator();
    }

    public function index() {
        if (!$this->auth->isAuthenticated()) {
            Response::redirect(BASE_URL . 'auth/login');
        }

        if (!$this->auth->hasPermission('qrcode.generate')) {
            Response::redirect(BASE_URL . 'dashboard');
        }

        $user = $this->auth->getCurrentUser();

        // Get assets without QR codes
        $assetsWithoutQR = $this->db->fetchAll(
            "SELECT a.id, a.asset_id, a.item_name, a.category_id, c.name as category_name
            FROM assets a
            LEFT JOIN categories c ON a.category_id = c.id
            LEFT JOIN qr_codes qc ON a.id = qc.asset_id
            WHERE a.is_active = 1 AND qc.id IS NULL
            LIMIT 100"
        );

        // Get QR codes
        $qrCodes = $this->db->fetchAll(
            "SELECT qc.*, a.asset_id, a.item_name, a.id AS asset_pk, COUNT(qsh.id) as scan_count, MAX(qsh.scan_timestamp) AS last_scanned
            FROM qr_codes qc
            JOIN assets a ON qc.asset_id = a.id
            LEFT JOIN qr_scan_history qsh ON qc.id = qsh.qr_code_id
            GROUP BY qc.id
            ORDER BY qc.generated_at DESC
            LIMIT 50"
        );

        $csrfToken = Session::generateCSRFToken();

        $module = 'qrcode';
        $viewFile = __DIR__ . '/views/index.php';
        include ROOT_PATH . '/views/layout.php';
    }
}

$controller = new IndexController();
$controller->index();
