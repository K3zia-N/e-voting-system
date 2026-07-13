<?php
session_start();
include 'config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin-login.php');
    exit();
}

// Handle create position
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_position'])) {
    $election_id = $_POST['election_id'];
    $title = $_POST['title'];
    $description = $_POST['description'];
    $max_candidates = $_POST['max_candidates'];
    
    $sql = "INSERT INTO positions (election_id, title, description, max_candidates) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("issi", $election_id, $title, $description, $max_candidates);
    
    if ($stmt->execute()) {
        $success = "Position created successfully!";
    } else {
        $error = "Error creating position!";
    }
}

// Handle delete position
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $sql = "DELETE FROM positions WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $success = "Position deleted successfully!";
    } else {
        $error = "Error deleting position!";
    }
}

// Get filter election ID
$filter_election = isset($_GET['election']) ? $_GET['election'] : '';

// Get all elections for dropdown
$elections = $conn->query("SELECT * FROM elections ORDER BY title");

// Get positions
$sql = "SELECT p.*, e.title as election_title FROM positions p JOIN elections e ON p.election_id = e.id";
if ($filter_election) {
    $sql .= " WHERE p.election_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $filter_election);
    $stmt->execute();
    $positions = $stmt->get_result();
} else {
    $positions = $conn->query($sql);
}

// Handle case where positions query fails (empty database)
if (!$positions) {
    $positions = false;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Positions - Voting System</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-list"></i> MANAGE POSITIONS</h1>
    </div>
    
    <div class="container">
        <div class="layout-grid">
            <!-- Sidebar -->
            <div class="sidebar">
                <ul class="sidebar-nav">
                    <li><a href="admin-dashboard.php"><i class="fas fa-tachometer-alt"></i> ADMIN PANEL</a></li>
                    <li><a href="manage-elections.php"><i class="fas fa-vote-yea"></i> ELECTION</a></li>
                    <li><a href="manage-positions.php" class="active"><i class="fas fa-list"></i> POSITIONS</a></li>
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
                    <h2>MANAGE POSITIONS</h2>
                    <button class="btn btn-primary" onclick="document.getElementById('createPositionForm').style.display='block'">
                        <i class="fas fa-plus"></i> CREATE POSITION
                    </button>
                </div>
                
                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <!-- Filter by Election -->
                <div class="card">
                    <div class="card-header">
                        <h3>Filter by Election</h3>
                    </div>
                    <form method="GET" action="">
                        <div class="form-group">
                            <label for="filter_election">Select Election</label>
                            <select id="filter_election" name="election" class="form-control" onchange="this.form.submit()">
                                <option value="">All Elections</option>
                                <?php if ($elections && $elections->num_rows > 0): ?>
                                    <?php while ($election = $elections->fetch_assoc()): ?>
                                    <option value="<?php echo $election['id']; ?>" <?php echo $filter_election == $election['id'] ? 'selected' : ''; ?>>
                                        <?php echo $election['title']; ?>
                                    </option>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <option value="" disabled>No elections available</option>
                                <?php endif; ?>
                            </select>
                        </div>
                    </form>
                </div>
                
                <!-- Create Position Form -->
                <div id="createPositionForm" class="card" style="display: none;">
                    <div class="card-header">
                        <h3>Create New Position</h3>
                    </div>
                    <form method="POST" action="">
                        <input type="hidden" name="create_position" value="1">
                        <div class="form-group">
                            <label for="election_id">Election</label>
                            <select id="election_id" name="election_id" class="form-control" required>
                                <option value="">Select Election</option>
                                <?php if ($elections && $elections->num_rows > 0): ?>
                                    <?php 
                                    // Reset elections result
                                    $elections->data_seek(0);
                                    while ($election = $elections->fetch_assoc()): 
                                    ?>
                                    <option value="<?php echo $election['id']; ?>" <?php echo $filter_election == $election['id'] ? 'selected' : ''; ?>>
                                        <?php echo $election['title']; ?>
                                    </option>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <option value="" disabled>No elections available - Please create an election first</option>
                                <?php endif; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="title">Position Title</label>
                            <input type="text" id="title" name="title" class="form-control" placeholder="e.g., President, Secretary" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" class="form-control" rows="3"></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="max_candidates">Maximum Candidates</label>
                            <input type="number" id="max_candidates" name="max_candidates" class="form-control" value="10" min="1" max="50">
                        </div>
                        
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-save"></i> Create Position
                        </button>
                        <button type="button" class="btn btn-danger" onclick="document.getElementById('createPositionForm').style.display='none'">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                    </form>
                </div>
                
                <!-- Positions List -->
                <div class="card">
                    <div class="card-header">
                        <h3>Positions List</h3>
                    </div>
                    <?php if ($positions && $positions->num_rows > 0): ?>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Position Title</th>
                                    <th>Election</th>
                                    <th>Description</th>
                                    <th>Max Candidates</th>
                                    <th>Current Candidates</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($position = $positions->fetch_assoc()): 
                                    // Get candidate count for this position
                                    $candidate_count_result = $conn->query("SELECT COUNT(*) as count FROM candidates WHERE position_id = ".$position['id']);
                                    $candidate_count = $candidate_count_result ? $candidate_count_result->fetch_assoc()['count'] : 0;
                                ?>
                                <tr>
                                    <td><strong><?php echo $position['title']; ?></strong></td>
                                    <td><?php echo $position['election_title']; ?></td>
                                    <td><?php echo substr($position['description'], 0, 50) . '...'; ?></td>
                                    <td><?php echo $position['max_candidates']; ?></td>
                                    <td><?php echo $candidate_count; ?></td>
                                    <td>
                                        <a href="manage-candidates.php?position=<?php echo $position['id']; ?>" class="btn btn-sm btn-primary">
                                            <i class="fas fa-users"></i> Manage Candidates
                                        </a>
                                        <a href="manage-positions.php?delete=<?php echo $position['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this position?')">
                                            <i class="fas fa-trash"></i> Delete
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p>No positions found. Click "CREATE POSITION" to add your first position.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
