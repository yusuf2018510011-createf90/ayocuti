<?php
/**
 * Debug Chat API - Test ajax/chat.php directly
 * Akses: http://ayocutirgeotek.rf.gd/debug_chat_api.php
 */

// Start session
session_start();

// Mock login untuk test (hapus di production)
if (!isset($_SESSION['user'])) {
    $_SESSION['user'] = ['id' => 1, 'name' => 'Test Admin'];
}

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Debug Chat API</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body { font-family: monospace; background: #0a0b1e; color: #fff; padding: 20px; }
        .box { background: rgba(255,255,255,0.05); padding: 15px; border-radius: 8px; margin: 10px 0; }
        .success { color: #10b981; }
        .error { color: #ef4444; }
        .warning { color: #f59e0b; }
        pre { background: rgba(0,0,0,0.3); padding: 10px; border-radius: 4px; overflow-x: auto; }
        .btn { background: #595cf3; color: white; padding: 8px 16px; text-decoration: none; border-radius: 4px; display: inline-block; margin: 5px 0; }
    </style>
</head>
<body>
<h1>🔍 Debug Chat API</h1>

<div class="box">
<h2>1. Session Info</h2>
<pre><?php print_r($_SESSION); ?></pre>
<p><strong>Current User ID:</strong> <?= isset($_SESSION['user']['id']) ? $_SESSION['user']['id'] : 'NOT SET' ?></p>
</div>

<div class="box">
<h2>2. Test API: action=online</h2>
<a href="ajax/chat.php?action=online" class="btn" target="_blank">Open ajax/chat.php?action=online</a>
<?php
require_once 'config/database.php';

if ($conn && !$conn->connect_error) {
    echo '<p class="success">✅ Database connected</p>';
    
    // Test query directly
    $user_id = (int)($_SESSION['user']['id'] ?? 1);
    $result = $conn->query("
        SELECT id, name,
               COALESCE(profile_photo, 'uploads/profile/default.png') as profile_photo,
               last_activity
        FROM users
        WHERE id != $user_id
        ORDER BY last_activity DESC
    ");
    
    if ($result) {
        echo '<p class="success">✅ Query executed successfully</p>';
        echo '<p><strong>Found ' . $result->num_rows . ' users</strong></p>';
        echo '<pre>';
        while ($row = $result->fetch_assoc()) {
            print_r($row);
        }
        echo '</pre>';
    } else {
        echo '<p class="error">❌ Query failed: ' . htmlspecialchars($conn->error) . '</p>';
    }
} else {
    echo '<p class="error">❌ Database connection failed</p>';
}
?>
</div>

<div class="box">
<h2>3. Test API: action=unread</h2>
<a href="ajax/chat.php?action=unread" class="btn" target="_blank">Open ajax/chat.php?action=unread</a>
<?php
if ($conn && !$conn->connect_error) {
    $user_id = (int)($_SESSION['user']['id'] ?? 1);
    $result = $conn->query("
        SELECT COUNT(*) as total FROM chat_messages
        WHERE receiver_id = $user_id AND is_read = 0
    ");
    
    if ($result) {
        $row = $result->fetch_assoc();
        echo '<p class="success">✅ Unread query successful</p>';
        echo '<p><strong>Unread messages:</strong> ' . $row['total'] . '</p>';
    } else {
        echo '<p class="error">❌ Query failed: ' . htmlspecialchars($conn->error) . '</p>';
    }
}
?>
</div>

<div class="box">
<h2>4. cURL Test (Simulate Browser Request)</h2>
<?php
$baseUrl = 'https://ayocutirgeotek.rf.gd';

// Test online endpoint
$ch = curl_init("$baseUrl/ajax/chat.php?action=online");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

echo '<p><strong>HTTP Code:</strong> ' . $httpCode . '</p>';
if ($error) {
    echo '<p class="error">❌ cURL Error: ' . htmlspecialchars($error) . '</p>';
} else {
    echo '<p class="success">✅ cURL request successful</p>';
}
echo '<p><strong>Response:</strong></p>';
echo '<pre>' . htmlspecialchars($response) . '</pre>';

// Check if valid JSON
$data = json_decode($response, true);
if (json_last_error() === JSON_ERROR_NONE) {
    echo '<p class="success">✅ Valid JSON!</p>';
    echo '<pre>'; print_r($data); echo '</pre>';
} else {
    echo '<p class="error">❌ Invalid JSON: ' . json_last_error_msg() . '</p>';
}
?>
</div>

<div class="box">
<h2>5. Check File Permissions</h2>
<p><strong>ajax/chat.php exists:</strong> <?= file_exists('ajax/chat.php') ? '✅ Yes' : '❌ No' ?></p>
<p><strong>ajax/chat.php readable:</strong> <?= is_readable('ajax/chat.php') ? '✅ Yes' : '❌ No' ?></p>
<p><strong>config/database.php exists:</strong> <?= file_exists('config/database.php') ? '✅ Yes' : '❌ No' ?></p>
</div>

<div class="box">
<h2>6. Raw ajax/chat.php Output</h2>
<p>Include output langsung (simulate request):</p>
<?php
// Capture output
ob_start();
$_GET['action'] = 'online';
include 'ajax/chat.php';
$output = ob_get_clean();

echo '<pre>' . htmlspecialchars($output) . '</pre>';

// Check JSON
$data = json_decode($output, true);
if (json_last_error() === JSON_ERROR_NONE) {
    echo '<p class="success">✅ Output is valid JSON!</p>';
} else {
    echo '<p class="error">❌ Output is NOT valid JSON: ' . json_last_error_msg() . '</p>';
    echo '<p class="warning">First 100 chars: ' . htmlspecialchars(substr($output, 0, 100)) . '</p>';
}
?>
</div>

</body>
</html>
