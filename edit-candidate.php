<?php
session_start();
include 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin-login.php');
    exit();
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$id) {
    header('Location: manage-candidates.php');
    exit();
}

// Handle update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $description = $_POST['description'];

    $stmt = $conn->prepare("UPDATE candidates SET name = ?, description = ? WHERE id = ?");
    $stmt->bind_param('ssi', $name, $description, $id);
    if ($stmt->execute()) {
        $stmt->close();
        header('Location: manage-candidates.php');
        exit();
    } else {
        $error = 'Error updating candidate: ' . $conn->error;
    }
}

// Load candidate
$stmt = $conn->prepare("SELECT * FROM candidates WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$candidate = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$candidate) {
    header('Location: manage-candidates.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Edit Candidate</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>Edit Candidate</h1>
        <?php if (isset($error)): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>
        <form method="POST" action="">
            <div class="form-group">
                <label for="name">Name</label>
                <input type="text" name="name" id="name" class="form-control" required value="<?php echo htmlspecialchars($candidate['name']); ?>">
            </div>
            <div class="form-group">
                <label for="description">Description</label>
                <textarea name="description" id="description" class="form-control" rows="4"><?php echo htmlspecialchars($candidate['description']); ?></textarea>
            </div>
            <button type="submit" class="btn btn-success">Save Changes</button>
            <a href="manage-candidates.php" class="btn btn-danger">Cancel</a>
        </form>
    </div>
</body>
</html>