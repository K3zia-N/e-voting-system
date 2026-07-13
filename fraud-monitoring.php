<?php
session_start();
include 'config.php';

// Only accessible to logged-in admins
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin-login.php');
    exit();
}

// Handle status updates (investigating / dismissed / resolved).
// Admins review and decide - this page never blocks votes or voters itself.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_status' && isset($_POST['alert_id'], $_POST['status'])) {
        $alert_id = (int)$_POST['alert_id'];
        $status = $_POST['status'];
        $allowed = ['new', 'investigating', 'dismissed', 'resolved'];
        if (in_array($status, $allowed, true)) {
            $stmt = $conn->prepare("UPDATE fraud_alerts SET status = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?");
            $stmt->bind_param('sii', $status, $_SESSION['admin_id'], $alert_id);
            $stmt->execute();
            $stmt->close();
        }
    } elseif ($_POST['action'] === 'run_scan') {
        // Best-effort: trigger the ADK fraud agent's scan script if the
        // PHP process is allowed to shell out. If shell_exec is disabled
        // (common on shared hosting), this silently no-ops and the admin
        // can run fraud-agent/run_scan.py manually or via cron instead.
        if (function_exists('shell_exec')) {
           $script = escapeshellarg(__DIR__ . '/fraud_agent/run_scan.py');
            @shell_exec("python3 $script > " . escapeshellarg(__DIR__ . '/logs/fraud_scan.log') . " 2>&1 &");
            $scan_message = "Scan triggered. Refresh in a minute to see new alerts.";
        } else {
            $scan_message = "Automatic scan trigger isn't available on this server. Run fraud-agent/run_scan.py manually or schedule it via cron.";
        }
    }
}

// Filters
$status_filter = isset($_GET['status']) && $_GET['status'] !== 'all' ? $_GET['status'] : null;
$severity_filter = isset($_GET['severity']) && $_GET['severity'] !== 'all' ? $_GET['severity'] : null;

$where = [];
$types = '';
$params = [];
if ($status_filter) { $where[] = 'status = ?'; $types .= 's'; $params[] = $status_filter; }
if ($severity_filter) { $where[] = 'severity = ?'; $types .= 's'; $params[] = $severity_filter; }
$where_sql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$sql = "SELECT fa.*, a.username as reviewed_by_username
        FROM fraud_alerts fa
        LEFT JOIN admins a ON fa.reviewed_by = a.id
        $where_sql
        ORDER BY FIELD(fa.status,'new','investigating','resolved','dismissed'), fa.severity = 'high' DESC, fa.created_at DESC
        LIMIT 200";
$stmt = $conn->prepare($sql);
if ($params) { $stmt->bind_param($types, ...$params); }
$stmt->execute();
$alerts = $stmt->get_result();

$counts = $conn->query("SELECT status, COUNT(*) as c FROM fraud_alerts GROUP BY status")->fetch_all(MYSQLI_ASSOC);
$status_counts = ['new' => 0, 'investigating' => 0, 'resolved' => 0, 'dismissed' => 0];
foreach ($counts as $row) { $status_counts[$row['status']] = (int)$row['c']; }

