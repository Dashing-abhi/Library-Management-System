<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'library_management');

// Session Configuration
define('SESSION_LIFETIME', 3600); // 1 hour

// Application Configuration
define('APP_NAME', 'Library Management System');
define('APP_VERSION', '1.0.0');

// Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Timezone
date_default_timezone_set('Asia/Kolkata');
?>
