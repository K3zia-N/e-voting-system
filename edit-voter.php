<?php
session_start();
include 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin-login.php');
    exit();
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$id) {
    header('Location: manage-voters.php');
    exit();
}

// Handle update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $voter_id = $_POST['voter_id'];
    $name = $_POST['name'];
    $email = $_POST['email'];

    $stmt = $conn->prepare("UPDATE voters SET voter_id = ?, name = ?, email = ? WHERE id = ?");
    $stmt->bind_param('sssi', $voter_id, $name, $email, $id);
    if ($stmt->execute()) {
        $stmt->close();
        header('Location: manage-voters.php');
        exit();
    } else {
        $error = 'Error updating voter: ' . $conn->error;
    }
}

// Load voter
$stmt = $conn->prepare("SELECT * FROM voters WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$voter = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$voter) {
    header('Location: manage-voters.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Edit Voter</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>Edit Voter</h1>
        <?php if (isset($error)): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>
        <form method="POST" action="">
            <div class="form-group">
                <label for="voter_id">Voter ID</label>
                <input type="text" name="voter_id" id="voter_id" class="form-control" required value="<?php echo htmlspecialchars($voter['voter_id']); ?>">
            </div>
            <div class="form-group">
                <label for="name">Full Name</label>
                <input type="text" name="name" id="name" class="form-control" required value="<?php echo htmlspecialchars($voter['name']); ?>">
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" name="email" id="email" class="form-control" value="<?php echo htmlspecialchars($voter['email']); ?>">
            </div>
            <button type="submit" class="btn btn-success">Save Changes</button>
            <a href="manage-voters.php" class="btn btn-danger">Cancel</a>
        </form>
    </div>
</body>
</html>