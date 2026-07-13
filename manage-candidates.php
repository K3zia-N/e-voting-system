<?php
session_start();
include 'config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin-login.php');
    exit();
}

// Handle create candidate
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_candidate'])) {
    $position_id = isset($_POST['position_id']) ? (int)$_POST['position_id'] : 0;
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $description = isset($_POST['description']) ? trim($_POST['description']) : '';

    // Validation
    if ($position_id <= 0) {
        $error = "Please select a valid position.";
    } elseif ($name === '') {
        $error = "Please enter a candidate name.";
    } elseif (strlen($name) > 100) {
        $error = "Candidate name must be 100 characters or fewer.";
    } else {
        // Determine whether candidates table requires an election_id column
        $requires_election = false;
        $colCheck = $conn->query("SHOW COLUMNS FROM candidates LIKE 'election_id'");
        if ($colCheck && $colCheck->num_rows > 0) {
            $requires_election = true;
        }

        if ($requires_election) {
            // fetch election_id for the selected position
            $posStmt = $conn->prepare('SELECT election_id FROM positions WHERE id = ?');
            $posStmt->bind_param('i', $position_id);
            $posStmt->execute();
            $posRes = $posStmt->get_result();
            $posRow = $posRes->fetch_assoc();
            $posStmt->close();
            $election_id_for_candidate = $posRow ? (int)$posRow['election_id'] : 0;

            $sql = "INSERT INTO candidates (position_id, election_id, name, description) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            if ($stmt === false) {
                log_error("Prepare failed (insert candidate): " . $conn->error . " | SQL: " . $sql);
                $cols = $conn->query("SHOW COLUMNS FROM candidates");
                if ($cols) {
                    $colNames = [];
                    while ($col = $cols->fetch_assoc()) {
                        $colNames[] = $col['Field'];
                    }
                    log_error("candidates columns: " . implode(', ', $colNames));
                }
                $error = "Unable to add candidate right now. Contact the administrator.";
            } else {
                $stmt->bind_param("iiss", $position_id, $election_id_for_candidate, $name, $description);
                if ($stmt->execute()) {
                    $position_param = $position_id ? '?position=' . $position_id : '';
                    header('Location: manage-candidates.php' . $position_param);
                    exit();
                } else {
                    log_error("Execute failed (insert candidate): " . $stmt->error . " | SQL: " . $sql);
                    $error = "Unable to add candidate right now. Contact the administrator.";
                }
            }
        } else {
            $sql = "INSERT INTO candidates (position_id, name, description) VALUES (?, ?, ?)";
            $stmt = $conn->prepare($sql);
            if ($stmt === false) {
                log_error("Prepare failed (insert candidate): " . $conn->error . " | SQL: " . $sql);
                $cols = $conn->query("SHOW COLUMNS FROM candidates");
                if ($cols) {
                    $colNames = [];
                    while ($col = $cols->fetch_assoc()) {
                        $colNames[] = $col['Field'];
                    }
                    log_error("candidates columns: " . implode(', ', $colNames));
                }
                $error = "Unable to add candidate right now. Contact the administrator.";
            } else {
                $stmt->bind_param("iss", $position_id, $name, $description);
                if ($stmt->execute()) {
                    $position_param = $position_id ? '?position=' . $position_id : '';
                    header('Location: manage-candidates.php' . $position_param);
                    exit();
                } else {
                    log_error("Execute failed (insert candidate): " . $stmt->error . " | SQL: " . $sql);
                    $error = "Unable to add candidate right now. Contact the administrator.";
                }
            }
        }
    }
}

// Handle delete candidate
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $sql = "DELETE FROM candidates WHERE id = ?";
    $id = (int)$id;
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        log_error("Prepare failed (delete candidate): " . $conn->error . " | SQL: " . $sql);
        $error = "Unable to delete candidate right now. Contact the administrator.";
    } else {
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $success = "Candidate deleted successfully!";
        } else {
            log_error("Execute failed (delete candidate): " . $stmt->error . " | SQL: " . $sql);
            $error = "Unable to delete candidate right now. Contact the administrator.";
        }
    }
}

// Get filter position ID
$filter_position = isset($_GET['position']) ? $_GET['position'] : '';

// Get all positions for dropdown (load into array to avoid result pointer issues)
$positions_res = $conn->query("SELECT p.*, e.title as election_title FROM positions p JOIN elections e ON p.election_id = e.id ORDER BY e.title, p.title");
$positions = [];
if ($positions_res) {
    while ($pos = $positions_res->fetch_assoc()) {
        $positions[] = $pos;
    }
}

