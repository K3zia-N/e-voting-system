<?php
session_start();
include 'config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin-login.php');
    exit();
}

// Handle create voter
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_voter'])) {
    $voter_id = $_POST['voter_id'];
    $name = $_POST['name'];
    $email = $_POST['email'];
    
    $sql = "INSERT INTO voters (voter_id, name, email) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $voter_id, $name, $email);
    
    if ($stmt->execute()) {
        $success = "Voter added successfully!";
    } else {
        $error = "Error adding voter: " . $conn->error;
    }
}

// Handle delete voter
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $sql = "DELETE FROM voters WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $success = "Voter deleted successfully!";
    } else {
        $error = "Error deleting voter!";
    }
}

// Get all voters
$voters = $conn->query("SELECT * FROM voters ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Voters - Voting System</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-user-check"></i> MANAGE VOTERS</h1>
    </div>
    
    <div class="container">
        <div class="layout-grid">
            <!-- Sidebar -->
            <div class="sidebar">
                <ul class="sidebar-nav">
                    <li><a href="admin-dashboard.php"><i class="fas fa-tachometer-alt"></i> ADMIN PANEL</a></li>
                    <li><a href="manage-elections.php"><i class="fas fa-vote-yea"></i> ELECTION</a></li>
                    <li><a href="manage-candidates.php"><i class="fas fa-users"></i> CANDIDATES</a></li>
                    <li><a href="manage-voters.php" class="active"><i class="fas fa-user-check"></i> VOTERS</a></li>
                    <li><a href="view-results.php"><i class="fas fa-chart-bar"></i> RESULTS</a></li>
                    <li><a href="fraud-monitoring.php"><i class="fas fa-shield-alt"></i> FRAUD ALERTS</a></li>
                    <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> LOGOUT</a></li>
                </ul>
            </div>
            
            <!-- Main Content -->
            <div class="main-content">
                <div class="content-header">
                    <h2>MANAGE VOTERS</h2>
                    <button class="btn btn-primary" onclick="document.getElementById('createVoterForm').style.display='block'">
                        <i class="fas fa-plus"></i> ADD VOTER
                    </button>
                </div>
                
                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <!-- Create Voter Form -->
                <div id="createVoterForm" class="card" style="display: none;">
                    <div class="card-header">
                        <h3>Add New Voter</h3>
                    </div>
                    <form method="POST" action="">
                        <input type="hidden" name="create_voter" value="1">
                        <div class="form-group">
                            <label for="voter_id">Voter ID</label>
                            <input type="text" id="voter_id" name="voter_id" class="form-control" placeholder="e.g., V001" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="name">Full Name</label>
                            <input type="text" id="name" name="name" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" class="form-control">
                        </div>
                        
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-save"></i> Add Voter
                        </button>
                        <button type="button" class="btn btn-danger" onclick="document.getElementById('createVoterForm').style.display='none'">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                    </form>
                </div>
                
                <!-- Voters List -->
                <div class="card">
                    <div class="card-header">
                        <h3>Voters List</h3>
                    </div>
                    <?php if ($voters->num_rows > 0): ?>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Voter ID</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Voting Status</th>
                                    <th>Registration Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($voter = $voters->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo $voter['voter_id']; ?></strong></td>
                                    <td><?php echo $voter['name']; ?></td>
                                    <td><?php echo $voter['email'] ?: 'N/A'; ?></td>
                                    <td>
                                        <?php if ($voter['has_voted']): ?>
                                            <span class="badge badge-success" style="background: var(--green); color: white;">
                                                <i class="fas fa-check"></i> Voted
                                            </span>
                                        <?php else: ?>
                                            <span class="badge badge-warning" style="background: var(--yellow); color: var(--maroon);">
                                                <i class="fas fa-clock"></i> Not Voted
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($voter['created_at'])); ?></td>
                                    <td>
                                        <a href="edit-voter.php?id=<?php echo $voter['id']; ?>" class="icon-btn edit-icon" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="manage-voters.php?delete=<?php echo $voter['id']; ?>" class="icon-btn delete-icon" title="Delete" onclick="return confirm('Are you sure you want to delete this voter?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p>No voters found. Click "ADD VOTER" to add your first voter.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
