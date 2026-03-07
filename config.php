<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'voting_system');

// Create database connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Base URL
define('BASE_URL', 'http://localhost/voting-system/');

// Log file
define('LOG_FILE', __DIR__ . '/logs/error.log');

// Simple logger that appends errors to a log file
function log_error($message) {
    $ts = date('Y-m-d H:i:s');
    $line = "[$ts] " . $message . PHP_EOL;
    // Try to write to the defined log file; suppress errors to avoid exposing paths
    @file_put_contents(LOG_FILE, $line, FILE_APPEND | LOCK_EX);
}
?>
