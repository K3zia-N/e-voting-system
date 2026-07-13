<?php
session_start();
include 'config.php';

// Allow forcing the login page even if a session exists (useful from the home link)
if (isset($_GET['force']) && $_GET['force'] == '1') {
    session_unset();
    session_destroy();
    session_start();
}

// Check if admin is already logged in
if (isset($_SESSION['admin_id'])) {
    header('Location: admin-dashboard.php');
    exit();
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    
    // Query to check admin credentials
    $sql = "SELECT * FROM admins WHERE username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $admin = $result->fetch_assoc();
        if (password_verify($password, $admin['password'])) {
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            log_activity($conn, 'admin_login_success', 'admin', $admin['id'], $admin['username']);
            header('Location: admin-dashboard.php');
            exit();
        } else {
            $error = "Invalid password!";
            log_activity($conn, 'admin_login_failed', 'admin', $admin['id'], $username, ['reason' => 'wrong_password']);
        }
    } else {
        $error = "Invalid username!";
        log_activity($conn, 'admin_login_failed', 'admin', null, $username, ['reason' => 'unknown_username']);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Voting System</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <div style="text-align: center; margin-bottom: 2rem;">
                <i class="fas fa-user-shield" style="font-size: 3rem; color: var(--maroon);"></i>
            </div>
            <h2>Administrator Login</h2>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control" required>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-sign-in-alt"></i> Login
                </button>
            </form>
            
            <div style="text-align: center; margin-top: 2rem;">
                <a href="index.php" style="color: var(--maroon); text-decoration: none;">
                    <i class="fas fa-arrow-left"></i> Back to Home
                </a>
            </div>
            
            <div style="margin-top: 2rem; padding: 1rem; background: var(--light-gray); border-radius: 8px; font-size: 0.9rem;">
                <strong>Default Credentials:</strong><br>
                Username: <code>admin</code><br>
                Password: <code>admin123</code>
            </div>
        </div>
    </div>
</body>
</html>
