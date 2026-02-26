<?php
/**
 * Direct Test Chat API
 * Test tanpa fetch, langsung execute query
 */
session_start();
require_once '../config/database.php';

header('Content-Type: text/html; charset=utf-8');

// Set current user
$_SESSION['user'] = [
    'id' => 1,
    'username' => 'admin',
    'name' => 'Administrator',
    'role' => 'admin'
];

$user_id = 1;

echo "<!DOCTYPE html>
<html>
<head>
    <title>Direct Chat Test</title>
    <style>
        body { font-family: monospace; background: #0a0b1e; color: #fff; padding: 20px; }
        .box { background: rgba(255,255,255,0.05); padding: 20px; border-radius: 12px; margin: 20px 0; }
        .success { color: #10b981; }
        .error { color: #ef4444; }
        .info { color: #595cf3; }
        table { width: 100%; border-collapse: collapse; }
        td, th { padding: 10px; border: 1px solid rgba(255,255,255,0.1); }
        pre { background: rgba(0,0,0,0.3); padding: 15px; border-radius: 8px; overflow-x: auto; }
    </style>
</head>
<body>
<h1>🔍 Direct Chat API Test (No Fetch)</h1>
";

// Test 1: Check all users
echo "<div class='box'>";
echo "<h2>1. All Users in Database</h2>";

$allUsers = $conn->query("SELECT id, name, username, role, last_activity FROM users ORDER BY id");
echo "<table><tr><th>ID</th><th>Name</th><th>Username</th><th>Role</th><th>Last Activity</th></tr>";
while ($row = $allUsers->fetch_assoc()) {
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

// Test 2: Execute exact query from chat.php
echo "<div class='box'>";
echo "<h2>2. Execute Query (user_id = $user_id)</h2>";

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

echo "<p>Query executed. Found <strong>" . $result->num_rows . "</strong> users</p>";

if ($result->num_rows > 0) {
    echo "<table><tr><th>ID</th><th>Name</th><th>Photo</th><th>Last Activity</th><th>Seconds Ago</th><th>Unread</th></tr>";
    while ($row = $result->fetch_assoc()) {
        $seconds = (int)$row['seconds_ago'];
        $isOnline = $seconds <= 300 ? '🟢' : '🔴';
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['name']}</td>";
        echo "<td>" . (empty($row['profile_photo']) ? 'No photo' : 'Has photo') . "</td>";
        echo "<td>" . htmlspecialchars($row['last_activity']) . "</td>";
        echo "<td>" . number_format($seconds, 1) . "s $isOnline</td>";
        echo "<td>{$row['unread_count']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    echo "<p class='success'>✅ Query works! Found users.</p>";
    
    // Output as JSON like chat.php does
    echo "<h3>JSON Output (same as chat.php):</h3>";
    $result->data_seek(0);
    $data = [];
    while ($row = $result->fetch_assoc()) {
        $seconds = (int)$row['seconds_ago'];
        $isOnline = $seconds <= 300;
        $row['is_online'] = $isOnline;
        $row['status_text'] = $isOnline ? 'Online' : formatLastOnline($row['last_activity']);
        $row['unread_count'] = (int)$row['unread_count'];
        unset($row['seconds_ago']);
        $data[] = $row;
    }
    echo "<pre>" . json_encode($data, JSON_PRETTY_PRINT) . "</pre>";
} else {
    echo "<p class='error'>❌ Query returned 0 users!</p>";
    echo "<p class='warning'>Possible causes:</p>";
    echo "<ul>";
    echo "<li>Only 1 user exists in database (current user = $user_id)</li>";
    echo "<li>All other users have last_activity = NULL</li>";
    echo "<li>WHERE u.id != $user_id filters out everyone</li>";
    echo "</ul>";
}

$stmt->close();
echo "</div>";

// Test 3: Create users if needed
echo "<div class='box'>";
echo "<h2>3. Quick Fix: Create Test Users</h2>";

$checkUsers = $conn->query("SELECT COUNT(*) as count FROM users WHERE id != 1")->fetch_assoc()['count'];

if ($checkUsers == 0) {
    echo "<p class='error'>❌ No users other than ID=1!</p>";
    echo "<p>Creating test users...</p>";
    
    $testUsers = [
        ['Ahmad Hidayat', 'ahmad', 'ahmad123', 'member'],
        ['Budi Santoso', 'budi', 'budi123', 'member'],
        ['Citra Dewi', 'citra', 'citra123', 'member']
    ];
    
    foreach ($testUsers as $user) {
        $stmt = $conn->prepare("INSERT INTO users (name, username, password, role, department, jabatan, last_activity) VALUES (?, ?, ?, ?, 'Operations', 'Staff', CURRENT_TIMESTAMP - (random() * INTERVAL '5 minutes'))");
        $stmt->bind_param("ssss", $user[0], $user[1], $user[2], $user[3]);
        try {
            if ($stmt->execute()) {
                echo "<p class='success'>✅ Created: {$user[0]} ({$user[1]})</p>";
            }
        } catch (Exception $e) {
            echo "<p class='info'>ℹ️ {$user[1]} already exists</p>";
        }
        $stmt->close();
    }
    
    echo "<p><a href='direct_chat_test.php' class='btn' style='background: #595cf3; color: white; padding: 10px 20px; text-decoration: none; border-radius: 6px;'>🔄 Refresh Page</a></p>";
} else {
    echo "<p class='success'>✅ Found $checkUsers users other than ID=1</p>";
    echo "<p>Users exist but query returns 0. Check last_activity timestamps.</p>";
    
    // Update last_activity
    $updateResult = $conn->query("UPDATE users SET last_activity = CURRENT_TIMESTAMP - (random() * INTERVAL '5 minutes') WHERE last_activity IS NULL OR last_activity < CURRENT_TIMESTAMP - INTERVAL '1 hour'");
    if ($updateResult) {
        echo "<p class='success'>✅ Updated last_activity for old users</p>";
    }
}

echo "</div>";

echo "<p><a href='index.php' style='color: #595cf3;'>← Back to Dashboard</a></p>";
echo "</body></html>";

function formatLastOnline($lastActivity) {
    if (!$lastActivity) return 'Tidak pernah';
    try {
        $last = new DateTime($lastActivity);
        $now = new DateTime();
        $diff = $now->diff($last);
        if ($diff->i == 0 && $diff->h == 0 && $diff->d == 0) {
            return $diff->s . ' detik yang lalu';
        } elseif ($diff->h == 0 && $diff->d == 0) {
            return $diff->i . ' menit yang lalu';
        } elseif ($diff->d == 0) {
            return $diff->h . ' jam yang lalu';
        } elseif ($diff->d < 7) {
            return $diff->d . ' hari yang lalu';
        } else {
            return $last->format('d M Y');
        }
    } catch (Exception $e) {
        return 'Tidak pernah';
    }
}
?>
