<?php
session_start();
include 'config.php';

// Only accessible to logged-in admins
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin-login.php');
    exit();
}

// Handle add admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if ($username === '' || $password === '') {
        $error = 'Username and password are required.';
    } else {
        // check uniqueness
        $stmt = $conn->prepare('SELECT id FROM admins WHERE username = ?');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res->num_rows > 0) {
            $error = 'Username already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins = $conn->prepare('INSERT INTO admins (username, password) VALUES (?, ?)');
            $ins->bind_param('ss', $username, $hash);
            if ($ins->execute()) {
                $success = 'Admin account created.';
            } else {
                $error = 'Unable to create admin account.';
            }
            $ins->close();
        }
        $stmt->close();
    }
}

// Handle delete admin
if (isset($_GET['delete_id'])) {
    $delete_id = (int)$_GET['delete_id'];
    // Prevent deleting yourself
    if ($delete_id === (int)$_SESSION['admin_id']) {
        $error = 'You cannot delete your own account while logged in.';
    } else {
        $del = $conn->prepare('DELETE FROM admins WHERE id = ?');
        $del->bind_param('i', $delete_id);
        if ($del->execute()) {
            $success = 'Admin account deleted.';
        } else {
            $error = 'Unable to delete admin account.';
        }
        $del->close();
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change') {
    $change_id = isset($_POST['admin_id']) ? (int)$_POST['admin_id'] : 0;
    $new_password = isset($_POST['new_password']) ? $_POST['new_password'] : '';

    if ($change_id <= 0 || $new_password === '') {
        $error = 'Invalid request. Please provide a new password.';
    } else {
        $hash = password_hash($new_password, PASSWORD_DEFAULT);
        $upd = $conn->prepare('UPDATE admins SET password = ? WHERE id = ?');
        $upd->bind_param('si', $hash, $change_id);
        if ($upd->execute()) {
            $success = 'Password updated successfully.';
        } else {
            $error = 'Unable to update password.';
        }
        $upd->close();
    }
}

// Fetch admins (include password hash for optional display)
$admins = $conn->query('SELECT id, username, password, created_at FROM admins ORDER BY created_at DESC');

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Admins - Voting System</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-user-shield"></i> MANAGE ADMINS</h1>
    </div>
    <div class="container">
        <div class="card">
            <div class="card-header">
                <h3>Create New Admin</h3>
            </div>
            <?php if (isset($error)): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            <div class="card-body">
                <form method="POST" action="">
                    <input type="hidden" name="action" value="add">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Create Admin</button>
                </form>
            </div>
        </div>

        <div class="card" style="margin-top:1rem;">
            <div class="card-header"><h3>Existing Admins</h3></div>
            <div class="card-body">
                <?php if ($admins->num_rows > 0): ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Created At</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($a = $admins->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($a['username']); ?></td>
                                <td><?php echo $a['created_at']; ?></td>
                                <td>
                                    <form method="POST" action="" style="display:inline-block; margin-right:.5rem;">
                                        <input type="hidden" name="action" value="change">
                                        <input type="hidden" name="admin_id" value="<?php echo $a['id']; ?>">
                                        <input type="password" name="new_password" placeholder="New password" style="padding:.35rem; margin-right:.4rem;">
                                        <button type="submit" class="btn btn-sm btn-primary">Change Password</button>
                                    </form>

                                    <button class="btn btn-sm btn-secondary" onclick="toggleHash(<?php echo $a['id']; ?>)">Show Hash</button>
                                    <span id="hash-<?php echo $a['id']; ?>" style="display:none; margin-left:.5rem; font-family:monospace; font-size:0.9rem;">
                                        <?php echo htmlspecialchars($a['password']); ?>
                                    </span>

                                    <?php if ((int)$a['id'] !== (int)$_SESSION['admin_id']): ?>
                                        <a href="?delete_id=<?php echo $a['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this admin?');" style="margin-left:.6rem;">
                                            <i class="fas fa-trash"></i> Delete
                                        </a>
                                    <?php else: ?>
                                        <em style="margin-left:.6rem;">Current</em>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p>No admin accounts found.</p>
                <?php endif; ?>
                <script>
                    function toggleHash(id) {
                        const el = document.getElementById('hash-' + id);
                        if (!el) return;
                        el.style.display = el.style.display === 'none' ? 'inline-block' : 'none';
                    }
                </script>
            </div>
        </div>

        <p style="margin-top:1rem;"><a href="admin-dashboard.php">Back to Dashboard</a></p>
    </div>
</body>
</html>
