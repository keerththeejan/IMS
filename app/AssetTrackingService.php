<?php
/**
 * Asset tracking: QR payload, scan resolution, unified scan logging.
 */

class AssetTrackingService
{
    private $db;
    private $qr;

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->qr = new QRCodeGenerator();
    }

    /**
     * Multi-line payload encoded inside the QR image (URL + human-readable block).
     */
    public function buildQrImagePayload(int $assetPk, string $qrToken): string
    {
        $row = $this->loadAssetForPayload($assetPk);
        if (!$row) {
            return $qrToken;
        }

        $url = $this->buildPublicTrackUrl((int)$row['id'], (string)$row['asset_id']);
        $room = $row['room_name'] ?? '';
        $serial = $row['serial_number'] ?? '';
        $qty = (int)($row['quantity'] ?? 1);

        $lines = [
            $url,
            '--------------------------------',
            'Asset ID: ' . ($row['asset_id'] ?? ''),
            'Item: ' . ($row['item_name'] ?? ''),
            'Room: ' . ($room !== '' ? $room : '—'),
            'Serial: ' . ($serial !== '' && $serial !== null ? $serial : '—'),
            'Qty: ' . $qty,
            '--------------------------------',
            'Scan: ' . $qrToken,
        ];

        return implode("\n", $lines);
    }

    public function buildPublicTrackUrl(int $assetPk, string $assetLogicalId): string
    {
        $sig = Helper::trackingSign($assetPk, $assetLogicalId);
        return rtrim(BASE_URL, '/') . '/track/' . $assetPk . '/' . $sig;
    }

    /**
     * Resolve scanned raw string / barcode to asset primary key.
     *
     * @return array{asset_pk:int, match:string}|null
     */
    public function resolveScanRaw(string $raw): ?array
    {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }

        // Direct URL from our QR (opens in browser)
        if (preg_match('#/track/(\d+)/([a-fA-F0-9]{32,64})\b#', $raw, $m)) {
            $pk = (int)$m[1];
            $token = $m[2];
            $asset = $this->db->fetchOne(
                'SELECT id, asset_id FROM assets WHERE id = ? AND is_active = 1',
                [$pk]
            );
            if ($asset && Helper::trackingVerify($pk, (string)$asset['asset_id'], $token)) {
                return ['asset_pk' => $pk, 'match' => 'url'];
            }
        }

        // In-app scanner result link
        if (preg_match('#/scanner/result/(\d+)\b#', $raw, $m)) {
            $pk = (int)$m[1];
            if ($this->assetExists($pk)) {
                return ['asset_pk' => $pk, 'match' => 'url'];
            }
        }

        if (preg_match('#/assets/view/(\d+)\b#', $raw, $m)) {
            $pk = (int)$m[1];
            if ($this->assetExists($pk)) {
                return ['asset_pk' => $pk, 'match' => 'url'];
            }
        }

        // Multiline: Asset ID: xxx
        if (preg_match('/Asset\s*ID:\s*([^\r\n]+)/i', $raw, $m)) {
            $tag = trim($m[1]);
            $pk = $this->findByAssetTag($tag);
            if ($pk) {
                return ['asset_pk' => $pk, 'match' => 'payload'];
            }
        }

        // Single-line token (legacy QR value)
        $line = preg_split('/\r\n|\r|\n/', $raw)[0] ?? $raw;
        $line = trim((string)$line);

        $row = $this->db->fetchOne(
            'SELECT a.id FROM assets a
             INNER JOIN qr_codes qc ON qc.asset_id = a.id
             WHERE a.is_active = 1 AND qc.qr_code_value = ?',
            [$line]
        );
        if ($row) {
            return ['asset_pk' => (int)$row['id'], 'match' => 'qr'];
        }

        $row = $this->db->fetchOne(
            'SELECT id FROM assets WHERE is_active = 1 AND asset_id = ?',
            [$line]
        );
        if ($row) {
            return ['asset_pk' => (int)$row['id'], 'match' => 'barcode'];
        }

        $row = $this->db->fetchOne(
            'SELECT id FROM assets WHERE is_active = 1 AND barcode_value = ?',
            [$line]
        );
        if ($row) {
            return ['asset_pk' => (int)$row['id'], 'match' => 'barcode'];
        }

        $row = $this->db->fetchOne(
            'SELECT id FROM assets WHERE is_active = 1 AND qr_code_id = ?',
            [$line]
        );
        if ($row) {
            return ['asset_pk' => (int)$row['id'], 'match' => 'qr'];
        }

        return null;
    }

    /**
     * @return array{success:bool, message?:string, data?:array}
     */
    public function resolveAndLog(string $raw, string $scanType, ?string $deviceType = 'web'): array
    {
        $resolved = $this->resolveScanRaw($raw);
        if (!$resolved) {
            return ['success' => false, 'message' => 'No matching asset found'];
        }

        $asset = $this->getAssetDetailForDisplay($resolved['asset_pk']);
        if (!$asset) {
            return ['success' => false, 'message' => 'Asset not found or inactive'];
        }

        $this->logScan(
            $resolved['asset_pk'],
            $resolved['match'] === 'barcode' ? 'barcode' : ($resolved['match'] === 'url' ? 'url' : ($resolved['match'] === 'payload' ? 'qr' : 'qr')),
            $raw,
            $deviceType
        );

        $qc = $this->db->fetchOne('SELECT id FROM qr_codes WHERE asset_id = ?', [$resolved['asset_pk']]);
        if ($qc) {
            $this->qr->recordScan((int)$qc['id'], $resolved['asset_pk']);
        }

        return [
            'success' => true,
            'message' => 'Asset resolved',
            'data' => [
                'asset' => $asset,
                'redirect' => rtrim(BASE_URL, '/') . '/scanner/result/' . $resolved['asset_pk'],
            ],
        ];
    }

    public function logScan(int $assetPk, string $scanType, ?string $rawInput, ?string $deviceType): void
    {
        $uid = Session::isLoggedIn() ? (Session::getUser()['id'] ?? null) : null;
        try {
            $this->db->insert('scan_logs', [
                'asset_id' => $assetPk,
                'scan_type' => $scanType,
                'scanned_by' => $uid,
                'device_type' => $deviceType ? substr($deviceType, 0, 50) : null,
                'ip_address' => substr(Helper::getIPAddress(), 0, 45),
                'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? substr((string)$_SERVER['HTTP_USER_AGENT'], 0, 512) : null,
                'raw_input' => $rawInput !== null ? substr($rawInput, 0, 2000) : null,
                'scanned_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (Throwable $e) {
            Logger::error('scan_logs insert failed', ['error' => $e->getMessage()]);
        }
    }

    public function getAssetDetailForDisplay(int $assetPk): ?array
    {
        return $this->db->fetchOne(
            'SELECT a.*, c.name AS category_name, r.name AS room_name, s.name AS supplier_name,
                    qc.qr_code_value, qc.qr_image_path
             FROM assets a
             LEFT JOIN categories c ON a.category_id = c.id
             LEFT JOIN rooms r ON a.room_id = r.id
             LEFT JOIN suppliers s ON a.supplier_id = s.id
             LEFT JOIN qr_codes qc ON qc.asset_id = a.id
             WHERE a.id = ? AND a.is_active = 1',
            [$assetPk]
        ) ?: null;
    }

    public function getScanAnalyticsSummary(): array
    {
        try {
            $today = date('Y-m-d');
            $scansToday = (int)$this->db->fetchColumn(
                'SELECT COUNT(*) FROM scan_logs WHERE DATE(scanned_at) = ?',
                [$today]
            );
            $top = $this->db->fetchAll(
                'SELECT a.id AS asset_pk, a.asset_id, a.item_name, COUNT(sl.id) AS scan_count
                 FROM scan_logs sl
                 INNER JOIN assets a ON a.id = sl.asset_id
                 WHERE a.is_active = 1
                 GROUP BY a.id, a.asset_id, a.item_name
                 ORDER BY scan_count DESC
                 LIMIT 10'
            );
            $byType = $this->db->fetchAll(
                'SELECT scan_type, COUNT(*) AS c FROM scan_logs GROUP BY scan_type'
            );
            return [
                'scans_today' => $scansToday,
                'top_assets' => $top,
                'by_type' => $byType,
            ];
        } catch (Throwable $e) {
            Logger::error('scan analytics failed', ['error' => $e->getMessage()]);
            return [
                'scans_today' => 0,
                'top_assets' => [],
                'by_type' => [],
            ];
        }
    }

    public function getWarrantySoon(int $withinDays = 30): array
    {
        try {
            $d = date('Y-m-d', strtotime('+' . $withinDays . ' days'));
            return $this->db->fetchAll(
                'SELECT id, asset_id, item_name, warranty_date
                 FROM assets
                 WHERE is_active = 1 AND warranty_date IS NOT NULL AND warranty_date != \'0000-00-00\'
                   AND warranty_date <= ?
                 ORDER BY warranty_date ASC
                 LIMIT 25',
                [$d]
            );
        } catch (Throwable $e) {
            return [];
        }
    }

    private function loadAssetForPayload(int $assetPk): ?array
    {
        return $this->db->fetchOne(
            'SELECT a.id, a.asset_id, a.item_name, a.serial_number, a.quantity, r.name AS room_name
             FROM assets a
             LEFT JOIN rooms r ON a.room_id = r.id
             WHERE a.id = ? AND a.is_active = 1',
            [$assetPk]
        ) ?: null;
    }

    private function findByAssetTag(string $tag): ?int
    {
        $row = $this->db->fetchOne(
            'SELECT id FROM assets WHERE is_active = 1 AND asset_id = ?',
            [trim($tag)]
        );
        return $row ? (int)$row['id'] : null;
    }

    private function assetExists(int $pk): bool
    {
        $row = $this->db->fetchOne('SELECT 1 FROM assets WHERE id = ? AND is_active = 1', [$pk]);
        return (bool)$row;
    }
}
