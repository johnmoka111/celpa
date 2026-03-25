<?php
/**
 * Global Configuration for CELPA-J Digital Hub
 */

// Deployment Environment
define('ENVIRONMENT', 'development'); // development or production

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'celpa_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Site Information
define('SITE_NAME', 'CELPA-J Digital Hub');
define('SITE_URL', 'http://localhost/Celpa');

// Directory Paths
define('BASE_PATH', dirname(__DIR__));
define('UPLOADS_PATH', BASE_PATH . '/uploads');

// Session & Security
define('SESSION_LIFETIME', 3600 * 24); // 24 hours
define('PASSWORD_ALGO', PASSWORD_BCRYPT);

// Default Currency
define('DEFAULT_CURRENCY', 'CDF');

// Error Reporting
if (ENVIRONMENT === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Start Session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
