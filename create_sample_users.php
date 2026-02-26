<?php
/**
 * Create Sample Users for Chat Testing
 */
require_once 'config/database.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Create Sample Users</title>
    <style>
        body { font-family: monospace; background: #0a0b1e; color: #fff; padding: 20px; }
        .box { background: rgba(255,255,255,0.05); padding: 20px; border-radius: 12px; margin: 20px 0; }
        .success { color: #10b981; font-weight: bold; }
        .error { color: #ef4444; font-weight: bold; }
        .info { color: #595cf3; font-weight: bold; }
        .btn { background: #595cf3; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; display: inline-block; margin: 10px 5px; }
    </style>
</head>
<body>
<h1>👥 Create Sample Users for Chat</h1>
";

echo "<div class='box'>";
echo "<h2>Current Users</h2>";

$result = $conn->query("SELECT id, name, username, role, last_activity FROM users ORDER BY id");
echo "<table border='1' style='width: 100%; border-collapse: collapse;'>";
echo "<tr><th>ID</th><th>Name</th><th>Username</th><th>Role</th><th>Last Activity</th></tr>";
while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>{$row['id']}</td>";
    echo "<td>{$row['name']}</td>";
    echo "<td>{$row['username']}</td>";
    echo "<td>{$row['role']}</td>";
    echo "<td>" . ($row['last_activity'] ?? 'NULL') . "</td>";
    echo "</tr>";
}
echo "</table>";
echo "</div>";

echo "<div class='box'>";
echo "<h2>Creating Sample Users...</h2>";

$sampleUsers = [
    ['name' => 'Ahmad Hidayat', 'username' => 'ahmad', 'password' => 'ahmad123', 'role' => 'member'],
    ['name' => 'Budi Santoso', 'username' => 'budi', 'password' => 'budi123', 'role' => 'member'],
    ['name' => 'Citra Dewi', 'username' => 'citra', 'password' => 'citra123', 'role' => 'member'],
    ['name' => 'Dewi Lestari', 'username' => 'dewi', 'password' => 'dewi123', 'role' => 'member'],
    ['name' => 'Eko Prasetyo', 'username' => 'eko', 'password' => 'eko123', 'role' => 'member']
];

$created = 0;
$skipped = 0;

foreach ($sampleUsers as $user) {
    try {
        // Check if user exists
        $check = $conn->query("SELECT id FROM users WHERE username = '{$user['username']}'")->fetch_assoc();
        
        if ($check) {
            echo "<p class='info'>ℹ️ User '{$user['username']}' already exists - SKIPPED</p>";
            $skipped++;
        } else {
            // Create user with recent last_activity
            $stmt = $conn->prepare("INSERT INTO users (name, username, password, role, department, jabatan, last_activity) VALUES (?, ?, ?, ?, 'Operations', 'Staff', CURRENT_TIMESTAMP - (random() * INTERVAL '5 minutes'))");
            $stmt->bind_param("ssss", $user['name'], $user['username'], $user['password'], $user['role']);
            
            if ($stmt->execute()) {
                echo "<p class='success'>✅ Created user: {$user['name']} ({$user['username']})</p>";
                $created++;
            } else {
                echo "<p class='error'>❌ Failed to create {$user['username']}: {$stmt->error}</p>";
            }
            $stmt->close();
        }
    } catch (Exception $e) {
        echo "<p class='error'>❌ Exception for {$user['username']}: {$e->getMessage()}</p>";
    }
}

echo "<p style='margin-top: 20px; font-size: 1.2em;'>";
echo "<strong>Created: $created</strong> | <strong>Skipped: $skipped</strong>";
echo "</p>";

if ($created > 0 || $skipped > 0) {
    echo "<p class='success' style='margin-top: 20px;'>✅ Sample users created/updated!</p>";
    echo "<p>Now update all last_activity to recent:</p>";
    
    $updateResult = $conn->query("UPDATE users SET last_activity = CURRENT_TIMESTAMP - (random() * INTERVAL '5 minutes') WHERE last_activity IS NULL OR last_activity < CURRENT_TIMESTAMP - INTERVAL '1 hour'");
    if ($updateResult) {
        echo "<p class='success'>✅ Updated last_activity for all users</p>";
    }
    
    echo "<p style='margin-top: 20px;'>";
    echo "<a href='create_sample_users.php' class='btn'>🔄 Refresh</a>";
    echo "<a href='index.php' class='btn'>🏠 Go to Dashboard</a>";
    echo "<a href='test_chat_api.html' class='btn'>💬 Test Chat</a>";
    echo "</p>";
}

echo "</div>";

echo "<div class='box'>";
echo "<h2>Next Steps</h2>";
echo "<ol>";
echo "<li>Refresh this page to see created users</li>";
echo "<li>Go to Dashboard</li>";
echo "<li>Open chat box at bottom right</li>";
echo "<li>You should see other users in 'Online Users' list</li>";
echo "</ol>";
echo "</div>";

echo "</body></html>";
?>
