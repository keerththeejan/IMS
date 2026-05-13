<?php
/**
 * SLGTI Smart Inventory Management System
 * Authentication Model
 * 
 * @version 1.0.0
 */

defined('BASEPATH') OR exit('No direct script access allowed');

class Auth {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    /**
     * Login user
     */
    public function login($username, $password) {
        $sql = "SELECT id, username, email, password, first_name, last_name, role, 
                       department, phone, is_active, is_verified, login_attempts, locked_until
                FROM users 
                WHERE username = ? OR email = ? 
                LIMIT 1";
        
        $user = $this->db->fetch($sql, [$username, $username]);
        
        if (!$user) {
            return ['success' => false, 'message' => 'Invalid username or password'];
        }
        
        // Check if account is locked
        if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
            return ['success' => false, 'message' => 'Account is temporarily locked. Please try again later.'];
        }
        
        // Check if account is active
        if (!$user['is_active']) {
            return ['success' => false, 'message' => 'Account is inactive. Please contact administrator.'];
        }
        
        // Check if account is verified
        if (!$user['is_verified']) {
            return ['success' => false, 'message' => 'Account is not verified.'];
        }
        
        // Verify password
        if (!password_verify($password, $user['password'])) {
            // Increment login attempts
            $attempts = $user['login_attempts'] + 1;
            
            if ($attempts >= MAX_LOGIN_ATTEMPTS) {
                // Lock account
                $lockedUntil = date('Y-m-d H:i:s', time() + LOCKOUT_DURATION);
                $this->db->update('users', 
                    ['login_attempts' => $attempts, 'locked_until' => $lockedUntil],
                    'id = ?',
                    [$user['id']]
                );
                return ['success' => false, 'message' => 'Account locked due to too many failed attempts.'];
            } else {
                $this->db->update('users', 
                    ['login_attempts' => $attempts],
                    'id = ?',
                    [$user['id']]
                );
                return ['success' => false, 'message' => 'Invalid username or password. Attempts remaining: ' . (MAX_LOGIN_ATTEMPTS - $attempts)];
            }
        }
        
        // Reset login attempts on successful login
        $this->db->update('users', 
            ['login_attempts' => 0, 'locked_until' => null, 'last_login' => date('Y-m-d H:i:s')],
            'id = ?',
            [$user['id']]
        );
        
        // Log activity
        $this->logActivity($user['id'], 'login', 'auth', null, null);
        
