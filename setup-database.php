<?php
// Simple setup script to import database.sql and set a known admin password
// NOTE: Run this once, then delete or protect it in production

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $dbHost = 'localhost';
    $dbUser = 'root';
    $dbPass = '';

    // Read SQL file
    $sqlFile = __DIR__ . '/database.sql';
    if (!file_exists($sqlFile)) {
        $error = 'database.sql not found in project root.';
    } else {
        $sql = file_get_contents($sqlFile);
        
        // Connect without default database first
        $conn = new mysqli($dbHost, $dbUser, $dbPass);
        if ($conn->connect_error) {
            $error = 'Connection failed: ' . $conn->connect_error;
        } else {
            // Execute multi query
            if ($conn->multi_query($sql)) {
                do {
                    // flush results
                    if ($res = $conn->store_result()) {
                        $res->free();
                    }
                } while ($conn->more_results() && $conn->next_result());

                // Now update admin password to 'admin123'
                $hash = password_hash('admin123', PASSWORD_DEFAULT);
                $conn->select_db('voting_system');
                $stmt = $conn->prepare("UPDATE admins SET password = ? WHERE username = 'admin'");
                $stmt->bind_param('s', $hash);
                $stmt->execute();
                $stmt->close();

                $success = 'Database imported and default admin password set to "admin123".';
            } else {
                $error = 'Error importing SQL: ' . $conn->error;
            }
            $conn->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Setup Database</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>Setup Database</h1>
        <p>This will import <code>database.sql</code> and set a default admin password to <strong>admin123</strong>.</p>

        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php else: ?>
            <form method="POST" action="">
                <button type="submit" class="btn btn-success">Run Setup</button>
            </form>
        <?php endif; ?>

        <p style="margin-top:1rem;"><a href="index.php">Back to Home</a></p>
    </div>
</body>
</html>
