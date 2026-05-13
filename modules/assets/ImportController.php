<?php
/**
 * Asset Import Controller (CSV)
 */

class ImportController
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
        }

        if (!$this->auth->hasPermission('assets.create')) {
            Response::redirect(BASE_URL . 'dashboard');
        }

        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && ($_GET['download'] ?? '') === 'template') {
            $this->sendImportTemplateCsv();
            exit;
        }

        $module = 'assets';
        $user = $this->auth->getCurrentUser();
        $error = '';
        $summary = null;
        $results = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Session::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
                $error = 'Invalid security token.';
            } elseif (empty($_FILES['import_file']['tmp_name'])) {
                $error = 'Please select a CSV file to import.';
            } else {
                $tmp = $_FILES['import_file']['tmp_name'];
                $name = strtolower((string)($_FILES['import_file']['name'] ?? ''));
                if (!str_ends_with($name, '.csv')) {
                    $error = 'Only CSV files are allowed.';
                } else {
                    [$summary, $results] = $this->processCsv($tmp);
                }
            }
        }

        $csrfToken = Session::generateCSRFToken();
        $viewFile = __DIR__ . '/views/import.php';
        include ROOT_PATH . '/views/layout.php';
    }

    /**
     * Download a CSV file with the expected header row (and one optional example row).
     */
    private function sendImportTemplateCsv(): void
    {
        $headers = [
            'asset_id',
            'item_name',
            'category_id',
            'category',
            'brand',
            'model',
            'serial_number',
            'quantity',
            'condition',
            'status',
            'department',
            'assigned_person',
            'remarks',
            'asset_value',
            'current_value',
        ];

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="assets_import_template.csv"');

        $out = fopen('php://output', 'w');
        if ($out === false) {
            return;
        }

        // UTF-8 BOM helps Excel open the file with correct encoding
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
        fputcsv($out, $headers);

        $cat = $this->db->fetchOne(
            'SELECT id, name FROM categories WHERE is_active = 1 ORDER BY id ASC LIMIT 1'
        );
        if ($cat) {
            fputcsv($out, [
                '',
                'Sample asset (replace or delete this row)',
                (string)$cat['id'],
                (string)$cat['name'],
                'Brand',
                'Model',
                '',
                '1',
                'good',
                'active',
                '',
                '',
                'Example row — edit all fields as needed',
                '0',
                '0',
            ]);
        }

        fclose($out);
    }

    private function processCsv(string $filePath): array
    {
        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            return [[
                'total' => 0,
                'created' => 0,
                'failed' => 1
            ], [[
                'line' => 0,
                'status' => 'failed',
                'message' => 'Failed to open uploaded file.'
            ]]];
        }

        $header = fgetcsv($handle);
        if (!$header) {
            fclose($handle);
            return [[
                'total' => 0,
                'created' => 0,
                'failed' => 1
            ], [[
                'line' => 0,
                'status' => 'failed',
                'message' => 'CSV file is empty.'
            ]]];
        }

        $map = [];
        foreach ($header as $idx => $col) {
            $map[strtolower(trim((string)$col))] = $idx;
        }

        $total = 0;
        $created = 0;
        $failed = 0;
        $line = 1;
        $results = [];

        while (($row = fgetcsv($handle)) !== false) {
            $line++;
            if ($this->isEmptyRow($row)) {
                continue;
            }
            $total++;

            $itemName = $this->csvValue($row, $map, 'item_name');
            $categoryId = $this->resolveCategoryId(
                $this->csvValue($row, $map, 'category_id'),
                $this->csvValue($row, $map, 'category')
            );

            if ($itemName === '' || !$categoryId) {
                $failed++;
                $results[] = [
                    'line' => $line,
                    'status' => 'failed',
                    'message' => 'item_name and valid category are required'
                ];
                continue;
            }

            $payload = [
                'asset_id' => $this->csvValue($row, $map, 'asset_id'),
                'item_name' => $itemName,
                'category_id' => $categoryId,
                'brand' => $this->csvValue($row, $map, 'brand'),
                'model' => $this->csvValue($row, $map, 'model'),
                'serial_number' => $this->csvValue($row, $map, 'serial_number'),
                'quantity' => (int)($this->csvValue($row, $map, 'quantity') ?: 1),
                'condition' => $this->normalizeCondition($this->csvValue($row, $map, 'condition')),
                'status' => $this->normalizeStatus($this->csvValue($row, $map, 'status')),
                'department' => $this->csvValue($row, $map, 'department'),
                'assigned_person' => $this->csvValue($row, $map, 'assigned_person'),
                'remarks' => $this->csvValue($row, $map, 'remarks'),
                'asset_value' => (float)($this->csvValue($row, $map, 'asset_value') ?: 0),
                'current_value' => (float)($this->csvValue($row, $map, 'current_value') ?: 0)
            ];

            $result = $this->asset->create($payload);
            if ($result['success']) {
                $created++;
                $results[] = [
                    'line' => $line,
                    'status' => 'created',
                    'message' => $payload['item_name']
                ];
            } else {
                $failed++;
                $results[] = [
                    'line' => $line,
                    'status' => 'failed',
                    'message' => $result['message']
                ];
            }
        }

        fclose($handle);
        return [[
            'total' => $total,
            'created' => $created,
            'failed' => $failed
        ], $results];
    }

    private function csvValue(array $row, array $map, string $key): string
    {
        if (!isset($map[$key])) {
            return '';
        }
        $idx = $map[$key];
        return isset($row[$idx]) ? trim((string)$row[$idx]) : '';
    }

    private function resolveCategoryId(string $categoryIdRaw, string $categoryNameRaw): ?int
    {
        if ($categoryIdRaw !== '' && ctype_digit($categoryIdRaw)) {
            $id = (int)$categoryIdRaw;
            $exists = $this->db->fetchOne("SELECT id FROM categories WHERE id = ? AND is_active = 1", [$id]);
            if ($exists) {
                return $id;
            }
        }

        if ($categoryNameRaw !== '') {
            $cat = $this->db->fetchOne(
                "SELECT id FROM categories WHERE LOWER(name) = LOWER(?) AND is_active = 1",
                [$categoryNameRaw]
            );
            if ($cat) {
                return (int)$cat['id'];
            }
        }
        return null;
    }

    private function normalizeStatus(string $status): string
    {
        $value = strtolower($status);
        return array_key_exists($value, $GLOBALS['ASSET_STATUS']) ? $value : 'active';
    }

    private function normalizeCondition(string $condition): string
    {
        $value = strtolower($condition);
        return array_key_exists($value, $GLOBALS['ASSET_CONDITION']) ? $value : 'good';
    }

    private function isEmptyRow(array $row): bool
    {
        foreach ($row as $value) {
            if (trim((string)$value) !== '') {
                return false;
            }
        }
        return true;
    }
}

$controller = new ImportController();
$controller->index();
