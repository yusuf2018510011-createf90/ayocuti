<?php
/**
 * Comprehensive Chat Debug
 * Check all aspects of chat online users
 */
session_start();
require_once '../config/database.php';

header('Content-Type: text/html; charset=utf-8');

// Ensure we have a logged in user
if (!isset($_SESSION['user']) || !isset($_SESSION['user']['id'])) {
    $_SESSION['user'] = [
        'id' => 1,
        'username' => 'admin',
        'name' => 'Administrator',
        'role' => 'admin'
    ];
}

$current_user_id = $_SESSION['user']['id'];

echo "<!DOCTYPE html>
<html>
<head>
    <title>Comprehensive Chat Debug</title>
    <style>
        body { font-family: 'Courier New', monospace; background: #0a0b1e; color: #fff; padding: 20px; }
        .box { background: rgba(255,255,255,0.05); padding: 20px; border-radius: 12px; margin: 20px 0; border: 1px solid rgba(255,255,255,0.1); }
        .success { color: #10b981; font-weight: bold; }
        .error { color: #ef4444; font-weight: bold; }
        .info { color: #595cf3; font-weight: bold; }
        .warning { color: #f59e0b; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; font-size: 13px; }
        td, th { padding: 10px; border: 1px solid rgba(255,255,255,0.15); text-align: left; }
        th { background: rgba(89, 92, 243, 0.3); }
        pre { background: rgba(0,0,0,0.4); padding: 15px; border-radius: 8px; overflow-x: auto; font-size: 12px; }
        .btn { background: #595cf3; color: white; padding: 10px 20px; text-decoration: none; border-radius: 6px; display: inline-block; margin: 5px; border: none; cursor: pointer; }
        .btn:hover { background: #4a4dcf; }
    </style>
</head>
<body>
<h1>💬 Comprehensive Chat Debug</h1>
<p>Current User ID: <strong>$current_user_id</strong> (".htmlspecialchars($_SESSION['user']['username']).")</p>
";

// STEP 1: Check total users
echo "<div class='box'>";
echo "<h2>1. Total Users in Database</h2>";

$totalUsers = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
echo "<p>Total users: <strong>$totalUsers</strong></p>";

if ($totalUsers <= 1) {
    echo "<p class='error'>❌ PROBLEM: Only 1 user exists! Need at least 2 users for chat.</p>";
    echo "<p class='info'>ℹ️ Creating sample users...</p>";
    
    // Create sample users
    $sampleUsers = [
        ['Ahmad Hidayat', 'ahmad', 'ahmad123', 'member'],
        ['Budi Santoso', 'budi', 'budi123', 'member'],
        ['Citra Dewi', 'citra', 'citra123', 'member']
    ];
    
    foreach ($sampleUsers as $user) {
        try {
            $stmt = $conn->prepare("INSERT INTO users (name, username, password, role, department, jabatan, last_activity) VALUES (?, ?, ?, ?, 'Operations', 'Staff', CURRENT_TIMESTAMP - (random() * INTERVAL '5 minutes'))");
            $stmt->bind_param("ssss", $user[0], $user[1], $user[2], $user[3]);
            if ($stmt->execute()) {
                echo "<p class='success'>✅ Created user: {$user[0]} ({$user[1]})</p>";
            }
            $stmt->close();
        } catch (Exception $e) {
            echo "<p class='warning'>⚠️ User {$user[1]} may already exist</p>";
        }
    }
    
    $totalUsers = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
    echo "<p>New total: <strong>$totalUsers</strong></p>";
}

echo "</div>";

// STEP 2: Check all users with last_activity
echo "<div class='box'>";
echo "<h2>2. All Users with Last Activity</h2>";

$result = $conn->query("
    SELECT 
        id, 
        name, 
        username, 
        role,
        last_activity,
        EXTRACT(EPOCH FROM (CURRENT_TIMESTAMP - last_activity)) as seconds_ago,
        CASE 
            WHEN EXTRACT(EPOCH FROM (CURRENT_TIMESTAMP - last_activity)) <= 300 THEN '🟢 Online'
            ELSE '🔴 Offline'
        END as status
    FROM users
    ORDER BY id
");

if ($result && $result->num_rows > 0) {
    echo "<table>";
    echo "<tr><th>ID</th><th>Name</th><th>Username</th><th>Role</th><th>Last Activity</th><th>Seconds Ago</th><th>Status</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['id']) . "</td>";
        echo "<td>" . htmlspecialchars($row['name']) . "</td>";
        echo "<td>" . htmlspecialchars($row['username']) . "</td>";
        echo "<td>" . htmlspecialchars($row['role']) . "</td>";
        echo "<td>" . htmlspecialchars($row['last_activity'] ?? 'NULL') . "</td>";
        echo "<td>" . number_format((float)$row['seconds_ago'], 1) . "s</td>";
        echo "<td>" . $row['status'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p class='error'>❌ No users found!</p>";
}

echo "</div>";

// STEP 3: Test exact query from chat.php
echo "<div class='box'>";
echo "<h2>3. Testing Exact Query from chat.php (user_id = $current_user_id)</h2>";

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

$stmt->bind_param("ii", $current_user_id, $current_user_id);
$stmt->execute();
$result = $stmt->get_result();

echo "<p>Query executed. Found <strong>" . $result->num_rows . "</strong> users</p>";

if ($result->num_rows > 0) {
    echo "<table>";
    echo "<tr><th>ID</th><th>Name</th><th>Photo</th><th>Last Activity</th><th>Seconds Ago</th><th>Unread</th></tr>";
    while ($row = $result->fetch_assoc()) {
        $seconds = (int)$row['seconds_ago'];
        $isOnline = $seconds <= 300 ? '🟢' : '🔴';
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['id']) . "</td>";
        echo "<td>" . htmlspecialchars($row['name']) . "</td>";
        echo "<td>" . (empty($row['profile_photo']) ? 'No photo' : 'Has photo') . "</td>";
        echo "<td>" . htmlspecialchars($row['last_activity']) . "</td>";
        echo "<td>" . number_format($seconds, 1) . "s $isOnline</td>";
        echo "<td>" . htmlspecialchars($row['unread_count']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    echo "<p class='success'>✅ Query works! Users should appear in chat.</p>";
} else {
    echo "<p class='error'>❌ Query returned 0 users!</p>";
    echo "<p class='warning'>Possible causes:</p>";
    echo "<ul>";
    echo "<li>Only 1 user exists in database (current user)</li>";
    echo "<li>All other users have last_activity = NULL</li>";
    echo "<li>WHERE u.id != $current_user_id filters out everyone</li>";
    echo "</ul>";
}

$stmt->close();
echo "</div>";

// STEP 4: Update all last_activity to recent
echo "<div class='box'>";
echo "<h2>4. Fix: Update All Users Last Activity</h2>";

$updateResult = $conn->query("
    UPDATE users 
    SET last_activity = CURRENT_TIMESTAMP - (random() * INTERVAL '10 minutes')
    WHERE last_activity IS NULL OR last_activity < CURRENT_TIMESTAMP - INTERVAL '1 hour'
");

if ($updateResult) {
    $affected = $conn->affected_rows;
    echo "<p class='success'>✅ Updated $affected users with new last_activity</p>";
    echo "<p><a href='debug_chat_full.php' class='btn'>🔄 Refresh Page</a></p>";
} else {
    echo "<p class='error'>❌ Update failed</p>";
}

echo "</div>";

// STEP 5: Test API endpoint
echo "<div class='box'>";
echo "<h2>5. Test API Endpoint (ajax/chat.php?action=online)</h2>";

$ch = curl_init("http://localhost/ayocuti_oldchat/ajax/chat.php?action=online");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIE, session_name() . '=' . session_id());
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

echo "<p>HTTP Code: <strong>$httpCode</strong></p>";

if ($curlError) {
    echo "<p class='error'>cURL Error: $curlError</p>";
}

if ($response) {
    $data = json_decode($response, true);
    if ($data !== null) {
        if (count($data) > 0) {
            echo "<p class='success'>✅ API returned " . count($data) . " users</p>";
            echo "<pre>" . json_encode($data, JSON_PRETTY_PRINT) . "</pre>";
        } else {
            echo "<p class='error'>❌ API returned empty array []</p>";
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

// STEP 6: Quick SQL fix
echo "<div class='box'>";
echo "<h2>6. Manual SQL Fix (Run in Supabase)</h2>";
echo "<pre>-- Update all users last_activity
UPDATE users 
SET last_activity = CURRENT_TIMESTAMP - (random() * INTERVAL '5 minutes')
WHERE last_activity IS NULL;

-- Create test users if needed
INSERT INTO users (name, username, password, role, department, jabatan, last_activity)
VALUES 
  ('Test User 1', 'testuser1', 'test123', 'member', 'Operations', 'Staff', CURRENT_TIMESTAMP),
  ('Test User 2', 'testuser2', 'test123', 'member', 'Operations', 'Staff', CURRENT_TIMESTAMP - INTERVAL '2 minutes')
ON CONFLICT (username) DO NOTHING;

-- Verify
SELECT id, name, username, last_activity, 
       EXTRACT(EPOCH FROM (CURRENT_TIMESTAMP - last_activity)) as seconds_ago
FROM users
ORDER BY id;</pre>";
echo "</div>";

echo "<p><a href='index.php' class='btn'>← Back to Dashboard</a> | <a href='debug_chat_users.php' class='btn'>Simple Debug</a></p>";
echo "</body></html>";
?>
