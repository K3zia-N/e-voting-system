<?php
session_start();
include 'config.php';

// Check if voter is logged in
if (!isset($_SESSION['voter_id'])) {
    header('Location: voter-login.php');
    exit();
}

// Get voter information
$voter_id = $_SESSION['voter_id'];
$voter_name = $_SESSION['voter_name'];

// Get dashboard statistics
$total_positions_query = $conn->query("SELECT COUNT(*) as count FROM positions p JOIN elections e ON p.election_id = e.id WHERE e.status = 'active'");
$total_positions = $total_positions_query ? $total_positions_query->fetch_assoc()['count'] : 0;

$total_candidates_query = $conn->query("SELECT COUNT(*) as count FROM candidates c JOIN positions p ON c.position_id = p.id JOIN elections e ON p.election_id = e.id WHERE e.status = 'active'");
$total_candidates = $total_candidates_query ? $total_candidates_query->fetch_assoc()['count'] : 0;

$voter_votes_query = $conn->query("SELECT COUNT(*) as count FROM votes WHERE voter_id = $voter_id");
$voter_votes = $voter_votes_query ? $voter_votes_query->fetch_assoc()['count'] : 0;

// Get active positions
$active_positions = $conn->query("SELECT p.*, e.title as election_title, e.end_date FROM positions p JOIN elections e ON p.election_id = e.id WHERE e.status = 'active' ORDER BY e.end_date ASC, p.title ASC");

// Calculate time left for next election
$time_left = "No active elections";
if ($active_positions->num_rows > 0) {
    $first_position = $active_positions->fetch_assoc();
    $end_time = strtotime($first_position['end_date']);
    $current_time = time();
    $time_diff = $end_time - $current_time;
    
    if ($time_diff > 0) {
        $days = floor($time_diff / (60 * 60 * 24));
        $hours = floor(($time_diff % (60 * 60 * 24)) / (60 * 60));
        $time_left = "$days days, $hours hours";
    } else {
        $time_left = "Voting ended";
    }
    // Reset pointer
    $active_positions->data_seek(0);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voter Dashboard - Voting System</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-user-check"></i> VOTERS DASHBOARD</h1>
    </div>
    
    <div class="container">
        <div class="layout-grid">
            <!-- Sidebar -->
            <div class="sidebar">
                <ul class="sidebar-nav">
                    <li><a href="voter-dashboard.php" class="active"><i class="fas fa-tachometer-alt"></i> VOTERS HUB</a></li>
                    <li><a href="voter-dashboard.php"><i class="fas fa-home"></i> DASHBOARD</a></li>
                    <li><a href="vote.php"><i class="fas fa-vote-yea"></i> VOTE</a></li>
                    <li><a href="confirm-page.php"><i class="fas fa-check-circle"></i> CONFIRM PAGE</a></li>
                    <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> LOGOUT</a></li>
                </ul>
            </div>
            
            <!-- Main Content -->
            <div class="main-content">
                <div class="content-header">
                    <h2>VOTERS DASHBOARD</h2>
                    <p>Welcome, <?php echo $voter_name; ?>! (Voter ID: <?php echo $_SESSION['voter_id_number']; ?>)</p>
                </div>
                
                <!-- Dashboard Statistics -->
                <div class="dashboard-cards">
                    <div class="stat-card">
                        <h3><?php echo $total_positions; ?></h3>
                        <p>ELECTIVE POSITIONS</p>
                    </div>
                    <div class="stat-card">
                        <h3><?php echo $total_candidates; ?></h3>
                        <p>TOTAL CANDIDATES</p>
                    </div>
                    <div class="stat-card">
                        <h3><?php echo $voter_votes; ?></h3>
                        <p>YOUR VOTES</p>
                    </div>
                    <div class="stat-card">
                        <h3><?php echo $time_left; ?></h3>
                        <p>TIME LEFT</p>
                    </div>
                </div>
                
                <!-- Candidate Categories -->
                <div class="card">
                    <div class="card-header">
                        <h3>CANDIDATE CATEGORIES</h3>
                    </div>
                    <?php if ($active_positions->num_rows > 0): ?>
                        <?php while ($position = $active_positions->fetch_assoc()): 
                            // Check if voter has already voted in this position
                            $has_voted = $conn->query("SELECT COUNT(*) as count FROM votes WHERE voter_id = $voter_id AND position_id = ".$position['id'])->fetch_assoc()['count'] > 0;
                            // Get candidate count
                            $candidate_count = $conn->query("SELECT COUNT(*) as count FROM candidates WHERE position_id = ".$position['id'])->fetch_assoc()['count'];
                        ?>
                        <div class="candidate-item">
                            <div class="candidate-info">
                                <h4><?php echo $position['title']; ?></h4>
                                <p><?php echo $position['description']; ?></p>
                                <p><strong>Election:</strong> <?php echo $position['election_title']; ?></p>
                                <p><strong>Candidates:</strong> <?php echo $candidate_count; ?></p>
                                <p><strong>Status:</strong> 
                                    <?php if ($has_voted): ?>
                                        <span style="color: var(--green);"><i class="fas fa-check"></i> Voted</span>
                                    <?php else: ?>
                                        <span style="color: var(--maroon);"><i class="fas fa-clock"></i> Not Voted</span>
                                    <?php endif; ?>
                                </p>
                            </div>
                            <div class="candidate-actions">
                                <?php if (!$has_voted): ?>
                                    <a href="vote.php?position=<?php echo $position['id']; ?>" class="btn btn-success">
                                        <i class="fas fa-vote-yea"></i> VOTE NOW
                                    </a>
                                <?php else: ?>
                                    <button class="btn btn-warning" disabled>
                                        <i class="fas fa-check"></i> ALREADY VOTED
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p>No active positions available at the moment. Please check back later.</p>
                    <?php endif; ?>
                </div>
                
                <!-- Recent Activity -->
                <div class="card">
                    <div class="card-header">
                        <h3>VOTING INFORMATION</h3>
                    </div>
                    <div style="padding: 1rem;">
                        <h4 style="color: var(--maroon); margin-bottom: 1rem;">How to Vote:</h4>
                        <ol style="color: var(--dark-gray); line-height: 1.8;">
                            <li>Select an election from the categories above</li>
                            <li>Review all candidates for that position</li>
                            <li>Choose your preferred candidate</li>
                            <li>Confirm your vote</li>
                            <li>Your vote will be securely recorded</li>
                        </ol>
                        
                        <div style="margin-top: 2rem; padding: 1rem; background: var(--light-gray); border-radius: 8px;">
                            <h5 style="color: var(--maroon); margin-bottom: 0.5rem;">
                                <i class="fas fa-info-circle"></i> Important Notice:
                            </h5>
                            <p style="margin: 0; color: var(--dark-gray);">
                                You can only vote once per election. Once you cast your vote, it cannot be changed. 
                                Please make your decision carefully before voting.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
