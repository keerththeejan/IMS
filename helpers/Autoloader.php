<?php
/**
 * Autoloader for SLGTI IMS
 * 
 * Automatically loads classes from the app/ directory
 */

spl_autoload_register(function ($class) {
    // Define base paths
    $basePath = dirname(__DIR__);
    $appPath = $basePath . '/app/';
    $helperPath = $basePath . '/helpers/';
    
    // Construct file path
    $file = null;
    
    // Try app directory first
    if (file_exists($appPath . $class . '.php')) {
        $file = $appPath . $class . '.php';
    }
    // Then try helpers directory
    elseif (file_exists($helperPath . $class . '.php')) {
        $file = $helperPath . $class . '.php';
    }
    
    // Load if file exists
    if ($file && is_readable($file)) {
        require_once $file;
        return true;
    }
    
    return false;
});

/**
 * Class Response
 * Helper class for common response operations
 */
class Response {
    public static function redirect($url) {
        header('Location: ' . $url);
        exit;
    }
    
    public static function json($data, $statusCode = 200) {
        header('Content-Type: application/json');
        http_response_code($statusCode);
        echo json_encode($data);
        exit;
    }
    
    public static function success($message = 'Success', $data = null, $statusCode = 200) {
        self::json([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'timestamp' => date('Y-m-d H:i:s')
        ], $statusCode);
    }

    public static function error($message, $data = null, $statusCode = 400) {
        header('Content-Type: application/json');
        http_response_code($statusCode);
        echo json_encode([
            'success' => false,
            'message' => $message,
            'data' => $data,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        exit;
    }
}
