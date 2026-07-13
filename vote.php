<?php
session_start();
include 'config.php';

// Check if voter is logged in
if (!isset($_SESSION['voter_id'])) {
    header('Location: voter-login.php');
    exit();
}

// Get position ID from URL
$position_id = isset($_GET['position']) ? (int)$_GET['position'] : 0;

// If no specific position requested, show a list of active positions to choose from
if (!$position_id) {
    $positions_list = $conn->query("SELECT p.*, e.title as election_title, e.end_date FROM positions p JOIN elections e ON p.election_id = e.id WHERE e.status = 'active' ORDER BY e.end_date ASC, p.title ASC");
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Vote - Select Position</title>
        <link rel="stylesheet" href="style.css">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    </head>
    <body>
        <div class="header">
            <h1><i class="fas fa-vote-yea"></i> VOTE - Select Position</h1>
        </div>
        <div class="container">
            <div class="card">
                <div class="card-header"><h3>Active Positions</h3></div>
                <div class="card-body">
                    <?php if ($positions_list && $positions_list->num_rows > 0): ?>
                        <ul style="list-style:none; padding:0;">
                        <?php while ($pos = $positions_list->fetch_assoc()): 
                            $cc_result = $conn->query("SELECT COUNT(*) as count FROM candidates WHERE position_id = " . (int)$pos['id']);
                            $candidate_count = ($cc_result && $cc_result->num_rows > 0) ? $cc_result->fetch_assoc()['count'] : 0;
                        ?>
                            <li style="margin-bottom:1rem; padding:1rem; border:1px solid #eee; border-radius:8px; display:flex; justify-content:space-between; align-items:center;">
                                <div>
                                    <strong><?php echo htmlspecialchars($pos['title']); ?></strong>
                                    <div style="font-size:0.95rem; color:#555;"><?php echo htmlspecialchars($pos['election_title']); ?> — Ends <?php echo date('M j, Y H:i', strtotime($pos['end_date'])); ?></div>
                                </div>
                                <div style="text-align:right;">
                                    <div style="margin-bottom:.5rem;">Candidates: <?php echo $candidate_count; ?></div>
                                    <a href="vote.php?position=<?php echo $pos['id']; ?>" class="btn btn-success">Vote Now</a>
                                </div>
                            </li>
                        <?php endwhile; ?>
                        </ul>
                    <?php else: ?>
                        <p>No active positions available at the moment.</p>
                    <?php endif; ?>
                </div>
            </div>
            <p style="margin-top:1rem;"><a href="voter-dashboard.php">Back to Dashboard</a></p>
        </div>
    </body>
    </html>
    <?php
    exit();
}

// Get position details with election info using a prepared statement
$position = null;
$posSql = "SELECT p.*, e.title as election_title, e.end_date FROM positions p JOIN elections e ON p.election_id = e.id WHERE p.id = ? AND e.status = 'active'";
$posStmt = $conn->prepare($posSql);
if ($posStmt === false) {
    log_error('Prepare failed (select position): ' . $conn->error . ' | SQL: ' . $posSql);
    header('Location: voter-dashboard.php');
    exit();
}
$posStmt->bind_param('i', $position_id);
if (!$posStmt->execute()) {
    log_error('Execute failed (select position): ' . $posStmt->error . ' | SQL: ' . $posSql);
    $posStmt->close();
    header('Location: voter-dashboard.php');
    exit();
}
$res = $posStmt->get_result();
if ($res && $res->num_rows > 0) {
    $position = $res->fetch_assoc();
} else {
    $posStmt->close();
    header('Location: voter-dashboard.php');
    exit();
}
$posStmt->close();

// Check if voter has already voted in this position
$voter_id = $_SESSION['voter_id'];
$has_voted = false;
$hv_sql = "SELECT COUNT(*) as count FROM votes WHERE voter_id = ? AND position_id = ?";
$hv_stmt = $conn->prepare($hv_sql);
if ($hv_stmt !== false) {
    $hv_stmt->bind_param('ii', $voter_id, $position_id);
    if ($hv_stmt->execute()) {
        $hv_result = $hv_stmt->get_result();
        if ($hv_result && $hv_result->num_rows > 0) {
            $hv_row = $hv_result->fetch_assoc();
            $has_voted = $hv_row['count'] > 0;
        }
    } else {
        log_error('Execute failed (check voted): ' . $hv_stmt->error . ' | SQL: ' . $hv_sql);
    }
    $hv_stmt->close();
} else {
    log_error('Prepare failed (check voted): ' . $conn->error . ' | SQL: ' . $hv_sql);
}

if ($has_voted) {
    header('Location: voter-dashboard.php');
    exit();
}

// Get candidates for this position (prepared statement + safe checks)
$candidates = false;
$candSql = "SELECT * FROM candidates WHERE position_id = ?";
$candStmt = $conn->prepare($candSql);
if ($candStmt === false) {
    log_error('Prepare failed (select candidates): ' . $conn->error . ' | SQL: ' . $candSql);
} else {
    $candStmt->bind_param('i', $position_id);
    if (!$candStmt->execute()) {
        log_error('Execute failed (select candidates): ' . $candStmt->error . ' | SQL: ' . $candSql);
    } else {
        $candidates = $candStmt->get_result();
    }
    $candStmt->close();
}

// Handle vote submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['vote'])) {
    $candidate_id = (int)$_POST['candidate_id'];
    
    // Record the vote
    $sql = "INSERT INTO votes (voter_id, candidate_id, position_id, election_id) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        log_error('Prepare failed (insert vote): ' . $conn->error . ' | SQL: ' . $sql);
        $error = "Error preparing vote statement. Please try again.";
    } else {
        $stmt->bind_param("iiii", $voter_id, $candidate_id, $position_id, $position['election_id']);
        
        if ($stmt->execute()) {
            // Update voter status
            $upd_sql = "UPDATE voters SET has_voted = TRUE WHERE id = ?";
            $upd_stmt = $conn->prepare($upd_sql);
            if ($upd_stmt !== false) {
                $upd_stmt->bind_param('i', $voter_id);
                $upd_stmt->execute();
                $upd_stmt->close();
            } else {
                log_error('Prepare failed (update voter): ' . $conn->error . ' | SQL: ' . $upd_sql);
            }
            $stmt->close();

            log_activity($conn, 'vote_cast', 'voter', $voter_id, $_SESSION['voter_id_number'], [
                'position_id' => $position_id,
                'candidate_id' => $candidate_id,
                'election_id' => $position['election_id']
            ]);

            header('Location: confirm-page.php?position=' . $position_id . '&candidate=' . $candidate_id);
            exit();
        } else {
            log_error('Execute failed (insert vote): ' . $stmt->error . ' | SQL: ' . $sql);
            $error = "Error casting your vote. Please try again.";
            $stmt->close();
        }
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
                    <?php if ($candidates && $candidates->num_rows > 0): ?>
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