        return ['success' => true, 'user' => $user];
    }
    
    /**
     * Register user
     */
    public function register($data) {
        // Check if username exists
        $existing = $this->db->fetch("SELECT id FROM users WHERE username = ? OR email = ?", 
            [$data['username'], $data['email']]);
        
        if ($existing) {
            return ['success' => false, 'message' => 'Username or email already exists'];
        }
        
        // Hash password
        $data['password'] = password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]);
        
        // Insert user
        $userId = $this->db->insert('users', $data);
        
        if ($userId) {
            return ['success' => true, 'user_id' => $userId];
        }
        
        return ['success' => false, 'message' => 'Failed to create user'];
    }
    
    /**
     * Get user by ID
     */
    public function getUserById($userId) {
        $sql = "SELECT id, username, email, first_name, last_name, role, department, 
                       phone, is_active, is_verified, last_login, profile_image, created_at
                FROM users 
                WHERE id = ? 
                LIMIT 1";
        
        return $this->db->fetch($sql, [$userId]);
    }
    
    /**
     * Update user profile
     */
    public function updateProfile($userId, $data) {
        $result = $this->db->update('users', $data, 'id = ?', [$userId]);
        
        if ($result) {
            $this->logActivity($userId, 'update_profile', 'auth', 'user', $userId);
            return ['success' => true];
        }
        
        return ['success' => false, 'message' => 'Failed to update profile'];
    }
    
    /**
     * Change password
     */
    public function changePassword($userId, $currentPassword, $newPassword) {
        $user = $this->db->fetch("SELECT password FROM users WHERE id = ?", [$userId]);
        
        if (!$user) {
            return ['success' => false, 'message' => 'User not found'];
        }
        
        if (!password_verify($currentPassword, $user['password'])) {
            return ['success' => false, 'message' => 'Current password is incorrect'];
        }
        
        $newHash = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);
        $result = $this->db->update('users', 
            ['password' => $newHash], 
            'id = ?', 
            [$userId]
        );
        
        if ($result) {
            $this->logActivity($userId, 'change_password', 'auth', 'user', $userId);
            return ['success' => true];
        }
        
        return ['success' => false, 'message' => 'Failed to change password'];
    }
    
    /**
     * Get all users
     */
    public function getAllUsers($limit = null, $offset = 0) {
        $sql = "SELECT id, username, email, first_name, last_name, role, department, 
                       phone, is_active, is_verified, last_login, created_at
                FROM users 
                ORDER BY created_at DESC";
        
        if ($limit) {
            $sql .= " LIMIT {$limit} OFFSET {$offset}";
        }
        
        return $this->db->fetchAll($sql);
    }
    
    /**
     * Create user (admin function)
     */
    public function createUser($data) {
        // Check if username exists
        $existing = $this->db->fetch("SELECT id FROM users WHERE username = ? OR email = ?", 
            [$data['username'], $data['email']]);
        
        if ($existing) {
            return ['success' => false, 'message' => 'Username or email already exists'];
        }
        
        // Hash password
        $data['password'] = password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]);
        
        $userId = $this->db->insert('users', $data);
        
        if ($userId) {
            $this->logActivity($_SESSION['user_id'], 'create_user', 'auth', 'user', $userId);
            return ['success' => true, 'user_id' => $userId];
        }
        
        return ['success' => false, 'message' => 'Failed to create user'];
    }
    
    /**
     * Delete user
     */
    public function deleteUser($userId) {
        // Cannot delete yourself
        if ($userId == $_SESSION['user_id']) {
            return ['success' => false, 'message' => 'Cannot delete your own account'];
        }
        
        $result = $this->db->delete('users', 'id = ?', [$userId]);
        
        if ($result) {
            $this->logActivity($_SESSION['user_id'], 'delete_user', 'auth', 'user', $userId);
            return ['success' => true];
        }
        
        return ['success' => false, 'message' => 'Failed to delete user'];
    }
    
    /**
     * Log activity
     */
    private function logActivity($userId, $action, $module, $recordType, $recordId) {
        $data = [
            'user_id' => $userId,
            'action' => $action,
            'module' => $module,
            'record_type' => $recordType,
            'record_id' => $recordId,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null
        ];
        
        $this->db->insert('activity_logs', $data);
    }
    
    /**
     * Get recent activities
     */
    public function getRecentActivities($limit = 10) {
        $sql = "SELECT al.*, u.first_name, u.last_name
                FROM activity_logs al
                LEFT JOIN users u ON al.user_id = u.id
                ORDER BY al.created_at DESC
                LIMIT ?";
        
        return $this->db->fetchAll($sql, [$limit]);
    }
    
    /**
     * Request password reset
     */
    public function requestPasswordReset($email) {
        $user = $this->db->fetch("SELECT id, username FROM users WHERE email = ?", [$email]);
        
        if (!$user) {
            return ['success' => false, 'message' => 'Email not found'];
        }
        
        // Generate token
        $token = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', time() + 3600); // 1 hour
        
        // Delete any existing tokens for this user
        $this->db->delete('password_resets', 'user_id = ?', [$user['id']]);
        
        // Insert new token
        $resetData = [
            'user_id' => $user['id'],
            'token' => $token,
            'expires_at' => $expiresAt
        ];
        
        $this->db->insert('password_resets', $resetData);
        
        // In production, send email here
        // For now, return the token for testing
        return ['success' => true, 'token' => $token];
    }
    
    /**
     * Reset password
     */
    public function resetPassword($token, $newPassword) {
        $reset = $this->db->fetch("SELECT user_id, expires_at, is_used FROM password_resets WHERE token = ?", [$token]);
        
        if (!$reset) {
            return ['success' => false, 'message' => 'Invalid token'];
        }
        
        if ($reset['is_used']) {
            return ['success' => false, 'message' => 'Token already used'];
        }
        
        if (strtotime($reset['expires_at']) < time()) {
            return ['success' => false, 'message' => 'Token expired'];
        }
        
        // Update password
        $newHash = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);
        $result = $this->db->update('users', 
            ['password' => $newHash, 'login_attempts' => 0, 'locked_until' => null], 
            'id = ?', 
            [$reset['user_id']]
        );
        
        if ($result) {
            // Mark token as used
            $this->db->update('password_resets', ['is_used' => true], 'token = ?', [$token]);
            return ['success' => true];
        }
        
        return ['success' => false, 'message' => 'Failed to reset password'];
    }
}
