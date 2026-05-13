<?php
/**
 * SLGTI Smart Inventory Management System
 * Authentication Controller
 * 
 * @version 1.0.0
 */

defined('BASEPATH') OR exit('No direct script access allowed');

require_once BASE_PATH . '/config/config.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/config/security.php';
require_once BASE_PATH . '/app/models/Auth.php';

class AuthController {
    private $authModel;
    
    public function __construct() {
        $this->authModel = new Auth();
    }
    
    /**
     * Handle login
     */
    public function login() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Validate CSRF token
            if (!Security::validateCSRFToken($_POST['csrf_token'])) {
                Security::jsonResponse(['success' => false, 'message' => 'Invalid CSRF token'], 403);
            }
            
            $username = Security::sanitizeInput($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';
            
            if (empty($username) || empty($password)) {
                Security::jsonResponse(['success' => false, 'message' => 'Please enter username and password']);
            }
            
            // Check IP lock
            $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            if (Security::isIPLocked($ip)) {
                Security::logLoginAttempt($username, false, $ip);
                Security::jsonResponse(['success' => false, 'message' => 'IP address is temporarily locked due to too many failed attempts']);
            }
            
            $result = $this->authModel->login($username, $password);
            
            if ($result['success']) {
                // Set session
                $_SESSION['user_id'] = $result['user']['id'];
                $_SESSION['username'] = $result['user']['username'];
                $_SESSION['email'] = $result['user']['email'];
                $_SESSION['first_name'] = $result['user']['first_name'];
                $_SESSION['last_name'] = $result['user']['last_name'];
                $_SESSION['full_name'] = $result['user']['first_name'] . ' ' . $result['user']['last_name'];
                $_SESSION['role'] = $result['user']['role'];
                $_SESSION['department'] = $result['user']['department'];
                $_SESSION['logged_in'] = true;
                $_SESSION['last_activity'] = time();
                
                Security::logLoginAttempt($username, true, $ip);
                
                Security::jsonResponse(['success' => true, 'redirect' => BASE_URL . 'modules/dashboard/index.php']);
            } else {
                Security::logLoginAttempt($username, false, $ip);
                
                // Check if need to lock IP
                $attempts = $this->authModel->getLoginAttempts($username);
                if ($attempts >= MAX_LOGIN_ATTEMPTS) {
                    Security::lockIP($ip);
                }
                
                Security::jsonResponse(['success' => false, 'message' => $result['message']]);
            }
        }
    }
    
    /**
     * Handle logout
     */
    public function logout() {
        Security::logout();
        header('Location: ' . BASE_URL . 'modules/auth/login.php');
        exit();
    }
    
    /**
     * Handle registration
     */
    public function register() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Validate CSRF token
            if (!Security::validateCSRFToken($_POST['csrf_token'])) {
                Security::jsonResponse(['success' => false, 'message' => 'Invalid CSRF token'], 403);
            }
            
            $data = [
                'username' => Security::sanitizeInput($_POST['username'] ?? ''),
                'email' => Security::sanitizeInput($_POST['email'] ?? ''),
                'password' => $_POST['password'] ?? '',
                'first_name' => Security::sanitizeInput($_POST['first_name'] ?? ''),
                'last_name' => Security::sanitizeInput($_POST['last_name'] ?? ''),
                'role' => Security::sanitizeInput($_POST['role'] ?? 'viewer'),
                'department' => Security::sanitizeInput($_POST['department'] ?? ''),
                'phone' => Security::sanitizeInput($_POST['phone'] ?? ''),
                'is_active' => true,
                'is_verified' => true
            ];
            
            // Validate required fields
            if (empty($data['username']) || empty($data['email']) || empty($data['password']) || 
                empty($data['first_name']) || empty($data['last_name'])) {
                Security::jsonResponse(['success' => false, 'message' => 'All required fields must be filled']);
            }
            
            // Validate email
            if (!Security::validateEmail($data['email'])) {
                Security::jsonResponse(['success' => false, 'message' => 'Invalid email format']);
            }
            
            // Validate password strength
            if (strlen($data['password']) < PASSWORD_MIN_LENGTH) {
                Security::jsonResponse(['success' => false, 'message' => 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters']);
            }
            
            $result = $this->authModel->register($data);
            
            if ($result['success']) {
                Security::jsonResponse(['success' => true, 'message' => 'User registered successfully']);
            } else {
                Security::jsonResponse(['success' => false, 'message' => $result['message']]);
            }
        }
    }
    
    /**
     * Handle profile update
     */
    public function updateProfile() {
        Security::requireLogin();
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Validate CSRF token
            if (!Security::validateCSRFToken($_POST['csrf_token'])) {
                Security::jsonResponse(['success' => false, 'message' => 'Invalid CSRF token'], 403);
            }
            
            $userId = $_SESSION['user_id'];
            
            $data = [
                'first_name' => Security::sanitizeInput($_POST['first_name'] ?? ''),
                'last_name' => Security::sanitizeInput($_POST['last_name'] ?? ''),
                'phone' => Security::sanitizeInput($_POST['phone'] ?? ''),
                'department' => Security::sanitizeInput($_POST['department'] ?? '')
            ];
            
            // Handle profile image upload
            if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
                $validation = Security::validateFileUpload($_FILES['profile_image']);
                
                if (!$validation['success']) {
                    Security::jsonResponse(['success' => false, 'message' => $validation['message']]);
                }
                
                $filename = Security::generateSecureFilename($_FILES['profile_image']['name']);
                $uploadPath = UPLOADS_PATH . 'profiles/' . $filename;
                
                // Create directory if not exists
                if (!is_dir(UPLOADS_PATH . 'profiles/')) {
                    mkdir(UPLOADS_PATH . 'profiles/', 0755, true);
                }
                
                if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $uploadPath)) {
                    $data['profile_image'] = 'uploads/profiles/' . $filename;
                }
            }
            
            $result = $this->authModel->updateProfile($userId, $data);
            
            if ($result['success']) {
                // Update session
                $_SESSION['first_name'] = $data['first_name'];
                $_SESSION['last_name'] = $data['last_name'];
                $_SESSION['full_name'] = $data['first_name'] . ' ' . $data['last_name'];
                $_SESSION['department'] = $data['department'];
                
                Security::jsonResponse(['success' => true, 'message' => 'Profile updated successfully']);
            } else {
                Security::jsonResponse(['success' => false, 'message' => $result['message']]);
            }
        }
    }
    
    /**
     * Handle password change
     */
    public function changePassword() {
        Security::requireLogin();
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Validate CSRF token
            if (!Security::validateCSRFToken($_POST['csrf_token'])) {
                Security::jsonResponse(['success' => false, 'message' => 'Invalid CSRF token'], 403);
            }
            
            $userId = $_SESSION['user_id'];
            $currentPassword = $_POST['current_password'] ?? '';
            $newPassword = $_POST['new_password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';
            
            if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
                Security::jsonResponse(['success' => false, 'message' => 'All password fields are required']);
            }
            
            if ($newPassword !== $confirmPassword) {
                Security::jsonResponse(['success' => false, 'message' => 'New passwords do not match']);
            }
            
            if (strlen($newPassword) < PASSWORD_MIN_LENGTH) {
                Security::jsonResponse(['success' => false, 'message' => 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters']);
            }
            
            $result = $this->authModel->changePassword($userId, $currentPassword, $newPassword);
            
            if ($result['success']) {
                Security::jsonResponse(['success' => true, 'message' => 'Password changed successfully']);
            } else {
                Security::jsonResponse(['success' => false, 'message' => $result['message']]);
            }
        }
    }
    
    /**
     * Handle forgot password
     */
    public function forgotPassword() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Validate CSRF token
            if (!Security::validateCSRFToken($_POST['csrf_token'])) {
                Security::jsonResponse(['success' => false, 'message' => 'Invalid CSRF token'], 403);
            }
            
            $email = Security::sanitizeInput($_POST['email'] ?? '');
            
            if (empty($email)) {
                Security::jsonResponse(['success' => false, 'message' => 'Email is required']);
            }
            
            if (!Security::validateEmail($email)) {
                Security::jsonResponse(['success' => false, 'message' => 'Invalid email format']);
            }
            
            $result = $this->authModel->requestPasswordReset($email);
            
            // Always return success to prevent email enumeration
            Security::jsonResponse(['success' => true, 'message' => 'If the email exists, a reset link has been sent']);
        }
    }
    
    /**
     * Handle password reset
     */
    public function resetPassword() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = Security::sanitizeInput($_POST['token'] ?? '');
            $newPassword = $_POST['new_password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';
            
            if (empty($token) || empty($newPassword) || empty($confirmPassword)) {
                Security::jsonResponse(['success' => false, 'message' => 'All fields are required']);
            }
            
            if ($newPassword !== $confirmPassword) {
                Security::jsonResponse(['success' => false, 'message' => 'Passwords do not match']);
            }
            
            if (strlen($newPassword) < PASSWORD_MIN_LENGTH) {
                Security::jsonResponse(['success' => false, 'message' => 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters']);
            }
            
            $result = $this->authModel->resetPassword($token, $newPassword);
            
            if ($result['success']) {
                Security::jsonResponse(['success' => true, 'message' => 'Password reset successfully']);
            } else {
                Security::jsonResponse(['success' => false, 'message' => $result['message']]);
            }
        }
    }
}
