<?php
/**
 * Login Controller
 */

class LoginController {
    public function index() {
        // If already logged in, redirect to dashboard
        if (Session::isLoggedIn()) {
            Response::redirect(BASE_URL . 'dashboard');
        }

        $error = '';
        $success = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Verify CSRF token
            if (!Session::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
                $error = 'Invalid security token. Please try again.';
            } else {
                $auth = new Auth();
                $result = $auth->login(
                    $_POST['username'] ?? '',
                    $_POST['password'] ?? ''
                );

                if ($result['success']) {
                    Response::redirect(BASE_URL . 'dashboard');
                } else {
                    $error = $result['message'];
                }
            }
        }

        // Generate CSRF token
        $csrfToken = Session::generateCSRFToken();

        // Include login view
        include __DIR__ . '/views/login.php';
    }
}

$controller = new LoginController();
$controller->index();
