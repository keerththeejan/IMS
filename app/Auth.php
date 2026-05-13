<?php
/**
 * Authentication Class
 * Handles user login, logout, and authentication
 */

class Auth {
    private $db;
    private $user;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Authenticate user with username and password
     */
    public function login($username, $password) {
        try {
            $user = $this->db->fetchOne(
                "SELECT id, username, email, first_name, last_name, password, role, is_active, is_verified, last_login, created_at 
                FROM users WHERE (username = ? OR email = ?) AND is_active = 1",
                [$username, $username]
            );

            if (!$user) {
                return ['success' => false, 'message' => 'Invalid credentials'];
            }

            if (!password_verify($password, $user['password'])) {
                // Log failed attempt
                $this->logFailedAttempt($user['id']);
                return ['success' => false, 'message' => 'Invalid credentials'];
            }

            if (!$user['is_verified']) {
                return ['success' => false, 'message' => 'Please verify your email first'];
            }

            // Reset login attempts
            $this->resetLoginAttempts($user['id']);

            // Update last login
            $this->db->update('users', ['last_login' => date('Y-m-d H:i:s')], 'id = ?', [$user['id']]);

            // Remove sensitive data
            unset($user['password']);

            // Set session
            Session::setUser($user);
            Session::set('last_activity', time());

            // Log activity
            $this->logActivity($user['id'], 'login', 'users', $user['id']);

            return ['success' => true, 'message' => 'Login successful', 'user' => $user];

        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Login failed: ' . $e->getMessage()];
        }
    }

    /**
     * Logout user
     */
    public function logout() {
        $userId = Session::getUser()['id'] ?? null;
        if ($userId) {
            $this->logActivity($userId, 'logout', 'users', $userId);
        }
        Session::destroy();
        Session::regenerate();
        return true;
    }

