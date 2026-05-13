<?php
/**
 * Create Asset Controller
 */

class CreateController {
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

        if (!$this->auth->hasPermission('assets.create')) {
            Response::redirect(BASE_URL . 'dashboard');
        }

        $user = $this->auth->getCurrentUser();
        $error = '';
        $success = '';

        // Get dropdown data
        $categories = $this->db->fetchAll("SELECT id, name FROM categories WHERE is_active = 1 ORDER BY name");
        $rooms = $this->db->fetchAll("SELECT id, name, building_id FROM rooms WHERE is_active = 1 ORDER BY name");
        $suppliers = $this->db->fetchAll("SELECT id, name FROM suppliers WHERE is_active = 1 ORDER BY name");
        $departments = $this->db->fetchAll("SELECT id, name FROM departments WHERE is_active = 1 ORDER BY name");

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Validate CSRF
            if (!Session::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
                $error = 'Invalid security token';
            } else {
                // Prepare data
                $data = [
                    'item_name' => $_POST['item_name'] ?? '',
                    'category_id' => $_POST['category_id'] ?? null,
                    'brand' => $_POST['brand'] ?? '',
                    'model' => $_POST['model'] ?? '',
                    'serial_number' => $_POST['serial_number'] ?? '',
                    'quantity' => $_POST['quantity'] ?? 1,
                    'condition' => $_POST['condition'] ?? 'good',
                    'status' => $_POST['status'] ?? 'active',
                    'room_id' => $_POST['room_id'] ?? null,
                    'department' => $_POST['department'] ?? '',
                    'section_page_number' => $_POST['section_page_number'] ?? '',
                    'government_ledger_number' => $_POST['government_ledger_number'] ?? '',
                    'purchase_date' => $_POST['purchase_date'] ?? null,
                    'warranty_date' => $_POST['warranty_date'] ?? null,
                    'supplier_id' => $_POST['supplier_id'] ?? null,
                    'asset_value' => $_POST['asset_value'] ?? 0,
                    'current_value' => $_POST['current_value'] ?? 0,
                    'depreciation_rate' => $_POST['depreciation_rate'] ?? 10,
                    'assigned_person' => $_POST['assigned_person'] ?? '',
                    'remarks' => $_POST['remarks'] ?? ''
                ];

                // Handle file uploads
                if (!empty($_FILES['asset_image']['tmp_name'])) {
                    $upload = Helper::uploadFile($_FILES['asset_image'], UPLOADS_PATH . 'assets/', ALLOWED_IMAGE_TYPES);
                    if ($upload['success']) {
                        $data['asset_image'] = 'assets/' . $upload['filename'];
                    }
                }

                if (!empty($_FILES['invoice_document']['tmp_name'])) {
                    $upload = Helper::uploadFile($_FILES['invoice_document'], UPLOADS_PATH . 'invoices/', ALLOWED_DOCUMENT_TYPES);
                    if ($upload['success']) {
                        $data['invoice_document'] = 'invoices/' . $upload['filename'];
                    }
                }

                // Create asset
                $result = $this->asset->create($data);
                if ($result['success']) {
                    Session::set('success', 'Asset created successfully!');
                    Response::redirect(BASE_URL . 'assets');
                } else {
                    $error = $result['message'];
                }
            }
        }

        $csrfToken = Session::generateCSRFToken();
        $statuses = $GLOBALS['ASSET_STATUS'];
        $conditions = $GLOBALS['ASSET_CONDITION'];

        $module = 'assets';
        $viewFile = __DIR__ . '/views/create.php';
        include ROOT_PATH . '/views/layout.php';
    }
}

$controller = new CreateController();
$controller->index();
