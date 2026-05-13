<?php
/**
 * Reports Module Controller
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

        if (!$this->auth->hasPermission('reports.view')) {
            Response::redirect(BASE_URL . 'dashboard');
        }

        $user = $this->auth->getCurrentUser();
        $module = 'reports';

        // Get report types
        $reportTypes = [
            'inventory' => 'Inventory Report',
            'qr_inventory' => 'QR Code Inventory',
            'missing' => 'Missing Assets Report',
            'damaged' => 'Damaged Assets Report',
            'fr858' => 'Government F.R.858 Report',
            'depreciation' => 'Asset Depreciation Report',
            'value' => 'Asset Value Report',
            'category' => 'Category-wise Report',
            'location' => 'Location-wise Report'
        ];

        $viewFile = __DIR__ . '/views/index.php';
        include ROOT_PATH . '/views/layout.php';
    }

    public function generate() {
        if (!$this->auth->isAuthenticated() || !$this->auth->hasPermission('reports.generate')) {
            Response::error('Permission denied');
        }

        $reportType = $_GET['type'] ?? '';
        $format = $_GET['format'] ?? 'pdf';

        switch ($reportType) {
            case 'inventory':
                $this->generateInventoryReport($format);
                break;
            case 'missing':
                $this->generateMissingAssetsReport($format);
                break;
            case 'damaged':
                $this->generateDamagedAssetsReport($format);
                break;
            case 'fr858':
                $this->generateFR858Report($format);
                break;
            default:
                Response::error('Invalid report type');
        }
    }

    private function generateInventoryReport($format) {
        $assets = $this->db->fetchAll(
            "SELECT a.*, c.name as category_name, r.name as room_name, s.name as supplier_name
            FROM assets a
            LEFT JOIN categories c ON a.category_id = c.id
            LEFT JOIN rooms r ON a.room_id = r.id
            LEFT JOIN suppliers s ON a.supplier_id = s.id
            WHERE a.is_active = 1
            ORDER BY a.category_id, a.item_name"
        );

        $data = [
            'title' => 'Inventory Report',
            'generated_date' => date('Y-m-d H:i:s'),
            'total_items' => count($assets),
            'total_value' => array_sum(array_column($assets, 'asset_value')),
            'assets' => $assets
        ];

        $this->outputReport($data, $format, 'inventory_' . date('Y-m-d-H-i-s'));
    }

    private function generateMissingAssetsReport($format) {
        $assets = $this->db->fetchAll(
            "SELECT a.*, c.name as category_name, r.name as room_name
            FROM assets a
            LEFT JOIN categories c ON a.category_id = c.id
            LEFT JOIN rooms r ON a.room_id = r.id
            WHERE a.is_active = 1 AND a.status = 'missing'
            ORDER BY a.created_at DESC"
        );

        $data = [
            'title' => 'Missing Assets Report',
            'generated_date' => date('Y-m-d H:i:s'),
            'total_missing' => count($assets),
            'assets' => $assets
        ];

        $this->outputReport($data, $format, 'missing_assets_' . date('Y-m-d-H-i-s'));
    }

    private function generateDamagedAssetsReport($format) {
        $assets = $this->db->fetchAll(
            "SELECT a.*, c.name as category_name, r.name as room_name
            FROM assets a
            LEFT JOIN categories c ON a.category_id = c.id
            LEFT JOIN rooms r ON a.room_id = r.id
            WHERE a.is_active = 1 AND a.status = 'damaged'
            ORDER BY a.created_at DESC"
        );

        $data = [
            'title' => 'Damaged Assets Report',
            'generated_date' => date('Y-m-d H:i:s'),
            'total_damaged' => count($assets),
            'assets' => $assets
        ];

        $this->outputReport($data, $format, 'damaged_assets_' . date('Y-m-d-H-i-s'));
    }

    private function generateFR858Report($format) {
        $surveys = $this->db->fetchAll(
            "SELECT s.*, r.name as room_name, u.first_name, u.last_name
            FROM surveys s
            LEFT JOIN rooms r ON s.room_id = r.id
            LEFT JOIN users u ON s.created_by = u.id
            ORDER BY s.survey_date DESC"
        );

        $data = [
            'title' => 'Government F.R.858 Survey Report',
            'generated_date' => date('Y-m-d H:i:s'),
            'organization' => 'Sri Lanka German Training Institute',
            'surveys' => $surveys
        ];

        $this->outputReport($data, $format, 'fr858_' . date('Y-m-d-H-i-s'));
    }

    private function outputReport($data, $format, $filename) {
        if ($format === 'csv') {
            $this->outputCSV($data, $filename);
        } elseif ($format === 'excel') {
            $this->outputExcel($data, $filename);
        } elseif ($format === 'pdf') {
            $this->outputPDF($data, $filename);
        } else {
            Response::error('Invalid format');
        }
    }

    private function outputCSV($data, $filename) {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '.csv"');

        $output = fopen('php://output', 'w');
        fputcsv($output, [$data['title'] ?? 'Report', $data['generated_date'] ?? date('Y-m-d H:i:s')]);
        fputcsv($output, []);

        if (!empty($data['assets'])) {
            fputcsv($output, array_keys($data['assets'][0]));
            foreach ($data['assets'] as $row) {
                fputcsv($output, $row);
            }
        } elseif (!empty($data['surveys'])) {
            fputcsv($output, array_keys($data['surveys'][0]));
            foreach ($data['surveys'] as $row) {
                fputcsv($output, $row);
            }
        } else {
            fputcsv($output, ['No records found']);
        }

        fclose($output);
        exit;
    }

    private function outputExcel($data, $filename) {
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename="' . $filename . '.xls"');

        $rows = [];
        if (!empty($data['assets'])) {
            $rows = $data['assets'];
        } elseif (!empty($data['surveys'])) {
            $rows = $data['surveys'];
        }

        echo ($data['title'] ?? 'Report') . "\t" . ($data['generated_date'] ?? date('Y-m-d H:i:s')) . "\n\n";
        if (!empty($rows)) {
            echo implode("\t", array_keys($rows[0])) . "\n";
            foreach ($rows as $row) {
                echo implode("\t", array_map(static fn($v) => str_replace(["\t", "\n", "\r"], ' ', (string)$v), $row)) . "\n";
            }
        } else {
            echo "No records found\n";
        }
        exit;
    }

    private function outputPDF($data, $filename) {
        header('Content-Type: text/html; charset=UTF-8');
        echo '<!doctype html><html><head><meta charset="UTF-8"><title>' . htmlspecialchars($data['title'] ?? 'Report') . '</title>';
        echo '<style>body{font-family:Arial,sans-serif;padding:16px;}table{width:100%;border-collapse:collapse;font-size:12px;}th,td{border:1px solid #ccc;padding:6px;text-align:left;}h2{margin-bottom:4px;}small{color:#666;}</style>';
        echo '</head><body>';
        echo '<h2>' . htmlspecialchars($data['title'] ?? 'Report') . '</h2>';
        echo '<small>Generated: ' . htmlspecialchars($data['generated_date'] ?? date('Y-m-d H:i:s')) . '</small>';

        $rows = [];
        if (!empty($data['assets'])) {
            $rows = $data['assets'];
        } elseif (!empty($data['surveys'])) {
            $rows = $data['surveys'];
        }

        if (!empty($rows)) {
            echo '<table><thead><tr>';
            foreach (array_keys($rows[0]) as $col) {
                echo '<th>' . htmlspecialchars((string)$col) . '</th>';
            }
            echo '</tr></thead><tbody>';
            foreach ($rows as $row) {
                echo '<tr>';
                foreach ($row as $value) {
                    echo '<td>' . htmlspecialchars((string)$value . '') . '</td>';
                }
                echo '</tr>';
            }
            echo '</tbody></table>';
        } else {
            echo '<p>No records found.</p>';
        }

        echo '<script>window.print();</script></body></html>';
        exit;
    }
}

$controller = new IndexController();

if ($_GET['action'] ?? '' === 'generate') {
    $controller->generate();
} else {
    $controller->index();
}
