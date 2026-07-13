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

// Best-effort client IP lookup (works behind common reverse proxies too)
function get_client_ip() {
    $keys = ['HTTP_X_FORWARDED_FOR', 'HTTP_CLIENT_IP', 'REMOTE_ADDR'];
    foreach ($keys as $key) {
        if (!empty($_SERVER[$key])) {
            $ip = trim(explode(',', $_SERVER[$key])[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }
    }
    return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
}

// Records a security-relevant event into activity_logs so the Fraud
// Monitoring Assistant (ADK agent) has data to analyze. This function only
// ever INSERTs - it never blocks or alters the calling request, and it
// never touches votes/voters directly. If logging fails for any reason we
// swallow the error so the voting/login flow is never disrupted by it.
function log_activity($conn, $event_type, $actor_type = 'unknown', $actor_id = null, $identifier = null, $details = null) {
    $ip = get_client_ip();
    $ua = isset($_SERVER['HTTP_USER_AGENT']) ? substr($_SERVER['HTTP_USER_AGENT'], 0, 255) : null;
    $details_json = $details !== null ? json_encode($details) : null;

    $sql = "INSERT INTO activity_logs (event_type, actor_type, actor_id, identifier, ip_address, user_agent, details)
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = @$conn->prepare($sql);
    if ($stmt === false) {
        log_error('Prepare failed (log_activity): ' . $conn->error);
        return;
    }
    $stmt->bind_param('ssisss', $event_type, $actor_type, $actor_id, $identifier, $ip, $ua, $details_json);
    if (!$stmt->execute()) {
        log_error('Execute failed (log_activity): ' . $stmt->error);
    }
    $stmt->close();
}
?>
