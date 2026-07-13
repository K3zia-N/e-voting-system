<?php
session_start();
include 'config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin-login.php');
    exit();
}

// Handle create election
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_election'])) {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    
    $sql = "INSERT INTO elections (title, description, start_date, end_date) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssss", $title, $description, $start_date, $end_date);
    
    if ($stmt->execute()) {
        $success = "Election created successfully!";
    } else {
        $error = "Error creating election!";
    }
}

// Handle delete election
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $sql = "DELETE FROM elections WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $success = "Election deleted successfully!";
    } else {
        $error = "Error deleting election!";
    }
}

// Get all elections
$elections = $conn->query("SELECT * FROM elections ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Elections - Voting System</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-vote-yea"></i> MANAGE ELECTIONS</h1>
    </div>
    
    <div class="container">
        <div class="layout-grid">
            <!-- Sidebar -->
            <div class="sidebar">
                <ul class="sidebar-nav">
                    <li><a href="admin-dashboard.php"><i class="fas fa-tachometer-alt"></i> ADMIN PANEL</a></li>
                    <li><a href="manage-elections.php" class="active"><i class="fas fa-vote-yea"></i> ELECTION</a></li>
                    <li><a href="manage-candidates.php"><i class="fas fa-users"></i> CANDIDATES</a></li>
                    <li><a href="manage-voters.php"><i class="fas fa-user-check"></i> VOTERS</a></li>
                    <li><a href="view-results.php"><i class="fas fa-chart-bar"></i> RESULTS</a></li>
                    <li><a href="fraud-monitoring.php"><i class="fas fa-shield-alt"></i> FRAUD ALERTS</a></li>
                    <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> LOGOUT</a></li>
                </ul>
            </div>
            
            <!-- Main Content -->
            <div class="main-content">
                <div class="content-header">
                    <h2>MANAGE ELECTIONS</h2>
                    <button class="btn btn-primary" onclick="document.getElementById('createElectionForm').style.display='block'">
                        <i class="fas fa-plus"></i> CREATE ELECTION
                    </button>
                </div>
                
                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <!-- Create Election Form -->
                <div id="createElectionForm" class="card" style="display: none;">
                    <div class="card-header">
                        <h3>Create New Election</h3>
                    </div>
                    <form method="POST" action="">
                        <input type="hidden" name="create_election" value="1">
                        <div class="form-group">
                            <label for="title">Election Title</label>
                            <input type="text" id="title" name="title" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" class="form-control" rows="3"></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="start_date">Start Date</label>
                            <input type="datetime-local" id="start_date" name="start_date" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="end_date">End Date</label>
                            <input type="datetime-local" id="end_date" name="end_date" class="form-control" required>
                        </div>
                        
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-save"></i> Create Election
                        </button>
                        <button type="button" class="btn btn-danger" onclick="document.getElementById('createElectionForm').style.display='none'">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                    </form>
                </div>
                
                <!-- Elections List -->
                <div class="card">
                    <div class="card-header">
                        <h3>Elections List</h3>
                    </div>
                    <?php if ($elections->num_rows > 0): ?>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Description</th>
                                    <th>Status</th>
                                    <th>Start Date</th>
                                    <th>End Date</th>
                                    <th>Total Votes</th>
                                    <th>Turnout Rate</th>
                                    <th>Candidates</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($election = $elections->fetch_assoc()): 
                                    // Get vote count for this election
                                    $vote_count = $conn->query("SELECT COUNT(*) as count FROM votes WHERE election_id = ".$election['id'])->fetch_assoc()['count'];
                                    // Get candidate count for this election
                                    $candidate_count = $conn->query("SELECT COUNT(*) as count FROM candidates WHERE election_id = ".$election['id'])->fetch_assoc()['count'];
                                    // Calculate turnout rate
                                    $total_voters = $conn->query("SELECT COUNT(*) as count FROM voters")->fetch_assoc()['count'];
                                    $turnout_rate = $total_voters > 0 ? round(($vote_count / $total_voters) * 100, 1) : 0;
                                ?>
                                <tr>
                                    <td><strong><?php echo $election['title']; ?></strong></td>
                                    <td><?php echo substr($election['description'], 0, 50) . '...'; ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo $election['status']; ?>">
                                            <?php echo ucfirst($election['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M j, Y H:i', strtotime($election['start_date'])); ?></td>
                                    <td><?php echo date('M j, Y H:i', strtotime($election['end_date'])); ?></td>
                                    <td><?php echo $vote_count; ?></td>
                                    <td><?php echo $turnout_rate; ?>%</td>
                                    <td><?php echo $candidate_count; ?></td>
                                    <td>
                                        <a href="edit-election.php?id=<?php echo $election['id']; ?>" class="icon-btn edit-icon" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="manage-candidates.php?election=<?php echo $election['id']; ?>" class="icon-btn" style="color: var(--green);" title="Manage Candidates">
                                            <i class="fas fa-users"></i>
                                        </a>
                                        <a href="manage-elections.php?delete=<?php echo $election['id']; ?>" class="icon-btn delete-icon" title="Delete" onclick="return confirm('Are you sure you want to delete this election?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p>No elections found. Click "CREATE ELECTION" to add your first election.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <style>
        .badge {
            padding: 0.25rem 0.5rem;
            border-radius: 0.25rem;
            font-size: 0.875rem;
            font-weight: 600;
        }
        .badge-active {
            background: var(--green);
            color: white;
        }
        .badge-upcoming {
            background: var(--yellow);
            color: var(--maroon);
        }
        .badge-ended {
            background: var(--dark-gray);
            color: white;
        }
    </style>
</body>
</html>
