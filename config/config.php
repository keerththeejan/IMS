<?php
/**
 * SLGTI Smart Inventory Management System
 * Configuration File
 */

// =====================================================
// DATABASE CONFIGURATION
// =====================================================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '1234');
define('DB_NAME', 'slgti_ims');
define('DB_CHARSET', 'utf8mb4');

// =====================================================
// APPLICATION CONFIGURATION
// =====================================================
define('APP_NAME', 'SLGTI Smart Inventory Management System');
define('APP_VERSION', '1.0.0');
define('APP_ENV', 'production'); // development or production

// =====================================================
// PATH CONFIGURATION
// =====================================================
define('BASE_URL', 'http://localhost/ict/');
define('BASE_PATH', dirname(dirname(__FILE__)));
define('UPLOADS_PATH', BASE_PATH . '/uploads/');
define('QRCODES_PATH', BASE_PATH . '/qrcodes/');
define('REPORTS_PATH', BASE_PATH . '/uploads/reports/');
define('LOGS_PATH', BASE_PATH . '/logs/');
define('SURVEY_IMPORTS_PATH', BASE_PATH . '/uploads/survey_imports/');

// =====================================================
// SECURITY CONFIGURATION
// =====================================================
define('SESSION_TIMEOUT', 3600); // 1 hour in seconds
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_DURATION', 900); // 15 minutes
define('PASSWORD_MIN_LENGTH', 8);
define('CSRF_TOKEN_LENGTH', 32);

// =====================================================
// ENCRYPTION CONFIGURATION
// =====================================================
define('ENCRYPTION_KEY', 'SLGTISecureKey2024!@#$%^&*()'); // Change in production
define('ENCRYPTION_CIPHER', 'AES-256-CBC');

// =====================================================
// QR CODE CONFIGURATION
// =====================================================
define('QR_PREFIX', 'SLGTI-');
define('QR_SIZE', 200);
define('QR_ERROR_CORRECTION', 'H'); // L, M, Q, H

// Signed public asset view URLs embedded in QR (change in production)
define('TRACKING_HMAC_SECRET', hash('sha256', ENCRYPTION_KEY . '|SLGTI-TRACKING-V1'));

// =====================================================
// FILE UPLOAD CONFIGURATION
// =====================================================
define('MAX_UPLOAD_SIZE', 5242880); // 5MB
define('ALLOWED_IMAGE_TYPES', ['jpeg', 'jpg', 'png', 'gif']);
define('ALLOWED_DOCUMENT_TYPES', ['pdf', 'doc', 'docx', 'xls', 'xlsx']);
define('ALLOWED_OCR_TYPES', ['jpg', 'jpeg', 'png', 'pdf']);

// OCR engine binary path (set to full path if not in PATH)
define('TESSERACT_BIN', 'tesseract');

// =====================================================
// EMAIL CONFIGURATION
// =====================================================
define('MAIL_FROM', 'noreply@slgti.lk');
define('MAIL_FROM_NAME', 'SLGTI Inventory System');
define('MAIL_HOST', 'smtp.gmail.com');
define('MAIL_PORT', 587);
define('MAIL_USER', 'your-email@gmail.com');
define('MAIL_PASSWORD', 'your-app-password');

// =====================================================
// PAGINATION CONFIGURATION
// =====================================================
define('ITEMS_PER_PAGE', 20);
define('ADMIN_ITEMS_PER_PAGE', 50);

// =====================================================
// SYSTEM SETTINGS
// =====================================================
define('CURRENCY', 'LKR');
define('CURRENCY_SYMBOL', '₨');
define('DATE_FORMAT', 'Y-m-d');
define('TIME_FORMAT', 'H:i:s');
define('DATETIME_FORMAT', 'Y-m-d H:i:s');

// =====================================================
// ROLE PERMISSIONS
// =====================================================
$GLOBALS['ROLES'] = [
    'super_admin' => 'Super Administrator',
    'admin' => 'Department Administrator',
    'officer' => 'Inventory Officer',
    'auditor' => 'Auditor',
    'viewer' => 'Staff Viewer'
];

$GLOBALS['PERMISSIONS'] = [
    'super_admin' => ['*'], // All permissions
    'admin' => [
        'dashboard.view', 'assets.create', 'assets.edit', 'assets.delete', 'assets.view',
        'categories.manage', 'locations.manage', 'users.manage', 'reports.generate',
        'survey.manage', 'movements.view'
    ],
    'officer' => [
        'dashboard.view', 'assets.create', 'assets.edit', 'assets.view',
        'qrcode.generate', 'qrcode.scan', 'movements.record', 'reports.view'
    ],
    'auditor' => [
        'dashboard.view', 'assets.view', 'survey.create', 'survey.verify',
        'reports.generate', 'audit.view'
    ],
    'viewer' => [
        'dashboard.view', 'assets.view', 'reports.view'
    ]
];

// =====================================================
// ASSET STATUS
// =====================================================
$GLOBALS['ASSET_STATUS'] = [
    'active' => 'Active',
    'in_use' => 'In Use',
    'damaged' => 'Damaged',
    'missing' => 'Missing',
    'repair' => 'Under Repair',
    'disposed' => 'Disposed',
    'surplus' => 'Surplus',
    'deficiency' => 'Deficiency'
];

// =====================================================
// ASSET CONDITION
// =====================================================
$GLOBALS['ASSET_CONDITION'] = [
    'new' => 'New',
    'good' => 'Good',
    'fair' => 'Fair',
    'damaged' => 'Damaged',
    'missing' => 'Missing'
];

// =====================================================
// ERROR HANDLING
// =====================================================
if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// =====================================================
// TIMEZONE
// =====================================================
date_default_timezone_set('Asia/Colombo');

// =====================================================
// AUTOLOAD CLASSES
// =====================================================
spl_autoload_register(function ($class) {
    $file = BASE_PATH . '/' . str_replace('\\', '/', $class) . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});
