<?php
require_once 'config/database.php';

// Add last_activity column to users table
$sql = "ALTER TABLE users ADD COLUMN IF NOT EXISTS last_activity DATETIME DEFAULT NULL";
if ($conn->query($sql)) {
    echo "✅ Column 'last_activity' added successfully\n";
} else {
    echo "❌ Error: " . $conn->error . "\n";
}

// Update existing users with current time
$sql = "UPDATE users SET last_activity = NOW() WHERE last_activity IS NULL";
if ($conn->query($sql)) {
    echo "✅ Existing users updated with current time\n";
} else {
    echo "❌ Error: " . $conn->error . "\n";
}

echo "\nMigration completed!\n";
?>