$last_scan = $conn->query("SELECT MAX(created_at) as t FROM fraud_alerts")->fetch_assoc()['t'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fraud Monitoring - Voting System</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .alert-card { border: 1px solid #eee; border-radius: 10px; padding: 1rem 1.25rem; margin-bottom: 1rem; border-left: 6px solid #ccc; }
        .alert-card.sev-high { border-left-color: #c0392b; }
        .alert-card.sev-medium { border-left-color: #e08e0b; }
        .alert-card.sev-low { border-left-color: #2e86c1; }
        .badge { display: inline-block; padding: .2rem .6rem; border-radius: 999px; font-size: .75rem; font-weight: 600; text-transform: uppercase; }
        .badge-high { background: #fdecea; color: #c0392b; }
        .badge-medium { background: #fff4e0; color: #b06b00; }
        .badge-low { background: #e8f2fb; color: #2e86c1; }
        .badge-new { background: #eee; color: #333; }
        .badge-investigating { background: #e0ecff; color: #1a4fbf; }
        .badge-resolved { background: #e2f7e6; color: #1c7a34; }
        .badge-dismissed { background: #f0f0f0; color: #888; }
        .stat-pill { display:inline-block; padding:.4rem .9rem; border-radius:8px; background:var(--light-gray); margin-right:.5rem; font-size:.9rem;}
        .alert-meta { font-size: .85rem; color: #666; margin-top: .4rem; }
        .alert-actions form { display:inline; }
        .alert-actions select, .alert-actions button { font-size:.85rem; padding:.3rem .5rem; margin-right:.4rem; }
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-shield-alt"></i> FRAUD MONITORING</h1>
    </div>

    <div class="container">
        <div class="layout-grid">
            <!-- Sidebar -->
            <div class="sidebar">
                <ul class="sidebar-nav">
                    <li><a href="admin-dashboard.php"><i class="fas fa-tachometer-alt"></i> ADMIN PANEL</a></li>
                    <li><a href="manage-elections.php"><i class="fas fa-vote-yea"></i> ELECTION</a></li>
                    <li><a href="manage-positions.php"><i class="fas fa-list"></i> POSITIONS</a></li>
                    <li><a href="manage-candidates.php"><i class="fas fa-users"></i> CANDIDATES</a></li>
                    <li><a href="manage-voters.php"><i class="fas fa-user-check"></i> VOTERS</a></li>
                    <li><a href="manage-admins.php"><i class="fas fa-user-cog"></i> ADMINS</a></li>
                    <li><a href="view-results.php"><i class="fas fa-chart-bar"></i> RESULTS</a></li>
                    <li><a href="fraud-monitoring.php" class="active"><i class="fas fa-shield-alt"></i> FRAUD ALERTS</a></li>
                    <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> LOGOUT</a></li>
                </ul>
            </div>

            <!-- Main Content -->
            <div class="main-content">
                <div class="content-header">
                    <h2>FRAUD MONITORING ASSISTANT</h2>
                    <p>AI-assisted review of login attempts and voting activity. Alerts are for investigation only &mdash;
                       nothing here automatically blocks voters or invalidates votes.</p>
                </div>

                <?php if (isset($scan_message)): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($scan_message); ?></div>
                <?php endif; ?>

                <div class="card">
                    <div class="card-body" style="padding:1rem;">
                        <span class="stat-pill"><i class="fas fa-exclamation-circle"></i> New: <?php echo $status_counts['new']; ?></span>
                        <span class="stat-pill"><i class="fas fa-search"></i> Investigating: <?php echo $status_counts['investigating']; ?></span>
                        <span class="stat-pill"><i class="fas fa-check"></i> Resolved: <?php echo $status_counts['resolved']; ?></span>
                        <span class="stat-pill"><i class="fas fa-times"></i> Dismissed: <?php echo $status_counts['dismissed']; ?></span>
                        <span class="stat-pill">Last alert: <?php echo $last_scan ? htmlspecialchars($last_scan) : 'never'; ?></span>

                        <form method="POST" style="float:right;">
                            <input type="hidden" name="action" value="run_scan">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-play"></i> Run Scan Now</button>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h3>Filters</h3></div>
                    <div style="padding:1rem;">
                        <form method="GET" style="display:flex; gap:1rem; flex-wrap:wrap; align-items:center;">
                            <label>Status:
                                <select name="status" onchange="this.form.submit()">
                                    <?php foreach (['all','new','investigating','resolved','dismissed'] as $s): ?>
                                        <option value="<?php echo $s; ?>" <?php echo ($status_filter ?? 'all') === $s ? 'selected' : ''; ?>><?php echo ucfirst($s); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label>Severity:
                                <select name="severity" onchange="this.form.submit()">
                                    <?php foreach (['all','high','medium','low'] as $s): ?>
                                        <option value="<?php echo $s; ?>" <?php echo ($severity_filter ?? 'all') === $s ? 'selected' : ''; ?>><?php echo ucfirst($s); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h3>Alerts</h3></div>
                    <div style="padding:1rem;">
                        <?php if ($alerts && $alerts->num_rows > 0): ?>
                            <?php while ($a = $alerts->fetch_assoc()): ?>
                                <div class="alert-card sev-<?php echo htmlspecialchars($a['severity']); ?>">
                                    <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:.5rem;">
                                        <div>
                                            <span class="badge badge-<?php echo htmlspecialchars($a['severity']); ?>"><?php echo htmlspecialchars($a['severity']); ?></span>
                                            <span class="badge badge-<?php echo htmlspecialchars($a['status']); ?>"><?php echo htmlspecialchars($a['status']); ?></span>
                                            <strong style="margin-left:.5rem;"><?php echo htmlspecialchars($a['title']); ?></strong>
                                        </div>
                                        <div class="alert-actions">
                                            <form method="POST">
                                                <input type="hidden" name="action" value="update_status">
                                                <input type="hidden" name="alert_id" value="<?php echo $a['id']; ?>">
                                                <select name="status">
                                                    <?php foreach (['new','investigating','resolved','dismissed'] as $s): ?>
                                                        <option value="<?php echo $s; ?>" <?php echo $a['status'] === $s ? 'selected' : ''; ?>><?php echo ucfirst($s); ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button type="submit" class="btn btn-secondary">Update</button>
                                            </form>
                                        </div>
                                    </div>
                                    <p style="margin:.6rem 0;"><?php echo nl2br(htmlspecialchars($a['description'])); ?></p>
                                    <div class="alert-meta">
                                        Category: <?php echo htmlspecialchars($a['category']); ?>
                                        <?php if ($a['related_identifier']): ?> &middot; Related to: <code><?php echo htmlspecialchars($a['related_identifier']); ?></code><?php endif; ?>
                                        &middot; Raised: <?php echo htmlspecialchars($a['created_at']); ?>
                                        <?php if ($a['reviewed_by_username']): ?> &middot; Last reviewed by <?php echo htmlspecialchars($a['reviewed_by_username']); ?><?php endif; ?>
                                    </div>
                                    <?php if (!empty($a['evidence'])): ?>
                                        <details style="margin-top:.5rem;">
                                            <summary style="cursor:pointer; color:var(--maroon);">View evidence</summary>
                                            <pre style="white-space:pre-wrap; background:#f8f8f8; padding:.75rem; border-radius:6px; font-size:.8rem;"><?php echo htmlspecialchars($a['evidence']); ?></pre>
                                        </details>
                                    <?php endif; ?>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p>No fraud alerts match these filters. Run a scan to check current activity, or set up
                               <code>fraud-agent/run_scan.py</code> on a schedule (e.g. every 15 minutes via cron) so
                               alerts appear automatically.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
