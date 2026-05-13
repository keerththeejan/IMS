<?php
/**
 * Edit Asset Controller
 */

class EditController
{
    private $db;
    private $auth;
    private $asset;

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->auth = new Auth();
        $this->asset = new Asset();
    }

    public function index(): void
    {
        if (!$this->auth->isAuthenticated()) {
            Response::redirect(BASE_URL . 'auth/login');
            return;
        }

        if (!$this->auth->hasPermission('assets.edit')) {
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

        $error = '';
        $data = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Session::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
                $error = 'Invalid security token';
            } else {
                $data = [
                    'item_name' => trim((string)($_POST['item_name'] ?? '')),
                    'category_id' => $this->optionalInt($_POST['category_id'] ?? ''),
                    'brand' => trim((string)($_POST['brand'] ?? '')),
                    'model' => trim((string)($_POST['model'] ?? '')),
                    'serial_number' => trim((string)($_POST['serial_number'] ?? '')),
                    'quantity' => max(1, (int)($_POST['quantity'] ?? 1)),
                    'condition' => $_POST['condition'] ?? 'good',
                    'status' => $_POST['status'] ?? 'active',
                    'room_id' => $this->optionalInt($_POST['room_id'] ?? ''),
                    'department' => trim((string)($_POST['department'] ?? '')),
                    'section_page_number' => trim((string)($_POST['section_page_number'] ?? '')),
                    'government_ledger_number' => trim((string)($_POST['government_ledger_number'] ?? '')),
                    'purchase_date' => $this->optionalDate($_POST['purchase_date'] ?? ''),
                    'warranty_date' => $this->optionalDate($_POST['warranty_date'] ?? ''),
                    'supplier_id' => $this->optionalInt($_POST['supplier_id'] ?? ''),
                    'asset_value' => (float)($_POST['asset_value'] ?? 0),
                    'current_value' => (float)($_POST['current_value'] ?? 0),
                    'depreciation_rate' => (float)($_POST['depreciation_rate'] ?? 10),
                    'assigned_person' => trim((string)($_POST['assigned_person'] ?? '')),
                    'remarks' => trim((string)($_POST['remarks'] ?? '')),
                ];

                if ($data['item_name'] === '' || !$data['category_id']) {
                    $error = 'Item name and category are required.';
                } else {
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

                    $result = $this->asset->update($assetId, $data);
                    if ($result['success']) {
                        Response::redirect(BASE_URL . 'assets/view/' . $assetId);
                        return;
                    }
                    $error = $result['message'] ?? 'Update failed.';
                }

                $asset = array_merge($asset, $data);
            }
        }

        $user = $this->auth->getCurrentUser();
        $categories = $this->db->fetchAll('SELECT id, name FROM categories WHERE is_active = 1 ORDER BY name');
        $rooms = $this->db->fetchAll('SELECT id, name, building_id FROM rooms WHERE is_active = 1 ORDER BY name');
        $suppliers = $this->db->fetchAll('SELECT id, name FROM suppliers WHERE is_active = 1 ORDER BY name');

        $csrfToken = Session::generateCSRFToken();
        $statuses = $GLOBALS['ASSET_STATUS'];
        $conditions = $GLOBALS['ASSET_CONDITION'];

        $module = 'assets';
        $viewFile = __DIR__ . '/views/edit.php';
        include ROOT_PATH . '/views/layout.php';
    }

    private function resolveAssetIdFromRequest(): int
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        if (preg_match('#/assets/edit/(\d+)\b#', $uri, $m)) {
            return (int)$m[1];
        }
        return 0;
    }

    private function optionalInt($raw): ?int
    {
        if ($raw === null || $raw === '') {
            return null;
        }
        $s = (string)$raw;
        return ctype_digit($s) ? (int)$s : null;
    }

    private function optionalDate(string $raw): ?string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }
        return $raw;
    }
}

$controller = new EditController();
$controller->index();
