<?php
/**
 * Debug User Action
 * Test user creation/update
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once '../config/database.php';

// Mock admin session
$_SESSION['user'] = [
    'id' => 1,
    'username' => 'admin',
    'role' => 'admin'
];

echo "<!DOCTYPE html>
<html>
<head>
    <title>Debug User Action</title>
    <style>
        body { font-family: monospace; background: #0a0b1e; color: #fff; padding: 20px; }
        .box { background: rgba(255,255,255,0.05); padding: 15px; border-radius: 8px; margin: 10px 0; }
        .success { color: #10b981; }
        .error { color: #ef4444; }
        pre { background: rgba(0,0,0,0.3); padding: 10px; border-radius: 4px; overflow-x: auto; }
    </style>
</head>
<body>
<h1>🔍 Debug User Action</h1>
";

// Test database connection
echo "<div class='box'>";
echo "<h2>1. Database Connection</h2>";
try {
    $result = $conn->query("SELECT COUNT(*) as count FROM users");
    $row = $result->fetch_assoc();
    echo "<p class='success'>✓ Connected - Users: " . $row['count'] . "</p>";
} catch (Exception $e) {
    echo "<p class='error'>✗ Error: " . $e->getMessage() . "</p>";
}
echo "</div>";

// Test INSERT
echo "<div class='box'>";
echo "<h2>2. Test INSERT User</h2>";

$test_data = [
    'name' => 'Test User ' . time(),
    'username' => 'testuser_' . time(),
    'password' => 'test123',
    'role' => 'member',
    'nik' => 'EMP' . rand(10000, 99999),
    'department' => 'Testing',
    'jabatan' => 'Tester',
    'join_date' => date('Y-m-d'),
    'phone' => '08123456789',
    'address' => 'Test Address',
    'profile_photo' => 'uploads/profile/default.png'
];

echo "<pre>Test Data:\n" . print_r($test_data, true) . "</pre>";

try {
    $stmt = $conn->prepare("
        INSERT INTO users (name, username, password, role, nik, department, jabatan, join_date, phone, address, profile_photo)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    echo "<p>Preparing statement... </p>";
    
    $stmt->bind_param(
        "sssssssssss",
        $test_data['name'],
        $test_data['username'],
        $test_data['password'],
        $test_data['role'],
        $test_data['nik'],
        $test_data['department'],
        $test_data['jabatan'],
        $test_data['join_date'],
        $test_data['phone'],
        $test_data['address'],
        $test_data['profile_photo']
    );
    
    echo "<p>Binding parameters... </p>";
    
    if ($stmt->execute()) {
        $new_id = $stmt->insert_id();
        echo "<p class='success'>✓ INSERT successful! New ID: $new_id</p>";
        
        // Cleanup - delete test user
        $conn->prepare("DELETE FROM users WHERE id = ?")->bind_param("i", $new_id)->execute();
        echo "<p class='info'>ℹ️ Test user deleted</p>";
    } else {
        echo "<p class='error'>✗ INSERT failed</p>";
    }
    
    $stmt->close();
    
} catch (Exception $e) {
    echo "<p class='error'>✗ Exception: " . $e->getMessage() . "</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}

echo "</div>";

// Test table structure
echo "<div class='box'>";
echo "<h2>3. Users Table Structure</h2>";

try {
    $result = $conn->query("
        SELECT column_name, data_type, is_nullable, column_default
        FROM information_schema.columns
        WHERE table_name = 'users'
        ORDER BY ordinal_position
    ");
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Column</th><th>Type</th><th>Nullable</th><th>Default</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['column_name']) . "</td>";
        echo "<td>" . htmlspecialchars($row['data_type']) . "</td>";
        echo "<td>" . htmlspecialchars($row['is_nullable']) . "</td>";
        echo "<td>" . htmlspecialchars($row['column_default'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (Exception $e) {
    echo "<p class='error'>✗ Error: " . $e->getMessage() . "</p>";
}

echo "</div>";

echo "<a href='../views/users.php' style='color: #595cf3;'>← Back to Users</a>";
echo "</body></html>";
?>
