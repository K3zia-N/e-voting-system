<?php
session_start();
include 'config.php';

// Check if voter is logged in
if (!isset($_SESSION['voter_id'])) {
    header('Location: voter-login.php');
    exit();
}

// Get position ID from URL
$position_id = isset($_GET['position']) ? $_GET['position'] : '';

if (!$position_id) {
    header('Location: voter-dashboard.php');
    exit();
}

// Get position details with election info
$position = $conn->query("SELECT p.*, e.title as election_title, e.end_date FROM positions p JOIN elections e ON p.election_id = e.id WHERE p.id = $position_id AND e.status = 'active'")->fetch_assoc();

if (!$position) {
    header('Location: voter-dashboard.php');
    exit();
}

// Check if voter has already voted in this position
$voter_id = $_SESSION['voter_id'];
$has_voted = $conn->query("SELECT COUNT(*) as count FROM votes WHERE voter_id = $voter_id AND position_id = $position_id")->fetch_assoc()['count'] > 0;

if ($has_voted) {
    header('Location: voter-dashboard.php');
    exit();
}

// Get candidates for this position
$candidates = $conn->query("SELECT * FROM candidates WHERE position_id = $position_id");

// Handle vote submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['vote'])) {
    $candidate_id = $_POST['candidate_id'];
    
    // Record the vote
    $sql = "INSERT INTO votes (voter_id, candidate_id, position_id, election_id) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iiii", $voter_id, $candidate_id, $position_id, $position['election_id']);
    
    if ($stmt->execute()) {
        // Update voter status
        $conn->query("UPDATE voters SET has_voted = TRUE WHERE id = $voter_id");
        
        header('Location: confirm-page.php?position=' . $position_id . '&candidate=' . $candidate_id);
        exit();
    } else {
        $error = "Error casting your vote. Please try again.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vote - Voting System</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-vote-yea"></i> CAST YOUR VOTE</h1>
    </div>
    
    <div class="container">
        <div class="layout-grid">
            <!-- Sidebar -->
            <div class="sidebar">
                <ul class="sidebar-nav">
                    <li><a href="voter-dashboard.php"><i class="fas fa-tachometer-alt"></i> VOTERS HUB</a></li>
                    <li><a href="voter-dashboard.php"><i class="fas fa-home"></i> DASHBOARD</a></li>
                    <li><a href="vote.php" class="active"><i class="fas fa-vote-yea"></i> VOTE</a></li>
                    <li><a href="confirm-page.php"><i class="fas fa-check-circle"></i> CONFIRM PAGE</a></li>
                    <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> LOGOUT</a></li>
                </ul>
            </div>
            
            <!-- Main Content -->
            <div class="main-content">
                <div class="content-header">
                    <h2><?php echo $position['title']; ?></h2>
                    <p>Select your preferred candidate for this position</p>
                </div>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <!-- Position Information -->
                <div class="card">
                    <div class="card-header">
                        <h3>Position Information</h3>
                    </div>
                    <div style="padding: 1rem;">
                        <p><strong>Position:</strong> <?php echo $position['title']; ?></p>
                        <p><strong>Election:</strong> <?php echo $position['election_title']; ?></p>
                        <p><strong>Description:</strong> <?php echo $position['description']; ?></p>
                        <p><strong>Voting Period:</strong> Ends <?php echo date('M j, Y H:i', strtotime($position['end_date'])); ?></p>
                        <p><strong>Your Voter ID:</strong> <?php echo $_SESSION['voter_id_number']; ?></p>
                    </div>
                </div>
                
                <!-- Candidates -->
                <div class="card">
                    <div class="card-header">
                        <h3>Candidates</h3>
                    </div>
                    <?php if ($candidates->num_rows > 0): ?>
                        <form method="POST" action="">
                            <input type="hidden" name="vote" value="1">
                            <?php while ($candidate = $candidates->fetch_assoc()): ?>
                            <div class="candidate-item" style="cursor: pointer;" onclick="selectCandidate(<?php echo $candidate['id']; ?>)">
                                <div style="display: flex; align-items: center;">
                                    <input type="radio" name="candidate_id" value="<?php echo $candidate['id']; ?>" id="candidate_<?php echo $candidate['id']; ?>" required style="margin-right: 1rem;">
                                    <div class="candidate-info">
                                        <h4><?php echo $candidate['name']; ?></h4>
                                        <p><?php echo $candidate['description']; ?></p>
                                    </div>
                                </div>
                            </div>
                            <?php endwhile; ?>
                            
                            <div style="margin-top: 2rem; text-align: center;">
                                <button type="submit" class="btn btn-success" style="font-size: 1.2rem; padding: 1rem 2rem;">
                                    <i class="fas fa-vote-yea"></i> CAST MY VOTE
                                </button>
                                <p style="margin-top: 1rem; color: var(--dark-gray); font-size: 0.9rem;">
                                    <i class="fas fa-exclamation-triangle"></i> 
                                    This action cannot be undone. Please review your choice carefully.
                                </p>
                            </div>
                        </form>
                    <?php else: ?>
                        <p>No candidates available for this election.</p>
                    <?php endif; ?>
                </div>
                
                <!-- Voting Guidelines -->
                <div class="card">
                    <div class="card-header">
                        <h3>Voting Guidelines</h3>
                    </div>
                    <div style="padding: 1rem;">
                        <ul style="color: var(--dark-gray); line-height: 1.8;">
                            <li>You can only vote for one candidate per election</li>
                            <li>Once you cast your vote, it cannot be changed</li>
                            <li>Your vote is confidential and secure</li>
                            <li>Make sure to review all candidates before voting</li>
                            <li>Click "CAST MY VOTE" only when you're certain of your choice</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function selectCandidate(candidateId) {
            document.getElementById('candidate_' + candidateId).checked = true;
        }
    </script>
</body>
</html>