    /**
     * Register new user
     */
    public function register($data) {
        try {
            // Validate input
            if (empty($data['username']) || empty($data['email']) || empty($data['password'])) {
                return ['success' => false, 'message' => 'All fields are required'];
            }

            if (strlen($data['password']) < PASSWORD_MIN_LENGTH) {
                return ['success' => false, 'message' => 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters'];
            }

            // Check if user exists
            if ($this->userExists($data['username'], $data['email'])) {
                return ['success' => false, 'message' => 'User already exists'];
            }

            // Create user
            $userId = $this->db->insert('users', [
                'username' => $data['username'],
                'email' => $data['email'],
                'password' => password_hash($data['password'], PASSWORD_BCRYPT),
                'first_name' => $data['first_name'] ?? 'User',
                'last_name' => $data['last_name'] ?? '',
                'role' => $data['role'] ?? 'viewer',
                'department' => $data['department'] ?? null,
                'is_active' => true,
                'is_verified' => false,
                'created_by' => Session::getUser()['id'] ?? 1
            ]);

            $this->logActivity($userId, 'register', 'users', $userId);

            return ['success' => true, 'message' => 'Registration successful', 'user_id' => $userId];

        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Registration failed: ' . $e->getMessage()];
        }
    }

    /**
     * Change password
     */
    public function changePassword($userId, $oldPassword, $newPassword, $confirmPassword) {
        try {
            if ($newPassword !== $confirmPassword) {
                return ['success' => false, 'message' => 'Passwords do not match'];
            }

            if (strlen($newPassword) < PASSWORD_MIN_LENGTH) {
                return ['success' => false, 'message' => 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters'];
            }

            $user = $this->db->fetchOne("SELECT password FROM users WHERE id = ?", [$userId]);

            if (!$user || !password_verify($oldPassword, $user['password'])) {
                return ['success' => false, 'message' => 'Current password is incorrect'];
            }

            $this->db->update('users', [
                'password' => password_hash($newPassword, PASSWORD_BCRYPT)
            ], 'id = ?', [$userId]);

            $this->logActivity($userId, 'change_password', 'users', $userId);

            return ['success' => true, 'message' => 'Password changed successfully'];

        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Failed to change password: ' . $e->getMessage()];
        }
    }

    /**
     * Reset password via token
     */
    public function resetPassword($token, $newPassword, $confirmPassword) {
        try {
            if ($newPassword !== $confirmPassword) {
                return ['success' => false, 'message' => 'Passwords do not match'];
            }

            if (strlen($newPassword) < PASSWORD_MIN_LENGTH) {
                return ['success' => false, 'message' => 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters'];
            }

            $reset = $this->db->fetchOne(
                "SELECT user_id FROM password_resets WHERE token = ? AND expires_at > NOW() AND is_used = 0",
                [$token]
            );

            if (!$reset) {
                return ['success' => false, 'message' => 'Invalid or expired token'];
            }

            $userId = $reset['user_id'];

            // Update password
            $this->db->update('users', [
                'password' => password_hash($newPassword, PASSWORD_BCRYPT)
            ], 'id = ?', [$userId]);

            // Mark token as used
            $this->db->update('password_resets', ['is_used' => 1], 'token = ?', [$token]);

            $this->logActivity($userId, 'reset_password', 'users', $userId);

            return ['success' => true, 'message' => 'Password reset successfully'];

        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Password reset failed: ' . $e->getMessage()];
        }
    }

    /**
     * Request password reset
     */
    public function requestPasswordReset($email) {
        try {
            $user = $this->db->fetchOne("SELECT id FROM users WHERE email = ? AND is_active = 1", [$email]);

            if (!$user) {
                return ['success' => false, 'message' => 'Email not found'];
            }

            // Generate token
            $token = bin2hex(random_bytes(32));
            $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));

            $this->db->insert('password_resets', [
                'user_id' => $user['id'],
                'token' => $token,
                'expires_at' => $expiresAt,
                'is_used' => 0
            ]);

            // TODO: Send email with reset link
            $resetLink = BASE_URL . 'modules/auth/reset-password?token=' . $token;

            return ['success' => true, 'message' => 'Reset link sent to email', 'token' => $token];

        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Failed to request password reset: ' . $e->getMessage()];
        }
    }

    /**
     * Check if user is authenticated
     */
    public function isAuthenticated() {
        return Session::isLoggedIn() && Session::setTimeout();
    }

    /**
     * Get current user
     */
    public function getCurrentUser() {
        return Session::getUser();
    }

    /**
     * Check if user has permission
     */
    public function hasPermission($permission) {
        $user = Session::getUser();
        if (!$user) return false;

        $role = $user['role'];
        if (in_array('*', $GLOBALS['PERMISSIONS'][$role] ?? [])) {
            return true;
        }

        return in_array($permission, $GLOBALS['PERMISSIONS'][$role] ?? []);
    }

    /**
     * Check if user has role
     */
    public function hasRole($role) {
        $user = Session::getUser();
        return $user && ($user['role'] === $role || $user['role'] === 'super_admin');
    }

    // ========== PRIVATE METHODS ==========

    private function userExists($username, $email) {
        $count = $this->db->count('users', '(username = ? OR email = ?)', [$username, $email]);
        return $count > 0;
    }

    private function logFailedAttempt($userId) {
        $loginAttempts = ($this->db->fetchOne(
            "SELECT login_attempts FROM users WHERE id = ?",
            [$userId]
        )['login_attempts'] ?? 0) + 1;

        $lockedUntil = null;
        if ($loginAttempts >= MAX_LOGIN_ATTEMPTS) {
            $lockedUntil = date('Y-m-d H:i:s', strtotime('+' . LOCKOUT_DURATION . ' seconds'));
        }

        $this->db->update('users', [
            'login_attempts' => $loginAttempts,
            'locked_until' => $lockedUntil
        ], 'id = ?', [$userId]);
    }

    private function resetLoginAttempts($userId) {
        $this->db->update('users', [
            'login_attempts' => 0,
            'locked_until' => null
        ], 'id = ?', [$userId]);
    }

    private function logActivity($userId, $action, $module, $recordId) {
        $this->db->insert('activity_logs', [
            'user_id' => $userId,
            'action' => $action,
            'module' => $module,
            'record_id' => $recordId,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ]);
    }
}
