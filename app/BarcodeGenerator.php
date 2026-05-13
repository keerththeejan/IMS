<?php
/**
 * Server-side barcode PNG generation (QuickChart — no API key for basic use).
 */

class BarcodeGenerator
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Ensure barcode_value on asset matches asset_id if empty, generate PNG, store barcode_labels row.
     */
    public function ensureForAsset(int $assetPk): array
    {
        $asset = $this->db->fetchOne(
            "SELECT id, asset_id, COALESCE(NULLIF(TRIM(barcode_value), ''), asset_id) AS bc FROM assets WHERE id = ? AND is_active = 1",
            [$assetPk]
        );
        if (!$asset) {
            return ['success' => false, 'message' => 'Asset not found'];
        }
        $value = (string)$asset['bc'];
        $this->db->update('assets', ['barcode_value' => $value], 'id = ?', [$assetPk]);

        $relPath = $this->generatePngToDisk($value, $assetPk);
        if (!$relPath) {
            return ['success' => false, 'message' => 'Failed to generate barcode image'];
        }

        try {
            $this->db->insert('barcode_labels', [
                'asset_id' => $assetPk,
                'symbology' => 'CODE128',
                'barcode_value' => $value,
                'image_path' => $relPath,
                'created_by' => Session::getUser()['id'] ?? null,
            ]);
        } catch (Throwable $e) {
            Logger::error('barcode_labels insert skipped', ['error' => $e->getMessage()]);
        }

        return ['success' => true, 'path' => $relPath, 'value' => $value];
    }

    /**
     * @return string|null path relative to BASE_PATH (forward slashes)
     */
    public function generatePngToDisk(string $value, int $assetPk): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        $dir = BASE_PATH . '/uploads/barcodes/' . date('Y/m') . '/';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $file = 'bc_' . $assetPk . '_' . substr(md5($value), 0, 8) . '.png';
        $full = $dir . $file;

        $encoded = rawurlencode($value);
        $url = 'https://quickchart.io/barcode?type=code128&text=' . $encoded . '&width=2&height=80&format=png';

        $ctx = stream_context_create(['http' => ['timeout' => 15]]);
        $bin = @file_get_contents($url, false, $ctx);
        if ($bin === false || strlen($bin) < 50) {
            return $this->fallbackBarcodePng($full, $value);
        }

        file_put_contents($full, $bin);
        return str_replace('\\', '/', str_replace(BASE_PATH, '', $full));
    }

    private function fallbackBarcodePng(string $fullPath, string $value): ?string
    {
        if (!function_exists('imagecreatetruecolor')) {
            return null;
        }
        $im = imagecreatetruecolor(320, 100);
        $w = imagecolorallocate($im, 255, 255, 255);
        $b = imagecolorallocate($im, 30, 30, 30);
        imagefilledrectangle($im, 0, 0, 320, 100, $w);
        imagestring($im, 3, 8, 40, substr($value, 0, 28), $b);
        imagepng($im, $fullPath);
        imagedestroy($im);
        return str_replace('\\', '/', str_replace(BASE_PATH, '', $fullPath));
    }

    public function getLatestImagePath(int $assetPk): ?string
    {
        $row = $this->db->fetchOne(
            'SELECT image_path FROM barcode_labels WHERE asset_id = ? ORDER BY id DESC LIMIT 1',
            [$assetPk]
        );
        return $row['image_path'] ?? null;
    }
}
