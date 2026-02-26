<?php
/**
 * Chat System - MySQL Compatible
 * Fixed for: InfinityFree / Free Hosting
 */

// Start output buffering
ob_start();

// Disable ALL error output
error_reporting(0);
ini_set('display_errors', 0);

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Helper: Clean JSON response
function jsonOut($data, $code = 200) {
    ob_end_clean();
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

// Check auth
if (!isset($_SESSION['user']) || !isset($_SESSION['user']['id'])) {
    jsonOut(['error' => 'Unauthorized'], 401);
}

$user_id = (int)$_SESSION['user']['id'];

// Load database
if (!file_exists('../config/database.php')) {
    jsonOut(['error' => 'Config not found'], 500);
}

require_once '../config/database.php';

// Check connection
if (!$conn || $conn->connect_error) {
    jsonOut(['error' => 'DB connection failed'], 500);
}

// Update activity
@$conn->query("UPDATE users SET last_activity = NOW() WHERE id = $user_id");

/* ===== ONLINE USERS ===== */
if (isset($_GET['action']) && $_GET['action'] == 'online') {
    $result = $conn->query("
        SELECT id, name, 
               COALESCE(profile_photo, 'uploads/profile/default.png') as profile_photo,
               last_activity
        FROM users 
        WHERE id != $user_id
        ORDER BY last_activity DESC
    ");
    
    if (!$result) {
        jsonOut(['error' => 'Query failed', 'sql_error' => $conn->error], 500);
    }
    
    $users = [];
    while ($row = $result->fetch_assoc()) {
        $users[] = [
            'id' => (int)$row['id'],
            'name' => $row['name'],
            'profile_photo' => $row['profile_photo'],
            'last_activity' => $row['last_activity'],
            'is_online' => false,
            'status_text' => 'Offline',
            'unread_count' => 0
        ];
    }
    
    jsonOut($users);
}

/* ===== UNREAD COUNT ===== */
if (isset($_GET['action']) && $_GET['action'] == 'unread') {
    $result = $conn->query("
        SELECT COUNT(*) as total FROM chat_messages 
        WHERE receiver_id = $user_id AND is_read = 0
    ");
    
    if (!$result) {
        jsonOut(['unread_count' => 0, 'error' => $conn->error], 500);
    }
    
    $row = $result->fetch_assoc();
    jsonOut(['unread_count' => (int)$row['total']]);
}

/* ===== MARK READ ===== */
if (isset($_GET['action']) && $_GET['action'] == 'mark_read') {
    $other = isset($_GET['user']) ? (int)$_GET['user'] : 0;
    if ($other <= 0) jsonOut(['error' => 'Invalid user'], 400);
    
    $conn->query("UPDATE chat_messages SET is_read = 1 
                  WHERE sender_id = $other AND receiver_id = $user_id AND is_read = 0");
    
    jsonOut(['status' => 'success']);
}

/* ===== LOAD MESSAGES ===== */
if (isset($_GET['action']) && $_GET['action'] == 'load') {
    $other = isset($_GET['user']) ? (int)$_GET['user'] : 0;
    if ($other <= 0) jsonOut(['error' => 'Invalid user'], 400);
    
    $result = $conn->query("
        SELECT * FROM chat_messages 
        WHERE (sender_id = $user_id AND receiver_id = $other)
           OR (sender_id = $other AND receiver_id = $user_id)
        ORDER BY created_at DESC
        LIMIT 50
    ");
    
    if (!$result) {
        jsonOut(['error' => 'Query failed', 'sql_error' => $conn->error], 500);
    }
    
    $messages = [];
    while ($row = $result->fetch_assoc()) {
        $messages[] = $row;
    }
    $messages = array_reverse($messages);
    
    // Mark as read
    $conn->query("UPDATE chat_messages SET is_read = 1 
                  WHERE sender_id = $other AND receiver_id = $user_id AND is_read = 0");
    
    jsonOut($messages);
}

/* ===== SEND MESSAGE ===== */
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $receiver = isset($_POST['receiver']) ? (int)$_POST['receiver'] : 0;
    $message = isset($_POST['message']) ? trim($_POST['message']) : '';
    
    if (empty($message)) {
        jsonOut(['status' => 'error', 'message' => 'Empty message'], 400);
    }
    if ($receiver <= 0 || $receiver == $user_id) {
        jsonOut(['status' => 'error', 'message' => 'Invalid receiver'], 400);
    }
    
    $message = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    
    $stmt = $conn->prepare("INSERT INTO chat_messages (sender_id, receiver_id, message, is_read) VALUES (?, ?, ?, 0)");
    if (!$stmt) {
        jsonOut(['status' => 'error', 'message' => 'Prepare failed'], 500);
    }
    
    $stmt->bind_param("iis", $user_id, $receiver, $message);
    
    if ($stmt->execute()) {
        jsonOut(['status' => 'success']);
    } else {
        jsonOut(['status' => 'error', 'message' => 'Send failed'], 500);
    }
}

// Default
jsonOut(['status' => 'ok']);
?>
