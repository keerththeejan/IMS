<?php
/**
 * QR Code Generator Class
 * Generates QR codes for assets
 */

class QRCodeGenerator {
    private $db;
    private $size = QR_SIZE;
    private $errorCorrection = QR_ERROR_CORRECTION;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Generate QR code for asset
     */
    public function generateForAsset($assetId, $itemName = '') {
        try {
            // Check if QR already exists
            $existing = $this->db->fetchOne(
                "SELECT id, qr_code_value, qr_image_path FROM qr_codes WHERE asset_id = ?",
                [$assetId]
            );

            if ($existing) {
                return [
                    'success' => true,
                    'message' => 'QR code already exists',
                    'qr_code_id' => $existing['id'],
                    'qr_value' => $existing['qr_code_value'],
                    'qr_image' => $existing['qr_image_path']
                ];
            }

            // Generate unique QR code value (DB token; image encodes rich payload + signed URL)
            $qrValue = Helper::generateQRCodeId();

            $tracking = new AssetTrackingService();
            $payload = $tracking->buildQrImagePayload((int)$assetId, $qrValue);

            $qrImagePath = $this->createQRImage($payload, $itemName);

            // Save to database
            $qrCodeId = $this->db->insert('qr_codes', [
                'asset_id' => $assetId,
                'qr_code_value' => $qrValue,
                'qr_image_path' => $qrImagePath,
                'created_by' => Session::getUser()['id'] ?? 1
            ]);

            // Update asset with QR code ID
            $this->db->update('assets', ['qr_code_id' => $qrValue], 'id = ?', [$assetId]);

            return [
                'success' => true,
                'message' => 'QR code generated successfully',
                'qr_code_id' => $qrCodeId,
                'qr_value' => $qrValue,
                'qr_image' => $qrImagePath
            ];

        } catch (Exception $e) {
            Logger::error('QR code generation failed', ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => 'Failed to generate QR code'];
        }
    }

    /**
     * Generate bulk QR codes
     */
    public function generateBulk($assetIds) {
        $results = [];
        $this->db->beginTransaction();

        try {
            foreach ($assetIds as $assetId) {
                $result = $this->generateForAsset($assetId);
                $results[] = $result;
            }
            $this->db->commit();

            return [
                'success' => true,
                'message' => 'Bulk QR codes generated successfully',
                'results' => $results
            ];

        } catch (Exception $e) {
            $this->db->rollBack();
            return ['success' => false, 'message' => 'Bulk generation failed: ' . $e->getMessage()];
        }
    }

    /**
     * Rebuild QR PNG with latest asset fields (same qr_code_value).
     */
    public function regeneratePayloadImage(int $assetPk): array
    {
        $row = $this->db->fetchOne(
            'SELECT id, qr_code_value FROM qr_codes WHERE asset_id = ?',
            [$assetPk]
        );
        if (!$row) {
            return ['success' => false, 'message' => 'No QR row for asset'];
        }
        $tracking = new AssetTrackingService();
        $payload = $tracking->buildQrImagePayload($assetPk, (string)$row['qr_code_value']);
        $path = $this->createQRImage($payload, '');
        $this->db->update('qr_codes', ['qr_image_path' => $path], 'id = ?', [(int)$row['id']]);
        return ['success' => true, 'path' => $path];
    }

    /**
     * Create QR image (PNG). $encodedData is full QR content (URL + text block).
     */
    private function createQRImage($encodedData, $itemName = '') {
        try {
            // Create QR code using inline generation
            $qrImagePath = QRCODES_PATH . date('Y/m/d') . '/';

            if (!is_dir($qrImagePath)) {
                mkdir($qrImagePath, 0755, true);
            }

            $fileName = md5($encodedData . '|' . time()) . '.png';
            $fullPath = $qrImagePath . $fileName;

            $this->generateQRViaURL($encodedData, $fullPath);

            return str_replace('\\', '/', str_replace(BASE_PATH, '', $fullPath));

        } catch (Exception $e) {
            throw new Exception('Failed to create QR image: ' . $e->getMessage());
        }
    }

