<?php
/**
 * Add user_signature column to users table
 * Run this once to add signature support
 */
require_once 'config/database.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Add Signature Column</title>
    <style>
        body { font-family: monospace; background: #0a0b1e; color: #fff; padding: 20px; }
        .box { background: rgba(255,255,255,0.05); padding: 15px; border-radius: 8px; margin: 10px 0; }
        .success { color: #10b981; }
        .error { color: #ef4444; }
        .info { color: #595cf3; }
    </style>
</head>
<body>
<h1>🔧 Add user_signature Column</h1>
";

echo "<div class='box'>";
echo "<h2>1. Check Current Table Structure</h2>";

$result = $conn->query("SELECT column_name FROM information_schema.columns WHERE table_name = 'users' AND column_name = 'user_signature'");
if ($result->num_rows > 0) {
    echo "<p class='success'>✅ Column 'user_signature' already exists!</p>";
} else {
    echo "<p class='warning'>⚠️ Column 'user_signature' does not exist. Adding...</p>";
    
    if ($conn->query("ALTER TABLE users ADD COLUMN user_signature TEXT")) {
        echo "<p class='success'>✅ Successfully added 'user_signature' column!</p>";
    } else {
        echo "<p class='error'>❌ Failed to add column: " . $conn->error . "</p>";
    }
}

echo "</div>";

echo "<div class='box'>";
echo "<h2>2. Verify Column</h2>";

$result = $conn->query("
    SELECT column_name, data_type, is_nullable 
    FROM information_schema.columns 
    WHERE table_name = 'users' AND column_name = 'user_signature'
");

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    echo "<p class='success'>✅ Column verified!</p>";
    echo "<ul>";
    echo "<li><strong>Name:</strong> " . htmlspecialchars($row['column_name']) . "</li>";
    echo "<li><strong>Type:</strong> " . htmlspecialchars($row['data_type']) . "</li>";
    echo "<li><strong>Nullable:</strong> " . htmlspecialchars($row['is_nullable']) . "</li>";
    echo "</ul>";
} else {
    echo "<p class='error'>❌ Column still not found!</p>";
}

echo "</div>";

echo "<div class='box'>";
echo "<h2>3. All Users Columns</h2>";

$result = $conn->query("
    SELECT column_name, data_type 
    FROM information_schema.columns 
    WHERE table_name = 'users' 
    ORDER BY ordinal_position
");

echo "<table style='width: 100%; border-collapse: collapse;'>";
echo "<tr><th>Column</th><th>Type</th></tr>";
while ($row = $result->fetch_assoc()) {
    echo "<tr style='border-bottom: 1px solid rgba(255,255,255,0.1);'>";
    echo "<td style='padding: 8px;'>" . htmlspecialchars($row['column_name']) . "</td>";
    echo "<td style='padding: 8px;'>" . htmlspecialchars($row['data_type']) . "</td>";
    echo "</tr>";
}
echo "</table>";
echo "</div>";

echo "<a href='index.php?page=settings' class='btn' style='background: #595cf3; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px; display: inline-block;'>← Back to Settings</a>";
echo "</body></html>";
?>
