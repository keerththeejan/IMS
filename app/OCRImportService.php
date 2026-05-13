<?php

class OCRImportService {
    private Database $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function processUpload(array $file, int $userId): array {
        $validation = $this->validateUpload($file);
        if (!$validation['success']) {
            return $validation;
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $dayPath = SURVEY_IMPORTS_PATH . date('Y/m/d') . '/';
        if (!is_dir($dayPath)) {
            mkdir($dayPath, 0755, true);
        }
        $storedName = time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $storedPath = $dayPath . $storedName;
        if (!move_uploaded_file($file['tmp_name'], $storedPath)) {
            return ['success' => false, 'message' => 'Failed to store uploaded file'];
        }

        $importCode = 'IMP-' . date('YmdHis') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        $importId = $this->db->insert('survey_imports', [
            'import_code' => $importCode,
            'source_file_name' => $file['name'],
            'stored_file_path' => str_replace(BASE_PATH . '/', '', str_replace('\\', '/', $storedPath)),
            'file_type' => $ext,
            'status' => 'uploaded',
            'created_by' => $userId
        ]);

        try {
            $ocr = $this->runOCR($storedPath, $ext);
            $rows = $this->extractRows($ocr['text']);
            $rows = $this->enrichRows($rows);

            $this->db->update('survey_imports', [
                'raw_ocr_text' => $ocr['text'],
                'extracted_rows' => count($rows),
                'confidence_avg' => $ocr['confidence'],
                'status' => 'processed'
            ], 'id = ?', [$importId]);

            $rowNo = 1;
            foreach ($rows as $row) {
                $dup = $this->detectDuplicate($row);
                $this->db->insert('survey_items', [
                    'survey_import_id' => $importId,
                    'row_no' => $rowNo++,
                    'item_name' => $row['item_name'],
                    'section_page' => $row['section_page'],
                    'ledger_balance' => $row['ledger_balance'],
                    'actual_balance' => $row['actual_balance'],
                    'surplus' => $row['surplus'],
                    'deficiency' => $row['deficiency'],
                    'remarks' => $row['remarks'],
                    'category_name' => $row['category_name'],
                    'suggested_status' => $row['suggested_status'],
                    'is_duplicate' => $dup['is_duplicate'] ? 1 : 0,
                    'duplicate_reason' => $dup['reason'],
                    'confidence' => $row['confidence']
                ]);
            }

            return ['success' => true, 'import_id' => $importId, 'import_code' => $importCode];
        } catch (Throwable $e) {
            $this->db->update('survey_imports', [
                'status' => 'failed',
                'error_message' => $e->getMessage()
            ], 'id = ?', [$importId]);
            $this->logStage($importId, 'failed', $e->getMessage(), []);
            return ['success' => false, 'message' => 'OCR processing failed: ' . $e->getMessage()];
        }
    }

    public function getImport(int $importId): ?array {
        return $this->db->fetchOne("SELECT * FROM survey_imports WHERE id = ?", [$importId]) ?: null;
    }

    public function getImportRows(int $importId): array {
        return $this->db->fetchAll("SELECT * FROM survey_items WHERE survey_import_id = ? ORDER BY row_no", [$importId]);
    }

    public function confirmImport(int $importId, int $userId, array $editableRows = []): array {
        $rows = $this->getImportRows($importId);
        if (empty($rows)) {
            return ['success' => false, 'message' => 'No extracted rows found'];
        }

        $override = [];
        foreach ($editableRows as $r) {
            if (!isset($r['id'])) {
                continue;
            }
            $override[(int)$r['id']] = $r;
        }

        $created = 0;
        $skipped = 0;
        $qr = new QRCodeGenerator();
        $this->db->beginTransaction();
        try {
            foreach ($rows as $row) {
                $merged = $this->mergeRow($row, $override[$row['id']] ?? []);
                if (!empty($merged['skip']) || empty(trim((string)$merged['item_name']))) {
                    $this->db->update('survey_items', ['import_decision' => 'skipped'], 'id = ?', [$row['id']]);
                    $skipped++;
                    continue;
                }

                $categoryId = $this->resolveCategoryId($merged['category_name'] ?? 'Office Equipment', $userId);
                $status = $merged['suggested_status'] ?? 'active';
                $qty = max(1, (int)($merged['actual_balance'] ?: $merged['ledger_balance'] ?: 1));

                $assetId = $this->db->insert('assets', [
                    'asset_id' => Helper::generateAssetId(),
                    'item_name' => $merged['item_name'],
                    'category_id' => $categoryId,
                    'quantity' => $qty,
                    'status' => $status,
                    'department' => Session::getUser()['department'] ?? 'ICT',
                    'section_page_number' => $merged['section_page'] ?: null,
                    'remarks' => $merged['remarks'] ?: null,
                    'is_active' => 1,
                    'created_by' => $userId
                ]);

                $qr->generateForAsset((int)$assetId, $merged['item_name']);
                $this->db->update('survey_items', [
                    'import_decision' => 'accepted',
                    'created_asset_id' => $assetId
                ], 'id = ?', [$row['id']]);
                $this->db->insert('asset_import_history', [
                    'survey_import_id' => $importId,
                    'survey_item_id' => $row['id'],
                    'asset_id' => $assetId,
                    'action' => 'create_asset',
                    'action_note' => 'Created from OCR survey import',
                    'created_by' => $userId
                ]);
                $created++;
            }

            $this->db->update('survey_imports', ['status' => 'confirmed'], 'id = ?', [$importId]);
            $this->db->commit();
            return ['success' => true, 'created' => $created, 'skipped' => $skipped];
        } catch (Throwable $e) {
            $this->db->rollBack();
            return ['success' => false, 'message' => 'Failed to confirm import: ' . $e->getMessage()];
        }
    }

    private function validateUpload(array $file): array {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['success' => false, 'message' => 'Upload failed'];
        }
        if (($file['size'] ?? 0) <= 0 || $file['size'] > MAX_UPLOAD_SIZE * 4) {
            return ['success' => false, 'message' => 'Invalid file size'];
        }
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ALLOWED_OCR_TYPES, true)) {
            return ['success' => false, 'message' => 'Unsupported file type'];
        }
        return ['success' => true];
    }

    private function runOCR(string $filePath, string $ext): array {
        $this->assertTesseract();
        $workDir = dirname($filePath) . '/_ocr_' . bin2hex(random_bytes(4));
        if (!is_dir($workDir)) {
            mkdir($workDir, 0755, true);
        }

        $imagePath = $filePath;
        if ($ext === 'pdf') {
            $imagePath = $this->convertPdfFirstPageToImage($filePath, $workDir);
        }
        $preprocessed = $this->preprocessImage($imagePath, $workDir);
        $outBase = $workDir . '/ocr_output';

        $cmd = escapeshellcmd(TESSERACT_BIN) . ' ' . escapeshellarg($preprocessed) . ' ' . escapeshellarg($outBase) . ' --oem 1 --psm 6 -l eng tsv txt 2>&1';
        exec($cmd, $output, $code);
        if ($code !== 0) {
            throw new RuntimeException('Tesseract failed: ' . implode("\n", $output));
        }

        $textFile = $outBase . '.txt';
        $tsvFile = $outBase . '.tsv';
        if (!file_exists($textFile)) {
            throw new RuntimeException('OCR text output not generated');
        }

        $text = trim((string)file_get_contents($textFile));
        $confidence = $this->calculateConfidence($tsvFile);
        return ['text' => $text, 'confidence' => $confidence];
    }

    private function preprocessImage(string $imagePath, string $workDir): string {
        $bin = @file_get_contents($imagePath);
        if ($bin === false) {
            throw new RuntimeException('Failed to read uploaded image');
        }
        $img = @imagecreatefromstring($bin);
        if (!$img) {
            return $imagePath;
        }
        imagefilter($img, IMG_FILTER_GRAYSCALE);
        imagefilter($img, IMG_FILTER_CONTRAST, -15);
        imagefilter($img, IMG_FILTER_BRIGHTNESS, 10);

        $w = imagesx($img);
        $h = imagesy($img);
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $rgb = imagecolorat($img, $x, $y);
                $gray = $rgb & 0xFF;
                $bw = ($gray > 150) ? 255 : 0;
                $color = imagecolorallocate($img, $bw, $bw, $bw);
                imagesetpixel($img, $x, $y, $color);
            }
        }

        $out = $workDir . '/preprocessed.png';
        imagepng($img, $out);
        imagedestroy($img);
        return $out;
    }

    private function convertPdfFirstPageToImage(string $pdfPath, string $workDir): string {
        $ppmBase = $workDir . '/pdf_page';
        $cmd = 'pdftoppm -png -f 1 -singlefile ' . escapeshellarg($pdfPath) . ' ' . escapeshellarg($ppmBase) . ' 2>&1';
        exec($cmd, $output, $code);
        $png = $ppmBase . '.png';
        if ($code !== 0 || !file_exists($png)) {
            throw new RuntimeException('PDF conversion failed. Install poppler (pdftoppm).');
        }
        return $png;
    }

    private function extractRows(string $text): array {
        $rows = [];
        $lines = preg_split('/\R+/', $text) ?: [];
        foreach ($lines as $line) {
            $line = trim(preg_replace('/\s+/', ' ', (string)$line));
            if ($line === '' || preg_match('/^(article|page|ledger|actual|surplus|deficiency|remarks)/i', $line)) {
                continue;
            }
            if (!preg_match('/\d/', $line)) {
                continue;
            }

            $parts = preg_split('/\s{2,}|\t/', $line);
            if (!$parts || count($parts) < 3) {
                continue;
            }

            $numbers = [];
            preg_match_all('/\b\d+\b/', $line, $numbers);
            $nums = $numbers[0] ?? [];
            $item = trim((string)preg_replace('/\b\d+\b/', '', $parts[0]));
            if ($item === '') {
                continue;
            }

            $rows[] = [
                'item_name' => $this->cleanItemName($item),
                'section_page' => $this->extractPageRef($line),
                'ledger_balance' => isset($nums[0]) ? (int)$nums[0] : 0,
                'actual_balance' => isset($nums[1]) ? (int)$nums[1] : 0,
                'surplus' => isset($nums[2]) ? (int)$nums[2] : 0,
                'deficiency' => isset($nums[3]) ? (int)$nums[3] : 0,
                'remarks' => $parts[count($parts) - 1] ?? '',
                'confidence' => 0
            ];
        }
        return $rows;
    }

    private function enrichRows(array $rows): array {
        foreach ($rows as &$row) {
            $row['category_name'] = $this->suggestCategory($row['item_name']);
            $row['suggested_status'] = ($row['deficiency'] > 0) ? 'missing' : (($row['surplus'] > 0) ? 'surplus' : 'active');
            if ($row['actual_balance'] <= 0 && $row['ledger_balance'] > 0) {
                $row['suggested_status'] = 'missing';
            }
        }
        unset($row);
        return $rows;
    }

    private function detectDuplicate(array $row): array {
        $asset = $this->db->fetchOne(
            "SELECT id FROM assets WHERE is_active = 1 AND (item_name = ? OR (section_page_number IS NOT NULL AND section_page_number = ?)) LIMIT 1",
            [$row['item_name'], $row['section_page']]
        );
        if ($asset) {
            return ['is_duplicate' => true, 'reason' => 'Possible existing asset match'];
        }
        return ['is_duplicate' => false, 'reason' => null];
    }

    private function resolveCategoryId(string $categoryName, int $userId): int {
        $existing = $this->db->fetchOne("SELECT id FROM categories WHERE name = ? LIMIT 1", [$categoryName]);
        if ($existing) {
            return (int)$existing['id'];
        }
        return (int)$this->db->insert('categories', [
            'name' => $categoryName,
            'description' => 'Auto-created from OCR import',
            'is_active' => 1,
            'created_by' => $userId
        ]);
    }

    private function mergeRow(array $dbRow, array $override): array {
        $result = $dbRow;
        foreach (['item_name','section_page','ledger_balance','actual_balance','surplus','deficiency','remarks','category_name','suggested_status'] as $k) {
            if (isset($override[$k])) {
                $result[$k] = $override[$k];
            }
        }
        $result['skip'] = !empty($override['skip']);
        return $result;
    }

    private function suggestCategory(string $name): string {
        $n = strtolower($name);
        $map = [
            'Networking Devices' => ['router', 'switch', 'firewall', 'access point', 'cisco', 'modem', 'network'],
            'Computers' => ['laptop', 'desktop', 'computer', 'dell', 'hp', 'server', 'workstation'],
            'Furniture' => ['chair', 'table', 'desk', 'white board', 'cabinet', 'rack'],
            'Office Equipment' => ['printer', 'scanner', 'copier', 'projector'],
            'Electronics' => ['ups', 'speaker', 'audio', 'mic', 'monitor', 'keyboard', 'mouse'],
            'Lab Equipment' => ['lab', 'oscilloscope', 'toolkit', 'tester', 'meter']
        ];
        foreach ($map as $category => $keywords) {
            foreach ($keywords as $k) {
                if (strpos($n, $k) !== false) {
                    return $category;
                }
            }
        }
        return 'Office Equipment';
    }

    private function extractPageRef(string $line): string {
        if (preg_match('/(?:page|pg|p)\s*[:\-]?\s*(\d+)/i', $line, $m)) {
            return 'P-' . $m[1];
        }
        if (preg_match('/\b\d{1,3}\b/', $line, $m)) {
            return 'P-' . $m[0];
        }
        return '';
    }

    private function cleanItemName(string $name): string {
        $name = preg_replace('/[^A-Za-z0-9\-\s\/\(\)\.]/', '', $name) ?? '';
        return trim(preg_replace('/\s+/', ' ', $name) ?? '');
    }

    private function calculateConfidence(string $tsvPath): float {
        if (!file_exists($tsvPath)) {
            return 0.0;
        }
        $lines = file($tsvPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        $sum = 0.0;
        $count = 0;
        foreach ($lines as $i => $line) {
            if ($i === 0) {
                continue;
            }
            $cols = explode("\t", $line);
            if (count($cols) < 11) {
                continue;
            }
            $conf = (float)$cols[10];
            $txt = trim((string)($cols[11] ?? ''));
            if ($txt === '' || $conf < 0) {
                continue;
            }
            $sum += $conf;
            $count++;
        }
        return $count > 0 ? round($sum / $count, 2) : 0.0;
    }

    private function assertTesseract(): void {
        $cmd = escapeshellcmd(TESSERACT_BIN) . ' --version 2>&1';
        exec($cmd, $out, $code);
        if ($code !== 0) {
            throw new RuntimeException('Tesseract not available. Install Tesseract OCR and set TESSERACT_BIN in config.');
        }
    }

    private function logStage(int $importId, string $stage, string $message, array $payload): void {
        $this->db->insert('ocr_logs', [
            'survey_import_id' => $importId,
            'stage' => $stage,
            'message' => $message,
            'payload_json' => json_encode($payload)
        ]);
    }
}