    /**
     * Generate QR code via external service (fallback)
     */
    private function generateQRViaURL($encodedData, $savePath) {
        try {
            $encodedValue = rawurlencode($encodedData);
            $size = min(1000, max(200, (int)QR_SIZE * 2));
            $ecc = strlen($encodedData) > 160 ? 'L' : (string)QR_ERROR_CORRECTION;
            $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=' . $size . 'x' . $size . '&ecc=' . rawurlencode($ecc) . '&data=' . $encodedValue;

            $ctx = stream_context_create(['http' => ['timeout' => 25]]);
            $imageData = @file_get_contents($qrUrl, false, $ctx);
            if ($imageData === false || strlen($imageData) < 50) {
                throw new Exception('Failed to fetch QR code from API');
            }

            file_put_contents($savePath, $imageData);

        } catch (Exception $e) {
            // Fallback: Create a simple placeholder
            $this->createPlaceholderQR($savePath, substr($encodedData, 0, 80));
        }
    }

    /**
     * Create placeholder QR (for offline development)
     */
    private function createPlaceholderQR($savePath, $qrValue) {
        $image = imagecreatetruecolor(200, 200);
        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 0, 0, 0);

        imagefilledrectangle($image, 0, 0, 200, 200, $white);
        imagestringup($image, 2, 50, 150, $qrValue, $black);

        imagepng($image, $savePath);
        imagedestroy($image);
    }

    /**
     * Record QR scan
     */
    public function recordScan($qrCodeId, $assetId) {
        try {
            $this->db->insert('qr_scan_history', [
                'qr_code_id' => $qrCodeId,
                'asset_id' => $assetId,
                'scanned_by' => Session::getUser()['id'] ?? null,
                'scan_timestamp' => date('Y-m-d H:i:s'),
                'location_scanned' => Helper::getIPAddress(),
                'device_info' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
            ]);

            // Update scan count
            $this->db->update('qr_codes', [
                'scanned_count' => $this->db->fetchOne(
                    "SELECT COUNT(*) as count FROM qr_scan_history WHERE qr_code_id = ?",
                    [$qrCodeId]
                )['count'],
                'last_scanned' => date('Y-m-d H:i:s')
            ], 'id = ?', [$qrCodeId]);

            return ['success' => true, 'message' => 'Scan recorded'];

        } catch (Exception $e) {
            Logger::error('Failed to record QR scan', ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => 'Failed to record scan'];
        }
    }

    /**
     * Get QR code details
     */
    public function getQRDetails($qrCodeId) {
        return $this->db->fetchOne(
            "SELECT qc.*, a.item_name, a.asset_id, a.serial_number, a.status, a.`condition`
            FROM qr_codes qc
            JOIN assets a ON qc.asset_id = a.id
            WHERE qc.id = ?",
            [$qrCodeId]
        );
    }

    /**
     * Get scan history
     */
    public function getScanHistory($qrCodeId, $limit = 50) {
        return $this->db->fetchAll(
            "SELECT qsh.*, u.first_name, u.last_name, u.username
            FROM qr_scan_history qsh
            LEFT JOIN users u ON qsh.scanned_by = u.id
            WHERE qsh.qr_code_id = ?
            ORDER BY qsh.scan_timestamp DESC
            LIMIT ?",
            [$qrCodeId, $limit]
        );
    }

    /**
     * Generate printable QR sticker
     */
    public function generateSticker($assetId) {
        $asset = $this->db->fetchOne(
            "SELECT a.*, qc.qr_image_path, d.name as department
            FROM assets a
            LEFT JOIN qr_codes qc ON a.id = qc.asset_id
            LEFT JOIN departments d ON a.department = d.name
            WHERE a.id = ?",
            [$assetId]
        );

        if (!$asset) {
            return null;
        }

        $img = $asset['qr_image_path'] ?? '';
        $imgUrl = $img !== '' ? (BASE_URL . ltrim(str_replace('\\', '/', $img), '/')) : '';

        $html = '
        <div style="width: 100mm; height: 100mm; border: 1px solid #ccc; padding: 5mm; text-align: center;">
            ' . ($imgUrl !== '' ? '<img src="' . htmlspecialchars($imgUrl) . '" style="width: 60mm; height: 60mm;">' : '') . '
            <p style="font-size: 8pt; margin: 2mm 0;"><strong>' . htmlspecialchars((string)$asset['item_name']) . '</strong></p>
            <p style="font-size: 7pt; margin: 1mm 0;">ID: ' . htmlspecialchars((string)$asset['asset_id']) . '</p>
            <p style="font-size: 7pt; margin: 1mm 0;">' . htmlspecialchars((string)($asset['department'] ?? '')) . '</p>
            <p style="font-size: 6pt; margin: 1mm 0;">Serial: ' . htmlspecialchars((string)($asset['serial_number'] ?? 'N/A')) . '</p>
        </div>';

        return $html;
    }
}
