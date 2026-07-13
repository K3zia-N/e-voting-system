<?php
session_start();
include 'config.php';

// Allow forcing the login page even if a session exists (useful from the home link)
if (isset($_GET['force']) && $_GET['force'] == '1') {
    session_unset();
    session_destroy();
    session_start();
}

// Check if voter is already logged in
if (isset($_SESSION['voter_id'])) {
    header('Location: voter-dashboard.php');
    exit();
}

// Check if database has any voters
$voter_count = $conn->query("SELECT COUNT(*) as count FROM voters")->fetch_assoc()['count'];

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $voter_id_input = $_POST['voter_id'];
    
    // Query to check voter credentials
    $sql = "SELECT * FROM voters WHERE voter_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $voter_id_input);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $voter = $result->fetch_assoc();
        $_SESSION['voter_id'] = $voter['id'];
        $_SESSION['voter_id_number'] = $voter['voter_id'];
        $_SESSION['voter_name'] = $voter['name'];
        log_activity($conn, 'voter_login_success', 'voter', $voter['id'], $voter['voter_id']);
        header('Location: voter-dashboard.php');
        exit();
    } else {
        $error = "Invalid Voter ID!";
        log_activity($conn, 'voter_login_failed', 'voter', null, $voter_id_input);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voter Login - Voting System</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <div style="text-align: center; margin-bottom: 2rem;">
                <i class="fas fa-user-check" style="font-size: 3rem; color: var(--maroon);"></i>
            </div>
            <h2>Voter Login</h2>
            <p style="text-align: center; color: var(--dark-gray); margin-bottom: 2rem;">
                Enter your Voter ID to access the voting system
            </p>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="voter_id">Voter ID</label>
                    <input type="text" id="voter_id" name="voter_id" class="form-control" placeholder="e.g., V001" required>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-sign-in-alt"></i> Login to Vote
                </button>
            </form>
            
            <div style="text-align: center; margin-top: 2rem;">
                <a href="index.php" style="color: var(--maroon); text-decoration: none;">
                    <i class="fas fa-arrow-left"></i> Back to Home
                </a>
            </div>
            
            <?php if ($voter_count == 0): ?>
                <div style="margin-top: 2rem; padding: 1.5rem; background: linear-gradient(135deg, #fff3cd 0%, #ffeeba 100%); border-radius: 10px; border: 1px solid #ffeeba; font-size: 0.9rem;">
                    <h4 style="color: #856404; margin-bottom: 1rem;">
                        <i class="fas fa-info-circle"></i> No Voters Registered Yet
                    </h4>
                    <p style="color: #856404; margin: 0;">
                        The system currently has no registered voters. Please ask the administrator to:<br><br>
                        1. Log in as Admin<br>
                        2. Go to "VOTERS" section<br>
                        3. Add voter accounts<br><br>
                        After voters are added, you can log in with your Voter ID.
                    </p>
                </div>
            <?php else: ?>
                <div style="margin-top: 2rem; padding: 1rem; background: var(--light-gray); border-radius: 8px; font-size: 0.9rem;">
                    <strong>Note:</strong><br>
                    Voter accounts must be created by the administrator.<br>
                    Please contact your admin to get your Voter ID.
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
