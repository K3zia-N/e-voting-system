<?php
session_start();
include 'config.php';

// Allow access to admins and voters; otherwise redirect
if (!isset($_SESSION['admin_id']) && !isset($_SESSION['voter_id'])) {
    header('Location: index.php');
    exit();
}

// Get elections with positions
$elections = $conn->query("SELECT * FROM elections ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Election Results - Voting System</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-chart-bar"></i> ELECTION RESULTS</h1>
    </div>

    <div class="container">
        <?php if ($elections->num_rows > 0): ?>
            <?php while ($election = $elections->fetch_assoc()): 
                // Get positions for this election
                $positions = $conn->query("SELECT * FROM positions WHERE election_id = ".$election['id']." ORDER BY title");
            ?>
            <div class="card">
                <div class="card-header">
                    <h3><?php echo htmlspecialchars($election['title']); ?> <small style="color:var(--dark-gray); font-weight:600;">(<?php echo ucfirst($election['status']); ?>)</small></h3>
                </div>
                <div style="padding:1rem;">
                    <p><?php echo htmlspecialchars($election['description']); ?></p>
                    
                    <?php if ($positions->num_rows > 0): ?>
                        <?php while ($position = $positions->fetch_assoc()): 
                            // Get candidates for this position
                            $candidates = $conn->query("SELECT * FROM candidates WHERE position_id = ".$position['id']." ORDER BY name");
                            // Get total votes for this position
                            $total_votes = $conn->query("SELECT COUNT(*) as count FROM votes WHERE position_id = ".$position['id'])->fetch_assoc()['count'];
                        ?>
                        <div style="margin-bottom: 2rem;">
                            <h4 style="color: var(--maroon); margin-bottom: 1rem;"><?php echo htmlspecialchars($position['title']); ?></h4>
                            <p style="margin-bottom: 1rem; color: var(--dark-gray);"><?php echo htmlspecialchars($position['description']); ?></p>
                            
                            <?php if ($candidates->num_rows > 0): ?>
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Candidate</th>
                                            <th>Votes</th>
                                            <th>Percentage</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($candidate = $candidates->fetch_assoc()): 
                                            $votes = $conn->query("SELECT COUNT(*) as count FROM votes WHERE candidate_id = ".$candidate['id'])->fetch_assoc()['count'];
                                            $percent = $total_votes > 0 ? round(($votes / $total_votes) * 100, 1) : 0;
                                        ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($candidate['name']); ?></td>
                                            <td><?php echo $votes; ?></td>
                                            <td><?php echo $percent; ?>%</td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                                <p style="margin-top: 0.5rem; color: var(--dark-gray);"><strong>Total votes for this position:</strong> <?php echo $total_votes; ?></p>
                            <?php else: ?>
                                <p>No candidates for this position.</p>
                            <?php endif; ?>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p>No positions found for this election.</p>
                    <?php endif; ?>
                </div>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p>No elections found.</p>
        <?php endif; ?>
    </div>
</body>
</html>
