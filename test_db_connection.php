<?php
/**
 * Test Database Connection & Tables
 * Akses: http://ayocuti.infinityfreeapp.com/test_db_connection.php
 */

require_once 'config/database.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>DB Test - AyoCuti</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body { font-family: monospace; background: #1a1b3a; color: #fff; padding: 20px; }
        .box { background: rgba(255,255,255,0.05); padding: 15px; border-radius: 8px; margin: 10px 0; }
        .success { color: #10b981; }
        .error { color: #ef4444; }
        .warning { color: #f59e0b; }
        table { width: 100%; border-collapse: collapse; }
        td, th { padding: 8px; border: 1px solid rgba(255,255,255,0.1); }
        th { background: rgba(89, 92, 243, 0.2); }
    </style>
</head>
<body>
<h1>🔍 Database Connection Test</h1>

<div class="box">
<h2>1. Connection Info</h2>
<p><strong>Host:</strong> <?= htmlspecialchars($host) ?></p>
<p><strong>User:</strong> <?= htmlspecialchars($user) ?></p>
<p><strong>Database:</strong> <?= htmlspecialchars($db) ?></p>
</div>

<div class="box">
<h2>2. Connection Status</h2>
<?php
if (!$conn) {
    echo '<p class="error">❌ Connection object is NULL</p>';
} elseif ($conn->connect_error) {
    echo '<p class="error">❌ Connection failed: ' . htmlspecialchars($conn->connect_error) . '</p>';
} else {
    echo '<p class="success">✅ Connected to MySQL!</p>';
    
    $result = $conn->query("SELECT VERSION() as ver");
    if ($result) {
        $row = $result->fetch_assoc();
        echo '<p><strong>MySQL Version:</strong> ' . htmlspecialchars($row['ver']) . '</p>';
    }
}
?>
</div>

<div class="box">
<h2>3. Tables Check</h2>
<?php
if ($conn && !$conn->connect_error) {
    $required_tables = [
        'users', 'cuti', 'cuti_approvals', 
        'chat_messages', 'holidays', 
        'company_settings', 'login_logs'
    ];
    
    $result = $conn->query("SHOW TABLES");
    $existing_tables = [];
    
    if ($result) {
        while ($row = $result->fetch_array()) {
            $existing_tables[] = $row[0];
        }
    }
    
    echo '<table><tr><th>Table</th><th>Status</th></tr>';
    foreach ($required_tables as $table) {
        $exists = in_array($table, $existing_tables);
        $status = $exists ? '<span class="success">✅ Exists</span>' : '<span class="error">❌ Missing</span>';
        echo "<tr><td><strong>$table</strong></td><td>$status</td></tr>";
    }
    echo '</table>';
    
    echo '<p><strong>Existing tables:</strong> ' . implode(', ', $existing_tables) . '</p>';
}
?>
</div>

<div class="box">
<h2>4. Test Query (chat_messages)</h2>
<?php
if ($conn && !$conn->connect_error) {
    $result = $conn->query("SELECT COUNT(*) as total FROM chat_messages");
    if ($result) {
        $row = $result->fetch_assoc();
        echo '<p class="success">✅ Query successful!</p>';
        echo '<p><strong>Total messages:</strong> ' . $row['total'] . '</p>';
    } else {
        echo '<p class="error">❌ Query failed: ' . htmlspecialchars($conn->error) . '</p>';
        echo '<p class="warning">Table chat_messages might not exist</p>';
    }
}
?>
</div>

<div class="box">
<h2>5. Test ajax/chat.php</h2>
<p>Test endpoints directly:</p>
<ul>
    <li><a href="ajax/chat.php?action=online" target="_blank">ajax/chat.php?action=online</a></li>
    <li><a href="ajax/chat.php?action=unread" target="_blank">ajax/chat.php?action=unread</a></li>
</ul>
</div>

<div class="box">
<h2>6. Next Steps</h2>
<?php
$has_users = in_array('users', $existing_tables ?? []);
$has_chat = in_array('chat_messages', $existing_tables ?? []);

if (!$has_users || !$has_chat) {
    echo '<p class="warning">⚠️ Tables missing! You need to:</p>';
    echo '<ol>';
    echo '<li>Go to cPanel / phpMyAdmin</li>';
    echo '<li>Import the MySQL schema</li>';
    echo '<li>Or run setup script if available</li>';
    echo '</ol>';
} else {
    echo '<p class="success">✅ All tables exist! If chat still has issues, check:</p>';
    echo '<ul>';
    echo '<li>Browser console for errors</li>';
    echo '<li>Session is working (try logout/login)</li>';
    echo '<li>InfinityFree rate limits</li>';
    echo '</ul>';
}
?>
</div>

<p><a href="index.php">← Back to Dashboard</a></p>
</body>
</html>
