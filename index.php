<?php
/**
 * SLGTI Smart Inventory Management System
 * Main Application Entry Point
 * 
 * Version: 1.0.0
 * Sri Lanka German Training Institute (SLGTI)
 */

// Define root path
define('ROOT_PATH', __DIR__);

// Load configuration first
require_once ROOT_PATH . '/config/config.php';

// Load autoloader
require_once ROOT_PATH . '/helpers/Autoloader.php';

// Start and initialize session
session_start();
Session::validateSessionTimeout();

// Get the requested route
$request = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
$basePath = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
$route = str_replace($basePath, '', $request);
$route = trim($route, '/');

// Remove index.php if present
if (strpos($route, 'index.php') === 0) {
    $route = substr($route, 10);
    $route = trim($route, '/');
}

// Default route based on authentication status
if (empty($route)) {
    if (Session::isLoggedIn()) {
        Response::redirect(BASE_URL . 'dashboard');
    } else {
        Response::redirect(BASE_URL . 'auth/login');
    }
}

// Parse route into parts
$parts = explode('/', $route);
$module = $parts[0] ?? '';
$action = $parts[1] ?? '';
$id = $parts[2] ?? '';

// Public signed asset view (QR deep link) — no login (/track/{id}/{hmac})
if ($module === 'track' && isset($parts[1]) && ctype_digit((string)$parts[1]) && !empty($parts[2])) {
    define('TRACK_GUEST_ASSET_ID', (int)$parts[1]);
    define('TRACK_GUEST_TOKEN', preg_replace('/[^a-fA-F0-9]/', '', (string)$parts[2]));
    require_once ROOT_PATH . '/modules/track/GuestviewController.php';
    exit;
}

// Define public routes (no authentication required)
$publicRoutes = ['auth', 'api', 'install'];

// Check authentication for protected routes
if (!in_array($module, $publicRoutes)) {
    if (!Session::isLoggedIn()) {
        Response::redirect(BASE_URL . 'auth/login');
    }
}

// Route /api/{endpoint} to /api/{endpoint}.php
if ($module === 'api') {
    $apiEndpoint = $action ?: '';
    $apiFile = ROOT_PATH . "/api/{$apiEndpoint}.php";
    if ($apiEndpoint && file_exists($apiFile)) {
        include $apiFile;
        exit;
    }
}

// Try to load and execute module controller
$controllerCandidates = [
    ROOT_PATH . "/modules/{$module}/" . ucfirst($action ?: 'index') . 'Controller.php',
];

if (empty($action)) {
    $controllerCandidates[] = ROOT_PATH . "/modules/{$module}/" . ucfirst($module) . 'Controller.php';
}

$controllerFile = null;
foreach ($controllerCandidates as $candidate) {
    if (file_exists($candidate)) {
        $controllerFile = $candidate;
        break;
    }
}

if ($controllerFile) {
    include $controllerFile;
} else {
    // Try API endpoint
    $apiFile = ROOT_PATH . "/api/{$module}.php";
    
    if (file_exists($apiFile)) {
        include $apiFile;
    } else {
        // 404 Not Found
        http_response_code(404);
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>404 - Not Found</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
            <style>
                body {
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    min-height: 100vh;
                }
                .error-container {
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    min-height: 100vh;
                }
                .error-content {
                    text-align: center;
                    background: white;
                    padding: 40px;
                    border-radius: 10px;
                    box-shadow: 0 10px 30px rgba(0,0,0,0.2);
                }
                .error-code {
                    font-size: 96px;
                    font-weight: bold;
                    color: #667eea;
                    margin-bottom: 20px;
                }
                .error-title {
                    font-size: 32px;
                    margin-bottom: 10px;
                    color: #333;
                }
                .error-message {
                    color: #666;
                    margin-bottom: 30px;
                }
            </style>
        </head>
        <body>
            <div class="error-container">
                <div class="error-content">
                    <div class="error-code">404</div>
                    <h1 class="error-title">Page Not Found</h1>
                    <p class="error-message">The requested page does not exist.</p>
                    <p style="color: #999; font-size: 12px; margin-bottom: 20px;">
                        Requested: <code><?php echo htmlspecialchars($route); ?></code>
                    </p>
                    <a href="<?php echo BASE_URL; ?>" class="btn btn-primary btn-lg">
                        <i class="fas fa-home"></i> Go to Dashboard
                    </a>
                </div>
            </div>
        </body>
        </html>
        <?php
    }
}
