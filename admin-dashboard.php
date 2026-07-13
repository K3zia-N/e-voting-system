<?php
session_start();
include 'config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin-login.php');
    exit();
}

// Get dashboard statistics
$total_voters = $conn->query("SELECT COUNT(*) as count FROM voters")->fetch_assoc()['count'];
$total_candidates = $conn->query("SELECT COUNT(*) as count FROM candidates")->fetch_assoc()['count'];
$total_elections = $conn->query("SELECT COUNT(*) as count FROM elections")->fetch_assoc()['count'];
$total_positions = $conn->query("SELECT COUNT(*) as count FROM positions")->fetch_assoc()['count'];
$total_votes = $conn->query("SELECT COUNT(*) as count FROM votes")->fetch_assoc()['count'];

// Get recent elections
$recent_elections = $conn->query("SELECT * FROM elections ORDER BY created_at DESC LIMIT 5");

// Get recent candidates with position info
$recent_candidates = $conn->query("SELECT c.*, p.title as position_title, e.title as election_title FROM candidates c JOIN positions p ON c.position_id = p.id JOIN elections e ON p.election_id = e.id ORDER BY c.created_at DESC LIMIT 5");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Voting System</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-user-shield"></i> ADMIN PANEL</h1>
    </div>
    
    <div class="container">
        <div class="layout-grid">
            <!-- Sidebar -->
            <div class="sidebar">
                <ul class="sidebar-nav">
                    <li><a href="admin-dashboard.php" class="active"><i class="fas fa-tachometer-alt"></i> ADMIN PANEL</a></li>
                    <li><a href="manage-elections.php"><i class="fas fa-vote-yea"></i> ELECTION</a></li>
                    <li><a href="manage-positions.php"><i class="fas fa-list"></i> POSITIONS</a></li>
                    <li><a href="manage-candidates.php"><i class="fas fa-users"></i> CANDIDATES</a></li>
                    <li><a href="manage-voters.php"><i class="fas fa-user-check"></i> VOTERS</a></li>
                    <li><a href="manage-admins.php"><i class="fas fa-user-cog"></i> ADMINS</a></li>
                    <li><a href="view-results.php"><i class="fas fa-chart-bar"></i> RESULTS</a></li>
                    <li><a href="fraud-monitoring.php"><i class="fas fa-shield-alt"></i> FRAUD ALERTS</a></li>
                    <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> LOGOUT</a></li>
                </ul>
            </div>
            
            <!-- Main Content -->
            <div class="main-content">
                <div class="content-header">
                    <h2>ADMIN DASHBOARD</h2>
                    <p>Welcome back, <?php echo $_SESSION['admin_username']; ?>!</p>
                </div>
                
                <!-- Dashboard Statistics -->
                <div class="dashboard-cards">
                    <div class="stat-card">
                        <h3><?php echo $total_voters; ?></h3>
                        <p>Total Voters</p>
                    </div>
                    <div class="stat-card">
                        <h3><?php echo $total_elections; ?></h3>
                        <p>Total Elections</p>
                    </div>
                    <div class="stat-card">
                        <h3><?php echo $total_positions; ?></h3>
                        <p>Total Positions</p>
                    </div>
                    <div class="stat-card">
                        <h3><?php echo $total_candidates; ?></h3>
                        <p>Total Candidates</p>
                    </div>
                    <div class="stat-card">
                        <h3><?php echo $total_votes; ?></h3>
                        <p>Total Votes Cast</p>
                    </div>
                </div>
                
                <!-- Recent Elections -->
                <div class="card">
                    <div class="card-header">
                        <h3>Recent Elections</h3>
                    </div>
                    <?php if ($recent_elections->num_rows > 0): ?>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Status</th>
                                    <th>Start Date</th>
                                    <th>End Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($election = $recent_elections->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $election['title']; ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo $election['status']; ?>">
                                            <?php echo ucfirst($election['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($election['start_date'])); ?></td>
                                    <td><?php echo date('M j, Y', strtotime($election['end_date'])); ?></td>
                                    <td>
                                        <a href="edit-election.php?id=<?php echo $election['id']; ?>" class="btn btn-sm btn-warning">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p>No elections found. <a href="manage-elections.php">Create your first election</a>.</p>
                    <?php endif; ?>
                </div>
                
                <!-- Recent Candidates -->
                <div class="card">
                    <div class="card-header">
                        <h3>Recent Candidates</h3>
                    </div>
                    <?php if ($recent_candidates->num_rows > 0): ?>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Position</th>
                                    <th>Election</th>
                                    <th>Added Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($candidate = $recent_candidates->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $candidate['name']; ?></td>
                                    <td><?php echo $candidate['position_title']; ?></td>
                                    <td><?php echo $candidate['election_title']; ?></td>
                                    <td><?php echo date('M j, Y', strtotime($candidate['created_at'])); ?></td>
                                    <td>
                                        <a href="edit-candidate.php?id=<?php echo $candidate['id']; ?>" class="btn btn-sm btn-warning">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        <a href="delete-candidate.php?id=<?php echo $candidate['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">
                                            <i class="fas fa-trash"></i> Delete
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p>No candidates found. <a href="manage-candidates.php">Add your first candidate</a>.</p>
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
