<?php
/**
 * Debug Chat System
 * Test online users and chat functionality
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once '../config/database.php';

// Mock session
$_SESSION['user'] = [
    'id' => 1,
    'username' => 'admin',
    'name' => 'Administrator'
];

$user_id = $_SESSION['user']['id'];

echo "<!DOCTYPE html>
<html>
<head>
    <title>Debug Chat System</title>
    <style>
        body { font-family: monospace; background: #0a0b1e; color: #fff; padding: 20px; }
        .box { background: rgba(255,255,255,0.05); padding: 15px; border-radius: 8px; margin: 10px 0; }
        .success { color: #10b981; }
        .error { color: #ef4444; }
        .info { color: #595cf3; }
        pre { background: rgba(0,0,0,0.3); padding: 10px; border-radius: 4px; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        td, th { padding: 8px; border: 1px solid rgba(255,255,255,0.1); }
    </style>
</head>
<body>
<h1>💬 Debug Chat System</h1>
";

// Test 1: Database connection
echo "<div class='box'>";
echo "<h2>1. Database Connection</h2>";
try {
    $result = $conn->query("SELECT COUNT(*) as count FROM users");
    $row = $result->fetch_assoc();
    echo "<p class='success'>✓ Connected - Total users: " . $row['count'] . "</p>";
} catch (Exception $e) {
    echo "<p class='error'>✗ Error: " . $e->getMessage() . "</p>";
}
echo "</div>";

// Test 2: Update last activity
echo "<div class='box'>";
echo "<h2>2. Update Last Activity</h2>";
try {
    $result = $conn->query("UPDATE users SET last_activity = CURRENT_TIMESTAMP WHERE id = $user_id");
    echo "<p class='success'>✓ Last activity updated for user ID $user_id</p>";
    
    $result = $conn->query("SELECT id, name, last_activity FROM users WHERE id = $user_id");
    $row = $result->fetch_assoc();
    echo "<pre>Current user: " . json_encode($row, JSON_PRETTY_PRINT) . "</pre>";
} catch (Exception $e) {
    echo "<p class='error'>✗ Error: " . $e->getMessage() . "</p>";
}
echo "</div>";

// Test 3: Get all users
echo "<div class='box'>";
echo "<h2>3. All Users in Database</h2>";
try {
    $result = $conn->query("SELECT id, name, username, role, last_activity FROM users ORDER BY id");
    $users = [];
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
    
    echo "<table>";
    echo "<tr><th>ID</th><th>Name</th><th>Username</th><th>Role</th><th>Last Activity</th></tr>";
    foreach ($users as $user) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($user['id']) . "</td>";
        echo "<td>" . htmlspecialchars($user['name']) . "</td>";
        echo "<td>" . htmlspecialchars($user['username']) . "</td>";
        echo "<td>" . htmlspecialchars($user['role']) . "</td>";
        echo "<td>" . htmlspecialchars($user['last_activity'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    if (count($users) <= 1) {
        echo "<p class='info'>ℹ️ Hanya ada 1 user di database. Tambahkan user lain untuk test chat.</p>";
    }
} catch (Exception $e) {
    echo "<p class='error'>✗ Error: " . $e->getMessage() . "</p>";
}
echo "</div>";

// Test 4: Test online users query
echo "<div class='box'>";
echo "<h2>4. Test Online Users Query</h2>";
try {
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
        ORDER BY u.last_activity DESC
    ");
    $stmt->bind_param("ii", $user_id, $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    
    $onlineUsers = [];
    while ($row = $res->fetch_assoc()) {
        $onlineUsers[] = $row;
    }
    
    echo "<p>Found <strong>" . count($onlineUsers) . "</strong> other users</p>";
    
    if (count($onlineUsers) > 0) {
        echo "<table>";
        echo "<tr><th>ID</th><th>Name</th><th>Last Activity</th><th>Seconds Ago</th><th>Is Online</th></tr>";
        foreach ($onlineUsers as $user) {
            $isOnline = $user['seconds_ago'] <= 300;
            echo "<tr>";
            echo "<td>" . htmlspecialchars($user['id']) . "</td>";
            echo "<td>" . htmlspecialchars($user['name']) . "</td>";
            echo "<td>" . htmlspecialchars($user['last_activity']) . "</td>";
            echo "<td>" . number_format($user['seconds_ago'], 1) . "s</td>";
            echo "<td>" . ($isOnline ? '<span class="success">✓ Online</span>' : 'Offline') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p class='info'>ℹ️ Tidak ada user lain. Buat user lain untuk test chat.</p>";
        echo "<a href='../index.php?page=users' class='btn' style='color: #595cf3;'>Go to Users Page →</a>";
    }
    
    $stmt->close();
} catch (Exception $e) {
    echo "<p class='error'>✗ Error: " . $e->getMessage() . "</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}
echo "</div>";

// Test 5: Chat messages
echo "<div class='box'>";
echo "<h2>5. Chat Messages</h2>";
try {
    $result = $conn->query("SELECT COUNT(*) as count FROM chat_messages");
    $row = $result->fetch_assoc();
    echo "<p>Total messages: " . $row['count'] . "</p>";
    
    $result = $conn->query("SELECT * FROM chat_messages ORDER BY created_at DESC LIMIT 10");
    $messages = [];
    while ($row = $result->fetch_assoc()) {
        $messages[] = $row;
    }
    
    if (count($messages) > 0) {
        echo "<table>";
        echo "<tr><th>ID</th><th>Sender</th><th>Receiver</th><th>Message</th><th>Read</th><th>Time</th></tr>";
        foreach ($messages as $msg) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($msg['id']) . "</td>";
            echo "<td>" . htmlspecialchars($msg['sender_id']) . "</td>";
            echo "<td>" . htmlspecialchars($msg['receiver_id']) . "</td>";
            echo "<td>" . htmlspecialchars(substr($msg['message'], 0, 50)) . "...</td>";
            echo "<td>" . ($msg['is_read'] ? '✓' : '✗') . "</td>";
            echo "<td>" . htmlspecialchars($msg['created_at']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p class='info'>ℹ️ Belum ada pesan chat.</p>";
    }
} catch (Exception $e) {
    echo "<p class='error'>✗ Error: " . $e->getMessage() . "</p>";
}
echo "</div>";

// Test 6: Simulate online users API
echo "<div class='box'>";
echo "<h2>6. Test Online Users API</h2>";
echo "<pre>";
$ch = curl_init("http://localhost/ayocuti_oldchat/ajax/chat.php?action=online");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIE, session_name() . '=' . session_id());
$response = curl_exec($ch);
curl_close($ch);

$decoded = json_decode($response, true);
if ($decoded !== null) {
    echo "API Response:\n";
    echo json_encode($decoded, JSON_PRETTY_PRINT);
} else {
    echo "Failed to parse JSON response";
}
echo "</pre>";
echo "</div>";

echo "<a href='../index.php' style='color: #595cf3;'>← Back to Dashboard</a>";
echo "</body></html>";
?>