// Get candidates
$sql = "SELECT c.*, p.title as position_title, e.title as election_title FROM candidates c JOIN positions p ON c.position_id = p.id JOIN elections e ON p.election_id = e.id";
if ($filter_position) {
    $sql .= " WHERE c.position_id = ?";
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        log_error("Prepare failed (filter candidates): " . $conn->error . " | SQL: " . $sql);
        // Log actual columns in candidates and positions tables to help debugging
        $cols = $conn->query("SHOW COLUMNS FROM candidates");
        if ($cols) {
            $colNames = [];
            while ($col = $cols->fetch_assoc()) {
                $colNames[] = $col['Field'];
            }
            log_error("candidates columns: " . implode(', ', $colNames));
        } else {
            log_error("SHOW COLUMNS (candidates) failed: " . $conn->error);
        }
        $cols2 = $conn->query("SHOW COLUMNS FROM positions");
        if ($cols2) {
            $colNames2 = [];
            while ($col = $cols2->fetch_assoc()) {
                $colNames2[] = $col['Field'];
            }
            log_error("positions columns: " . implode(', ', $colNames2));
        } else {
            log_error("SHOW COLUMNS (positions) failed: " . $conn->error);
        }
        $error = "Unable to filter candidates right now.";
        // Fallback to unfiltered list
        $candidates = $conn->query("SELECT c.*, p.title as position_title, e.title as election_title FROM candidates c JOIN positions p ON c.position_id = p.id JOIN elections e ON p.election_id = e.id");
    } else {
        $fp_int = (int)$filter_position;
        $stmt->bind_param("i", $fp_int);
        $stmt->execute();
        $candidates = $stmt->get_result();
    }
} else {
    $candidates = $conn->query($sql);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Candidates - Voting System</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-users"></i> MANAGE CANDIDATES</h1>
    </div>
    
    <div class="container">
        <div class="layout-grid">
            <!-- Sidebar -->
            <div class="sidebar">
                <ul class="sidebar-nav">
                    <li><a href="admin-dashboard.php"><i class="fas fa-tachometer-alt"></i> ADMIN PANEL</a></li>
                    <li><a href="manage-elections.php"><i class="fas fa-vote-yea"></i> ELECTION</a></li>
                    <li><a href="manage-positions.php"><i class="fas fa-list"></i> POSITIONS</a></li>
                    <li><a href="manage-candidates.php" class="active"><i class="fas fa-users"></i> CANDIDATES</a></li>
                    <li><a href="manage-voters.php"><i class="fas fa-user-check"></i> VOTERS</a></li>
                    <li><a href="view-results.php"><i class="fas fa-chart-bar"></i> RESULTS</a></li>
                    <li><a href="fraud-monitoring.php"><i class="fas fa-shield-alt"></i> FRAUD ALERTS</a></li>
                    <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> LOGOUT</a></li>
                </ul>
            </div>
            
            <!-- Main Content -->
            <div class="main-content">
                <div class="content-header">
                    <h2>MANAGE CANDIDATES</h2>
                    <button class="btn btn-primary" onclick="document.getElementById('createCandidateForm').style.display='block'">
                        <i class="fas fa-plus"></i> ADD CANDIDATE
                    </button>
                </div>
                
                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <!-- Filter by Position -->
                <div class="card">
                    <div class="card-header">
                        <h3>Filter by Position</h3>
                    </div>
                    <form method="GET" action="">
                        <div class="form-group">
                            <label for="filter_position">Select Position</label>
                            <select id="filter_position" name="position" class="form-control" onchange="this.form.submit()">
                                <option value="">All Positions</option>
                                        <?php foreach ($positions as $position): ?>
                                        <option value="<?php echo $position['id']; ?>" <?php echo $filter_position == $position['id'] ? 'selected' : ''; ?>>
                                            <?php echo $position['title']; ?> (<?php echo $position['election_title']; ?>)
                                        </option>
                                        <?php endforeach; ?>
                            </select>
                        </div>
                    </form>
                </div>
                
                <!-- Create Candidate Form -->
                <div id="createCandidateForm" class="card" style="display: none;">
                    <div class="card-header">
                        <h3>Add New Candidate</h3>
                    </div>
                    <form method="POST" action="">
                        <input type="hidden" name="create_candidate" value="1">
                        <div class="form-group">
                            <label for="position_id">Position</label>
                            <select id="position_id" name="position_id" class="form-control" required>
                                <option value="">Select Position</option>
                                <?php foreach ($positions as $position): ?>
                                <option value="<?php echo $position['id']; ?>" <?php echo $filter_position == $position['id'] ? 'selected' : ''; ?>>
                                    <?php echo $position['title']; ?> (<?php echo $position['election_title']; ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="name">Candidate Name</label>
                            <input type="text" id="name" name="name" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" class="form-control" rows="3"></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-save"></i> Add Candidate
                        </button>
                        <button type="button" class="btn btn-danger" onclick="document.getElementById('createCandidateForm').style.display='none'">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                    </form>
                </div>
                
                <!-- Candidates List -->
                <div class="card">
                    <div class="card-header">
                        <h3>Candidates List</h3>
                    </div>
                    <?php if ($candidates->num_rows > 0): ?>
                        <?php while ($candidate = $candidates->fetch_assoc()): 
                            // Get vote count for this candidate
                            $vote_count = $conn->query("SELECT COUNT(*) as count FROM votes WHERE candidate_id = ".$candidate['id'])->fetch_assoc()['count'];
                        ?>
                        <div class="candidate-item">
                            <div class="candidate-info">
                                <h4><?php echo $candidate['name']; ?></h4>
                                <p><strong>Position:</strong> <?php echo $candidate['position_title']; ?></p>
                                <p><strong>Election:</strong> <?php echo $candidate['election_title']; ?></p>
                                <p><?php echo $candidate['description']; ?></p>
                            </div>
                            <div class="candidate-actions">
                                <button class="btn btn-warning btn-sm" onclick="showVotes(<?php echo $candidate['id']; ?>)">
                                    <i class="fas fa-chart-bar"></i> Current Votes: <?php echo $vote_count; ?>
                                </button>
                                <a href="edit-candidate.php?id=<?php echo $candidate['id']; ?>" class="icon-btn edit-icon" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="manage-candidates.php?delete=<?php echo $candidate['id']; ?>" class="icon-btn delete-icon" title="Delete" onclick="return confirm('Are you sure you want to delete this candidate?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p>No candidates found. Click "ADD CANDIDATE" to add your first candidate.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function showVotes(candidateId) {
            // This could open a modal showing detailed vote information
            alert('Vote details for candidate ID: ' + candidateId);
        }
    </script>
</body>
</html>
