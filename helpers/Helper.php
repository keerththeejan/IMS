<?php
/**
 * Helper Functions
 */
class Helper {
    /**
     * Sanitize input
     */
    public static function sanitize($input) {
        if (is_array($input)) {
            return array_map([self::class, 'sanitize'], $input);
        }
        return htmlspecialchars(strip_tags($input), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Validate email
     */
    public static function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Format currency
     */
    public static function formatCurrency($amount) {
        return CURRENCY_SYMBOL . ' ' . number_format($amount, 2);
    }

    /**
     * Format date
     */
    public static function formatDate($date, $format = DATE_FORMAT) {
        if (empty($date) || $date === '0000-00-00') {
            return '-';
        }
        try {
            return date($format, strtotime($date));
        } catch (Exception $e) {
            return $date;
        }
    }

    /**
     * Time ago
     */
    public static function timeAgo($date) {
        $timestamp = strtotime($date);
        $now = time();
        $diff = $now - $timestamp;

        if ($diff < 60) return $diff . ' seconds ago';
        if ($diff < 3600) return floor($diff / 60) . ' minutes ago';
        if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
        if ($diff < 2592000) return floor($diff / 86400) . ' days ago';
        if ($diff < 31536000) return floor($diff / 2592000) . ' months ago';
        return floor($diff / 31536000) . ' years ago';
    }

    /**
     * Generate unique ID
     */
    public static function generateAssetId($prefix = 'ASSET-') {
        return $prefix . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4));
    }

    /**
     * Generate QR code ID
     */
    public static function generateQRCodeId() {
        return QR_PREFIX . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
    }

    /**
     * Upload file
     */
    public static function uploadFile($file, $uploadDir, $allowedTypes = []) {
        try {
            if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
                return ['success' => false, 'message' => 'No file uploaded'];
            }

            if ($file['size'] > MAX_UPLOAD_SIZE) {
                return ['success' => false, 'message' => 'File size exceeds limit'];
            }

            $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($fileInfo, $file['tmp_name']);
            finfo_close($fileInfo);

            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);

            if (!empty($allowedTypes) && !in_array($ext, $allowedTypes)) {
                return ['success' => false, 'message' => 'File type not allowed'];
            }

            $fileName = time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $uploadPath = $uploadDir . $fileName;

            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                return ['success' => true, 'filename' => $fileName, 'path' => $uploadPath];
            } else {
                return ['success' => false, 'message' => 'Failed to upload file'];
            }

        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Upload error: ' . $e->getMessage()];
        }
    }

    /**
     * Generate random string
     */
    public static function generateRandomString($length = 32) {
        return bin2hex(random_bytes($length / 2));
    }

    /**
     * Validate file size
     */
    public static function validateFileSize($fileSize, $maxSize = MAX_UPLOAD_SIZE) {
        return $fileSize <= $maxSize;
    }

    /**
     * Get IP address
     */
    public static function getIPAddress() {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
        } else {
            $ip = $_SERVER['REMOTE_ADDR'];
        }
        return trim($ip);
    }

    /**
     * Convert array to JSON
     */
    public static function toJSON($data) {
        return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Parse JSON
     */
    public static function parseJSON($json) {
        return json_decode($json, true);
    }

    /**
     * Create pagination
     */
    public static function createPagination($totalItems, $currentPage = 1, $itemsPerPage = ITEMS_PER_PAGE) {
        $totalPages = ceil($totalItems / $itemsPerPage);
        $offset = ($currentPage - 1) * $itemsPerPage;

        return [
            'total' => $totalItems,
            'current_page' => max(1, min($currentPage, $totalPages)),
            'total_pages' => $totalPages,
            'items_per_page' => $itemsPerPage,
            'offset' => $offset,
            'has_previous' => $currentPage > 1,
            'has_next' => $currentPage < $totalPages
        ];
    }

    /**
     * HMAC token for public /track/{id}/{token} asset pages (QR deep link).
     */
    public static function trackingSign(int $assetPk, string $assetLogicalId): string {
        return hash_hmac('sha256', $assetPk . '|' . $assetLogicalId, TRACKING_HMAC_SECRET);
    }

    public static function trackingVerify(int $assetPk, string $assetLogicalId, string $token): bool {
        $token = strtolower(trim($token));
        if (strlen($token) < 32) {
            return false;
        }
        $expected = self::trackingSign($assetPk, $assetLogicalId);
        return hash_equals($expected, $token);
    }
}

/**
 * Logger Class
 */
class Logger {
    private static $logDir = LOGS_PATH;

    public static function log($message, $level = 'INFO', $context = []) {
        if (!is_dir(self::$logDir)) {
            mkdir(self::$logDir, 0755, true);
        }

        $logFile = self::$logDir . date('Y-m-d') . '.log';
        $timestamp = date('Y-m-d H:i:s');
        $contextStr = !empty($context) ? ' | Context: ' . json_encode($context) : '';
        $logMessage = "[$timestamp] [$level] $message$contextStr\n";

        error_log($logMessage, 3, $logFile);
    }

    public static function info($message, $context = []) {
        self::log($message, 'INFO', $context);
    }

    public static function warning($message, $context = []) {
        self::log($message, 'WARNING', $context);
    }

    public static function error($message, $context = []) {
        self::log($message, 'ERROR', $context);
    }

    public static function debug($message, $context = []) {
        if (APP_ENV === 'development') {
            self::log($message, 'DEBUG', $context);
        }
    }
}

/**
 * Encryption Class
 */
class Encryption {
    /**
     * Encrypt data
     */
    public static function encrypt($data) {
        $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length(ENCRYPTION_CIPHER));
        $encrypted = openssl_encrypt($data, ENCRYPTION_CIPHER, ENCRYPTION_KEY, 0, $iv);
        return base64_encode($iv . $encrypted);
    }

    /**
     * Decrypt data
     */
    public static function decrypt($data) {
        $data = base64_decode($data);
        $iv_length = openssl_cipher_iv_length(ENCRYPTION_CIPHER);
        $iv = substr($data, 0, $iv_length);
        $encrypted = substr($data, $iv_length);
        return openssl_decrypt($encrypted, ENCRYPTION_CIPHER, ENCRYPTION_KEY, 0, $iv);
    }
}
