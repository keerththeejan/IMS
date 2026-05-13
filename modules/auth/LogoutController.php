<?php
/**
 * Logout Controller
 */

class LogoutController {
    public function index() {
        $auth = new Auth();
        $auth->logout();
        Response::redirect(BASE_URL . 'modules/auth/login');
    }
}

$controller = new LogoutController();
$controller->index();
