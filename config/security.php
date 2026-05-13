<?php
/**
 * SLGTI Smart Inventory Management System
 * Security Functions
 * 
 * @version 1.0.0
 */

defined('BASEPATH') OR exit('No direct script access allowed');

class Security {
    
    /**
     * Generate CSRF token
     */
    public static function generateCSRFToken() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(CSRF_TOKEN_LENGTH));
            $_SESSION['csrf_token_time'] = time();
        }
        return $_SESSION['csrf_token'];
    }
    
    /**
     * Validate CSRF token
     */
    public static function validateCSRFToken($token) {
        if (!isset($_SESSION['csrf_token']) || !isset($_SESSION['csrf_token_time'])) {
            return false;
        }
        
        // Token expires after 1 hour
        if (time() - $_SESSION['csrf_token_time'] > 3600) {
            unset($_SESSION['csrf_token']);
            unset($_SESSION['csrf_token_time']);
            return false;
        }
        
        return hash_equals($_SESSION['csrf_token'], $token);
    }
    
    /**
     * Sanitize input data
     */
    public static function sanitizeInput($data) {
        if (is_array($data)) {
            return array_map([self::class, 'sanitizeInput'], $data);
        }
        return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * Validate email
     */
    public static function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL);
    }
    
    /**
     * Hash password
     */
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }
    
    /**
     * Verify password
     */
    public static function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
    
    /**
     * Generate random token
     */
    public static function generateToken($length = 32) {
        return bin2hex(random_bytes($length));
    }
    
    /**
     * Check if user is logged in
     */
    public static function isLoggedIn() {
        return isset($_SESSION['user_id']) && isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }
    
    /**
     * Check if session is expired
     */
    public static function isSessionExpired() {
        if (!isset($_SESSION['last_activity'])) {
            return true;
        }
        return (time() - $_SESSION['last_activity']) > SESSION_TIMEOUT;
    }
    
    /**
     * Refresh session
     */
    public static function refreshSession() {
        $_SESSION['last_activity'] = time();
        session_regenerate_id(true);
    }
    
    /**
     * Check user permission
     */
    public static function hasPermission($permission) {
        if (!self::isLoggedIn()) {
            return false;
        }
        
        $role = $_SESSION['role'] ?? 'viewer';
        
        // Super admin has all permissions
        if ($role === 'super_admin') {
            return true;
        }
        
        $permissions = $GLOBALS['PERMISSIONS'][$role] ?? [];
        return in_array($permission, $permissions) || in_array('*', $permissions);
    }
    
    /**
     * Require login
     */
    public static function requireLogin() {
        if (!self::isLoggedIn()) {
            header('Location: ' . BASE_URL . 'modules/auth/login.php');
            exit();
        }
        
        if (self::isSessionExpired()) {
            self::logout();
            header('Location: ' . BASE_URL . 'modules/auth/login.php?expired=1');
            exit();
        }
        
        self::refreshSession();
    }
    
    /**
     * Require permission
     */
    public static function requirePermission($permission) {
        self::requireLogin();
        
        if (!self::hasPermission($permission)) {
            header('Location: ' . BASE_URL . 'modules/dashboard/index.php?error=no_permission');
            exit();
        }
    }
    
    /**
     * Logout user
     */
    public static function logout() {
        $_SESSION = [];
        
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 42000, '/');
        }
        
        session_destroy();
    }
    
    /**
     * Log login attempt
     */
    public static function logLoginAttempt($username, $success, $ip = null) {
        $ip = $ip ?? $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        
        $logMessage = sprintf(
            "[%s] Login attempt - Username: %s, Success: %s, IP: %s, User Agent: %s\n",
            date('Y-m-d H:i:s'),
            $username,
            $success ? 'YES' : 'NO',
            $ip,
            $userAgent
        );
        
        file_put_contents(LOGS_PATH . 'auth.log', $logMessage, FILE_APPEND);
    }
    
    /**
     * Check if IP is locked
     */
    public static function isIPLocked($ip) {
        $lockFile = LOGS_PATH . 'ip_lock_' . md5($ip) . '.json';
        
        if (!file_exists($lockFile)) {
            return false;
        }
        
        $lockData = json_decode(file_get_contents($lockFile), true);
        
        if (time() > $lockData['expires']) {
            unlink($lockFile);
            return false;
        }
        
        return true;
    }
    
    /**
     * Lock IP for too many failed attempts
     */
    public static function lockIP($ip) {
        $lockFile = LOGS_PATH . 'ip_lock_' . md5($ip) . '.json';
        $lockData = [
            'ip' => $ip,
            'locked_at' => time(),
            'expires' => time() + LOCKOUT_DURATION
        ];
        
        file_put_contents($lockFile, json_encode($lockData));
    }
    
    /**
     * Prevent SQL Injection (already using PDO prepared statements)
     * This is an additional layer for any raw queries
     */
    public static function escapeString($string) {
        return addslashes($string);
    }
    
    /**
     * Validate file upload
     */
    public static function validateFileUpload($file, $allowedTypes = null) {
        if ($allowedTypes === null) {
            $allowedTypes = ALLOWED_IMAGE_TYPES;
        }
        
        // Check if file was uploaded
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return ['success' => false, 'message' => 'No file uploaded'];
        }
        
        // Check file size
        if ($file['size'] > MAX_UPLOAD_SIZE) {
            return ['success' => false, 'message' => 'File size exceeds maximum limit'];
        }
        
        // Check file type
        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($fileExt, $allowedTypes)) {
            return ['success' => false, 'message' => 'Invalid file type'];
        }
        
        // Check MIME type
        $allowedMimes = [
            'jpeg' => 'image/jpeg',
            'jpg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'pdf' => 'application/pdf'
        ];
        
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($mimeType, array_values($allowedMimes))) {
            return ['success' => false, 'message' => 'Invalid MIME type'];
        }
        
        return ['success' => true, 'message' => 'File is valid'];
    }
    
    /**
     * Generate secure filename
     */
    public static function generateSecureFilename($originalName) {
        $ext = pathinfo($originalName, PATHINFO_EXTENSION);
        $basename = pathinfo($originalName, PATHINFO_FILENAME);
        $basename = preg_replace('/[^a-zA-Z0-9]/', '_', $basename);
        return $basename . '_' . time() . '_' . self::generateToken(8) . '.' . $ext;
    }
    
    /**
     * XSS Protection for output
     */
    public static function escapeOutput($string) {
        return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * JSON Response
     */
    public static function jsonResponse($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit();
    }
}
