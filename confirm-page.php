<?php
session_start();
include 'config.php';

// Check if voter is logged in
if (!isset($_SESSION['voter_id'])) {
    header('Location: voter-login.php');
    exit();
}

// Get position and candidate IDs from URL
$position_id = isset($_GET['position']) ? (int)$_GET['position'] : 0;
$candidate_id = isset($_GET['candidate']) ? (int)$_GET['candidate'] : 0;

// If parameters are missing, show an informative message rather than redirecting silently
if (!$position_id || !$candidate_id) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Vote Confirmation - Missing Data</title>
        <link rel="stylesheet" href="style.css">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    </head>
    <body>
        <div class="header">
            <h1><i class="fas fa-exclamation-circle"></i> Vote Confirmation</h1>
        </div>
        <div class="container">
            <div class="card">
                <div class="card-header"><h3>Missing Vote Details</h3></div>
                <div style="padding:1rem;">
                    <p>We couldn't find a completed vote to confirm. This page is meant to be shown immediately after casting a vote.</p>
                    <p>Please return to your dashboard and select the position you want to vote for.</p>
                    <p style="margin-top:1rem;"><a href="voter-dashboard.php" class="btn btn-primary">Back to Dashboard</a></p>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit();
}

// Get position, election and candidate details
$sql = "SELECT p.*, e.title as election_title FROM positions p JOIN elections e ON p.election_id = e.id WHERE p.id = $position_id";
$position = $conn->query($sql)->fetch_assoc();
$candidate = $conn->query("SELECT * FROM candidates WHERE id = $candidate_id")->fetch_assoc();

if (!$position || !$candidate) {
    header('Location: voter-dashboard.php');
    exit();
}

// Get voter information
$voter_name = $_SESSION['voter_name'];
$voter_id_number = $_SESSION['voter_id_number'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vote Confirmation - Voting System</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-check-circle"></i> VOTE CONFIRMATION</h1>
    </div>
    
    <div class="container">
        <div class="layout-grid">
            <!-- Sidebar -->
            <div class="sidebar">
                <ul class="sidebar-nav">
                    <li><a href="voter-dashboard.php"><i class="fas fa-tachometer-alt"></i> VOTERS HUB</a></li>
                    <li><a href="voter-dashboard.php"><i class="fas fa-home"></i> DASHBOARD</a></li>
                    <li><a href="vote.php"><i class="fas fa-vote-yea"></i> VOTE</a></li>
                    <li><a href="confirm-page.php" class="active"><i class="fas fa-check-circle"></i> CONFIRM PAGE</a></li>
                    <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> LOGOUT</a></li>
                </ul>
            </div>
            
            <!-- Main Content -->
            <div class="main-content">
                <div class="content-header">
                    <h2>VOTE SUCCESSFULLY CAST</h2>
                    <p>Thank you for participating in the democratic process!</p>
                </div>
                
                <!-- Success Message -->
                <div class="card" style="text-align: center; border-left: 4px solid var(--green);">
                    <div style="font-size: 4rem; color: var(--green); margin-bottom: 1rem;">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <h3 style="color: var(--green); margin-bottom: 1rem;">Your Vote Has Been Recorded!</h3>
                    <p style="color: var(--dark-gray); font-size: 1.1rem; line-height: 1.6;">
                        Your vote has been successfully and securely recorded in our system. 
                        Your participation in this election is greatly appreciated.
                    </p>
                </div>
                
                <!-- Vote Details -->
                <div class="card">
                    <div class="card-header">
                        <h3>Vote Details</h3>
                    </div>
                    <div style="padding: 1rem;">
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                            <div>
                                <strong>Voter ID:</strong><br>
                                <?php echo $voter_id_number; ?>
                            </div>
                            <div>
                                <strong>Voter Name:</strong><br>
                                <?php echo $voter_name; ?>
                            </div>
                            <div>
                                <strong>Election:</strong><br>
                                <?php echo $position['election_title']; ?>
                            </div>
                            <div>
                                <strong>Position:</strong><br>
                                <?php echo $position['title']; ?>
                            </div>
                            <div>
                                <strong>Candidate Voted:</strong><br>
                                <?php echo $candidate['name']; ?>
                            </div>
                        </div>
                        <div>
                            <strong>Vote Time:</strong><br>
                            <?php echo date('M j, Y H:i:s'); ?>
                        </div>
                    </div>
                </div>
                
                <!-- Important Information -->
                <div class="card">
                    <div class="card-header">
                        <h3>Important Information</h3>
                    </div>
                    <div style="padding: 1rem;">
                        <div style="background: var(--light-gray); padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                            <h5 style="color: var(--maroon); margin-bottom: 0.5rem;">
                                <i class="fas fa-shield-alt"></i> Vote Security
                            </h5>
                            <p style="margin: 0; color: var(--dark-gray);">
                                Your vote is encrypted and stored securely. The voting system ensures 
                                the confidentiality and integrity of your choice.
                            </p>
                        </div>
                        
                        <div style="background: #fff3cd; padding: 1rem; border-radius: 8px; border-left: 4px solid var(--yellow);">
                            <h5 style="color: #856404; margin-bottom: 0.5rem;">
                                <i class="fas fa-info-circle"></i> One Vote Per Position
                            </h5>
                            <p style="margin: 0; color: #856404;">
                                You have successfully voted for this position. You cannot vote again 
                                in the same position, but you can participate in other active positions.
                            </p>
                        </div>
                    </div>
                </div>
                
                <!-- Next Steps -->
                <div class="card">
                    <div class="card-header">
                        <h3>Next Steps</h3>
                    </div>
                    <div style="padding: 1rem;">
                        <p style="margin-bottom: 1.5rem; color: var(--dark-gray);">
                            You can now return to your dashboard to vote in other active positions 
                            or check election results when they become available.
                        </p>
                        
                        <div style="display: flex; gap: 1rem; justify-content: center;">
                            <a href="voter-dashboard.php" class="btn btn-primary">
                                <i class="fas fa-home"></i> Back to Dashboard
                            </a>
                            <a href="view-results.php" class="btn btn-success">
                                <i class="fas fa-chart-bar"></i> View Results
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Thank You Message -->
                <div style="text-align: center; margin-top: 2rem; padding: 2rem; background: linear-gradient(135deg, var(--maroon) 0%, var(--green) 100%); color: white; border-radius: 10px;">
                    <h3 style="margin-bottom: 1rem;">Thank You for Voting!</h3>
                    <p style="opacity: 0.9;">
                        Your voice matters in shaping the future. Thank you for being an active participant in our democratic process.
                    </p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
