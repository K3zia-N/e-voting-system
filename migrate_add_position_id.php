<?php
include 'config.php';
header('Content-Type: text/plain');

// Check if candidates table has position_id
$check = $conn->query("SHOW COLUMNS FROM candidates LIKE 'position_id'");
if ($check && $check->num_rows > 0) {
    echo "position_id column already exists in candidates table.\n";
    exit;
}

// Attempt to add column
$sql = "ALTER TABLE candidates ADD COLUMN position_id INT NOT NULL AFTER id";
if ($conn->query($sql) === TRUE) {
    echo "Added position_id column to candidates.\n";
    // Try to add foreign key constraint (may fail if constraint name exists)
    $fkSql = "ALTER TABLE candidates ADD CONSTRAINT fk_candidates_position FOREIGN KEY (position_id) REFERENCES positions(id) ON DELETE CASCADE";
    if ($conn->query($fkSql) === TRUE) {
        echo "Added foreign key fk_candidates_position.\n";
    } else {
        echo "Foreign key add failed (may already exist or positions table missing): " . $conn->error . "\n";
    }
} else {
    echo "Failed to add position_id column: " . $conn->error . "\n";
}

?>