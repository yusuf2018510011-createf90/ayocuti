<?php
/**
 * Debug Chat Users
 * Check all users and their chat availability
 */
session_start();
require_once '../config/database.php';

header('Content-Type: text/html; charset=utf-8');

// Mock login if needed
if (!isset($_SESSION['user'])) {
    $_SESSION['user'] = [
        'id' => 1,
        'username' => 'admin',
        'name' => 'Administrator',
        'role' => 'admin'
    ];
}

$user_id = $_SESSION['user']['id'];

echo "<!DOCTYPE html>
<html>
<head>
    <title>Debug Chat Users</title>
    <style>
        body { font-family: monospace; background: #0a0b1e; color: #fff; padding: 20px; }
        .box { background: rgba(255,255,255,0.05); padding: 15px; border-radius: 8px; margin: 10px 0; }
        .success { color: #10b981; }
        .error { color: #ef4444; }
        .info { color: #595cf3; }
        table { width: 100%; border-collapse: collapse; }
        td, th { padding: 8px; border: 1px solid rgba(255,255,255,0.1); }
        th { background: rgba(89, 92, 243, 0.2); }
        pre { background: rgba(0,0,0,0.3); padding: 10px; border-radius: 4px; overflow-x: auto; }
    </style>
</head>
<body>
<h1>💬 Debug Chat Users</h1>
";

// Test 1: Check all users
echo "<div class='box'>";
echo "<h2>1. All Users in Database</h2>";

$result = $conn->query("
    SELECT id, name, username, role, last_activity,
           EXTRACT(EPOCH FROM (CURRENT_TIMESTAMP - last_activity)) as seconds_ago
    FROM users
    ORDER BY id
");

if ($result && $result->num_rows > 0) {
    echo "<table>";
    echo "<tr><th>ID</th><th>Name</th><th>Username</th><th>Role</th><th>Last Activity</th><th>Seconds Ago</th><th>Status</th></tr>";
    while ($row = $result->fetch_assoc()) {
        $seconds_ago = (int)$row['seconds_ago'];
        $isOnline = $seconds_ago <= 300;
        $status = $isOnline ? '<span class="success">🟢 Online</span>' : '<span class="error">🔴 Offline</span>';
        
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['id']) . "</td>";
        echo "<td>" . htmlspecialchars($row['name']) . "</td>";
        echo "<td>" . htmlspecialchars($row['username']) . "</td>";
        echo "<td>" . htmlspecialchars($row['role']) . "</td>";
        echo "<td>" . htmlspecialchars($row['last_activity']) . "</td>";
        echo "<td>" . number_format($seconds_ago, 1) . "s</td>";
        echo "<td>$status</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p class='error'>❌ No users found!</p>";
}
echo "</div>";

// Test 2: Test online users query
echo "<div class='box'>";
echo "<h2>2. Test Online Users Query (Same as chat.php)</h2>";

$stmt = $conn->prepare("
    SELECT
        u.id,
        u.name,
        u.profile_photo,
        u.last_activity,
        EXTRACT(EPOCH FROM (CURRENT_TIMESTAMP - u.last_activity)) as seconds_ago,
        COALESCE(cm_unread.unread_count, 0) as unread_count
    FROM users u
    LEFT JOIN (
        SELECT sender_id, COUNT(*) as unread_count
        FROM chat_messages
        WHERE receiver_id = ?
        AND is_read = 0
        GROUP BY sender_id
    ) cm_unread ON u.id = cm_unread.sender_id
    WHERE u.id != ?
    ORDER BY
        CASE WHEN EXTRACT(EPOCH FROM (CURRENT_TIMESTAMP - u.last_activity)) <= 5 THEN 0 ELSE 1 END,
        unread_count DESC,
        u.last_activity DESC
");

$stmt->bind_param("ii", $user_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

echo "<p>Query Result for user_id = $user_id:</p>";

if ($result && $result->num_rows > 0) {
    echo "<p class='success'>✅ Found " . $result->num_rows . " users</p>";
    echo "<table>";
    echo "<tr><th>ID</th><th>Name</th><th>Last Activity</th><th>Seconds Ago</th><th>Unread</th><th>Status</th></tr>";
    while ($row = $result->fetch_assoc()) {
        $seconds_ago = (int)$row['seconds_ago'];
        $isOnline = $seconds_ago <= 300;
        $status = $isOnline ? '<span class="success">🟢 Online</span>' : '<span class="error">🔴 Offline</span>';
        
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['id']) . "</td>";
        echo "<td>" . htmlspecialchars($row['name']) . "</td>";
        echo "<td>" . htmlspecialchars($row['last_activity']) . "</td>";
        echo "<td>" . number_format($seconds_ago, 1) . "s</td>";
        echo "<td>" . htmlspecialchars($row['unread_count']) . "</td>";
        echo "<td>$status</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p class='error'>❌ No users found! Possible causes:</p>";
    echo "<ul>";
    echo "<li>Only 1 user exists in database</li>";
    echo "<li>All other users have last_activity = NULL</li>";
    echo "<li>Query WHERE clause filtering out all users</li>";
    echo "</ul>";
}

$stmt->close();
echo "</div>";

// Test 3: Call actual API
echo "<div class='box'>";
echo "<h2>3. Test Chat API (ajax/chat.php?action=online)</h2>";

$ch = curl_init("http://localhost/ayocuti_oldchat/ajax/chat.php?action=online");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIE, session_name() . '=' . session_id());
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "<p>HTTP Response Code: <strong>$httpCode</strong></p>";

if ($response) {
    $data = json_decode($response, true);
    if ($data !== null) {
        if (count($data) > 0) {
            echo "<p class='success'>✅ API returned " . count($data) . " users</p>";
            echo "<pre>" . json_encode($data, JSON_PRETTY_PRINT) . "</pre>";
        } else {
            echo "<p class='error'>❌ API returned empty array</p>";
            echo "<pre>" . json_encode($data, JSON_PRETTY_PRINT) . "</pre>";
        }
    } else {
        echo "<p class='error'>❌ Invalid JSON response</p>";
        echo "<pre>" . htmlspecialchars($response) . "</pre>";
    }
} else {
    echo "<p class='error'>❌ No response from API</p>";
}

echo "</div>";

// Test 4: Update last_activity for all users
echo "<div class='box'>";
echo "<h2>4. Fix: Update Last Activity</h2>";

$updateResult = $conn->query("UPDATE users SET last_activity = CURRENT_TIMESTAMP - (random() * INTERVAL '5 minutes') WHERE last_activity IS NULL OR last_activity < CURRENT_TIMESTAMP - INTERVAL '1 hour'");
if ($updateResult) {
    echo "<p class='success'>✅ Updated last_activity for users with NULL or old timestamps</p>";
    echo "<p><a href='debug_chat_users.php' class='btn' style='background: #595cf3; color: white; padding: 8px 15px; text-decoration: none; border-radius: 4px;'>🔄 Refresh to see results</a></p>";
} else {
    echo "<p class='error'>❌ Failed to update: " . $conn->error . "</p>";
}

echo "</div>";

// Test 5: Check chat_messages table
echo "<div class='box'>";
echo "<h2>5. Chat Messages Table</h2>";

$result = $conn->query("SELECT COUNT(*) as count FROM chat_messages");
$row = $result->fetch_assoc();
echo "<p>Total messages: <strong>" . $row['count'] . "</strong></p>";

$result = $conn->query("SELECT COUNT(*) as count FROM chat_messages WHERE is_read = 0");
$row = $result->fetch_assoc();
echo "<p>Unread messages: <strong>" . $row['count'] . "</strong></p>";

echo "</div>";

echo "<p><a href='index.php' style='color: #595cf3;'>← Back to Dashboard</a></p>";
echo "</body></html>";
?>
