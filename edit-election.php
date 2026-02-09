<?php
session_start();
include 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin-login.php');
    exit();
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$id) {
    header('Location: manage-elections.php');
    exit();
}

// Handle update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $status = $_POST['status'];

    $stmt = $conn->prepare("UPDATE elections SET title = ?, description = ?, start_date = ?, end_date = ?, status = ? WHERE id = ?");
    $stmt->bind_param('sssssi', $title, $description, $start_date, $end_date, $status, $id);
    if ($stmt->execute()) {
        $stmt->close();
        header('Location: manage-elections.php');
        exit();
    } else {
        $error = 'Error updating election: ' . $conn->error;
    }
}

// Load election
$stmt = $conn->prepare("SELECT * FROM elections WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$election = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$election) {
    header('Location: manage-elections.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Edit Election</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>Edit Election</h1>
        <?php if (isset($error)): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>
        <form method="POST" action="">
            <div class="form-group">
                <label for="title">Title</label>
                <input type="text" name="title" id="title" class="form-control" required value="<?php echo htmlspecialchars($election['title']); ?>">
            </div>
            <div class="form-group">
                <label for="description">Description</label>
                <textarea name="description" id="description" class="form-control" rows="4"><?php echo htmlspecialchars($election['description']); ?></textarea>
            </div>
            <div class="form-group">
                <label for="start_date">Start Date</label>
                <input type="datetime-local" name="start_date" id="start_date" class="form-control" required value="<?php echo date('Y-m-d\TH:i', strtotime($election['start_date'])); ?>">
            </div>
            <div class="form-group">
                <label for="end_date">End Date</label>
                <input type="datetime-local" name="end_date" id="end_date" class="form-control" required value="<?php echo date('Y-m-d\TH:i', strtotime($election['end_date'])); ?>">
            </div>
            <div class="form-group">
                <label for="status">Status</label>
                <select name="status" id="status" class="form-control">
                    <option value="upcoming" <?php echo $election['status']=='upcoming'?'selected':''; ?>>Upcoming</option>
                    <option value="active" <?php echo $election['status']=='active'?'selected':''; ?>>Active</option>
                    <option value="ended" <?php echo $election['status']=='ended'?'selected':''; ?>>Ended</option>
                </select>
            </div>
            <button type="submit" class="btn btn-success">Save Changes</button>
            <a href="manage-elections.php" class="btn btn-danger">Cancel</a>
        </form>
    </div>
</body>
</html>