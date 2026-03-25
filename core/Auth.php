<?php

namespace Core;

class Auth {
    /**
     * Check if user is logged in and session is valid
     */
    public static function isLoggedIn() {
        return isset($_SESSION['user_id']) && isset($_SESSION['role_slug']);
    }

    /**
     * Require login or redirect
     */
    public static function requireLogin() {
        if (!self::isLoggedIn()) {
            // Clear potential partial session
            session_unset();
            header('Location: ' . SITE_URL . '/login.php');
            exit;
        }
    }

    /**
     * Check if user has a specific role
     */
    public static function hasRole($role_slug) {
        if (!self::isLoggedIn()) return false;
        
        $current_role = $_SESSION['role_slug'] ?? '';
        
        // Slug check (super_admin has access to everything)
        if ($current_role === 'super_admin') return true;
        
        if (is_array($role_slug)) {
            return in_array($current_role, $role_slug);
        }
        
        return $current_role === $role_slug;
    }

    /**
     * Require a specific role or redirect to unauthorized
     */
    public static function requireRole($role_slug) {
        self::requireLogin();
        if (!self::hasRole($role_slug)) {
            header('Location: ' . SITE_URL . '/unauthorized.php');
            exit;
        }
    }

    /**
     * Log in a user
     */
    public static function login($user_data) {
        $_SESSION['user_id'] = $user_data['id'];
        $_SESSION['user_full_name'] = $user_data['full_name'];
        $_SESSION['user_email'] = $user_data['email'];
        $_SESSION['role_id'] = $user_data['role_id'];
        $_SESSION['role_slug'] = $user_data['role_slug'];
        $_SESSION['user_photo'] = $user_data['photo'] ?? null;
        
        // Update last login
        $db = Database::getInstance();
        $stmt = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
        $stmt->execute([$user_data['id']]);
        
        // Log the action
        self::logActivity($user_data['id'], 'Login', 'auth', 'User logged in successfully');
    }

    /**
     * Log out a user
     */
    public static function logout() {
        if (isset($_SESSION['user_id'])) {
            self::logActivity($_SESSION['user_id'], 'Logout', 'auth', 'User logged out');
        }
        session_destroy();
        header('Location: ' . SITE_URL . '/login.php');
        exit;
    }

    /**
     * Log activity to system_logs
     */
    public static function logActivity($user_id, $action, $module, $details = '') {
        $db = Database::getInstance();
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $stmt = $db->prepare("INSERT INTO system_logs (user_id, action, module, details, ip_address) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $action, $module, $details, $ip]);
    }
}
