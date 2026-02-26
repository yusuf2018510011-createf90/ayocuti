<?php
/**
 * Test Send Message Directly
 */
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Mock login
$_SESSION['user'] = [
    'id' => 1,
    'username' => 'admin',
    'name' => 'Administrator',
    'role' => 'admin'
];

require_once 'config/database.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Test Send Message</title>
    <style>
        body { font-family: monospace; background: #0a0b1e; color: #fff; padding: 20px; }
        .box { background: rgba(255,255,255,0.05); padding: 20px; border-radius: 12px; margin: 20px 0; }
        .success { color: #10b981; }
        .error { color: #ef4444; }
        input, textarea { width: 100%; padding: 10px; margin: 10px 0; background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); color: #fff; border-radius: 6px; }
        button { background: #595cf3; color: white; padding: 12px 24px; border: none; border-radius: 6px; cursor: pointer; }
        pre { background: rgba(0,0,0,0.3); padding: 15px; border-radius: 8px; overflow-x: auto; }
    </style>
</head>
<body>
<h1>📧 Test Send Message</h1>

<div class='box'>
    <h2>Send Test Message</h2>
    <form method='POST' action='test_send_message.php'>
        <label>Receiver ID:</label>
        <input type='number' name='receiver' value='2' required>
        
        <label>Message:</label>
        <textarea name='message' rows='4' required>Test message from test_send_message.php</textarea>
        
        <button type='submit'>Send Message</button>
    </form>
</div>";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    echo "<div class='box'>";
    echo "<h2>Result</h2>";
    
    try {
        $receiver = isset($_POST['receiver']) ? (int)$_POST['receiver'] : 0;
        $message = isset($_POST['message']) ? trim($_POST['message']) : '';
        $user_id = $_SESSION['user']['id'];
        
        echo "<p><strong>From User ID:</strong> $user_id</p>";
        echo "<p><strong>To Receiver ID:</strong> $receiver</p>";
        echo "<p><strong>Message:</strong> " . htmlspecialchars($message) . "</p>";
        
        // Test prepare
        echo "<h3>Step 1: Prepare Statement</h3>";
        $stmt = $conn->prepare("
            INSERT INTO chat_messages (sender_id, receiver_id, message, is_read)
            VALUES (?, ?, ?, FALSE)
        ");
        
        if (!$stmt) {
            echo "<p class='error'>❌ Failed to prepare: " . htmlspecialchars($conn->error) . "</p>";
            throw new Exception("Prepare failed: " . $conn->error);
        }
        echo "<p class='success'>✅ Statement prepared successfully</p>";
        
        // Test bind_param
        echo "<h3>Step 2: Bind Parameters</h3>";
        $result = $stmt->bind_param("iis", $user_id, $receiver, $message);
        
        if (!$result) {
            echo "<p class='error'>❌ Failed to bind: " . htmlspecialchars($stmt->error) . "</p>";
            throw new Exception("Bind failed: " . $stmt->error);
        }
        echo "<p class='success'>✅ Parameters bound successfully</p>";
        
        // Test execute
        echo "<h3>Step 3: Execute</h3>";
        $result = $stmt->execute();
        
        if (!$result) {
            echo "<p class='error'>❌ Failed to execute: " . htmlspecialchars($stmt->error) . "</p>";
            throw new Exception("Execute failed: " . $stmt->error);
        }
        
        $insert_id = $stmt->insert_id;
        echo "<p class='success'>✅ Message sent successfully! ID: $insert_id</p>";
        
        $stmt->close();
        
        // Verify message was inserted
        echo "<h3>Step 4: Verify Insert</h3>";
        $verify = $conn->prepare("SELECT * FROM chat_messages WHERE id = ?");
        $verify->bind_param("i", $insert_id);
        $verify->execute();
        $verify_result = $verify->get_result();
        
        if ($verify_result && $verify_result->num_rows > 0) {
            $msg = $verify_result->fetch_assoc();
            echo "<p class='success'>✅ Message verified in database!</p>";
            echo "<pre>" . json_encode($msg, JSON_PRETTY_PRINT) . "</pre>";
        } else {
            echo "<p class='error'>❌ Message not found in database!</p>";
        }
        $verify->close();
        
    } catch (Exception $e) {
        echo "<p class='error'>❌ Exception: " . htmlspecialchars($e->getMessage()) . "</p>";
        echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
    }
    
    echo "</div>";
}

// Show recent messages
echo "<div class='box'>";
echo "<h2>Recent Messages</h2>";

$messages = $conn->query("
    SELECT cm.*, 
           sender.name as sender_name, 
           receiver.name as receiver_name 
    FROM chat_messages cm
    LEFT JOIN users sender ON cm.sender_id = sender.id
    LEFT JOIN users receiver ON cm.receiver_id = receiver.id
    ORDER BY cm.created_at DESC
    LIMIT 10
");

if ($messages && $messages->num_rows > 0) {
    echo "<table border='1' style='width: 100%; border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Sender</th><th>Receiver</th><th>Message</th><th>Read</th><th>Time</th></tr>";
    while ($row = $messages->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>" . htmlspecialchars($row['sender_name'] ?? 'N/A') . "</td>";
        echo "<td>" . htmlspecialchars($row['receiver_name'] ?? 'N/A') . "</td>";
        echo "<td>" . htmlspecialchars(substr($row['message'], 0, 50)) . "...</td>";
        echo "<td>" . ($row['is_read'] ? '✓' : '✗') . "</td>";
        echo "<td>{$row['created_at']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p class='info'>ℹ️ No messages yet</p>";
}
echo "</div>";

echo "</body></html>";
?>
