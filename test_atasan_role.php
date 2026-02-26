<?php
/**
 * Test Atasan Role & Permissions
 */
session_start();
require_once 'config/database.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Test Atasan Role</title>
    <style>
        body { font-family: monospace; background: #0a0b1e; color: #fff; padding: 20px; }
        .box { background: rgba(255,255,255,0.05); padding: 20px; border-radius: 12px; margin: 20px 0; }
        .success { color: #10b981; font-weight: bold; }
        .error { color: #ef4444; font-weight: bold; }
        .warning { color: #f59e0b; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { padding: 10px; border: 1px solid rgba(255,255,255,0.1); text-align: left; }
        th { background: rgba(16,185,129,0.2); color: #10b981; }
    </style>
</head>
<body>
<h1>🧪 Test Atasan Role & Permissions</h1>
";

// Check session
echo "<div class='box'>";
echo "<h2>1. Session Check</h2>";
if (isset($_SESSION['user'])) {
    echo "<p class='success'>✅ User logged in!</p>";
    echo "<table>";
    echo "<tr><th>Key</th><th>Value</th></tr>";
    foreach ($_SESSION['user'] as $key => $value) {
        echo "<tr><td>" . htmlspecialchars($key) . "</td><td>" . htmlspecialchars($value) . "</td></tr>";
    }
    echo "</table>";
} else {
    echo "<p class='error'>❌ No user session! Please login first.</p>";
}
echo "</div>";

// Check users table
echo "<div class='box'>";
echo "<h2>2. Users with Role 'atasan'</h2>";
$result = $conn->query("SELECT id, username, name, role FROM users WHERE role = 'atasan'");
if ($result->num_rows > 0) {
    echo "<p class='success'>✅ Found " . $result->num_rows . " user(s) with role 'atasan'</p>";
    echo "<table>";
    echo "<tr><th>ID</th><th>Username</th><th>Name</th><th>Role</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['id']) . "</td>";
        echo "<td>" . htmlspecialchars($row['username']) . "</td>";
        echo "<td>" . htmlspecialchars($row['name']) . "</td>";
        echo "<td>" . htmlspecialchars($row['role']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p class='warning'>⚠️ No users with role 'atasan' found!</p>";
}
echo "</div>";

// Check pending cuti
echo "<div class='box'>";
echo "<h2>3. Pending Cuti Requests</h2>";
$result = $conn->query("SELECT id, user_id, jenis, debit, kredit, status FROM cuti WHERE status = 'pending' LIMIT 10");
if ($result->num_rows > 0) {
    echo "<p class='success'>✅ Found " . $result->num_rows . " pending request(s)</p>";
    echo "<table>";
    echo "<tr><th>ID</th><th>User ID</th><th>Jenis</th><th>Debit</th><th>Kredit</th><th>Status</th><th>Actions</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['id']) . "</td>";
        echo "<td>" . htmlspecialchars($row['user_id']) . "</td>";
        echo "<td>" . htmlspecialchars($row['jenis']) . "</td>";
        echo "<td>" . htmlspecialchars($row['debit']) . "</td>";
        echo "<td>" . htmlspecialchars($row['kredit']) . "</td>";
        echo "<td>" . htmlspecialchars($row['status']) . "</td>";
        echo "<td>";
        echo "<a href='index.php?page=approval&approve=" . $row['id'] . "' style='color: #10b981; margin-right: 10px;'>Approve</a>";
        echo "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p class='warning'>⚠️ No pending requests!</p>";
}
echo "</div>";

// Test approve permission
echo "<div class='box'>";
echo "<h2>4. Permission Test</h2>";
if (isset($_SESSION['user'])) {
    $role = $_SESSION['user']['role'];
    $canApprove = ($role == 'admin' || $role == 'atasan');
    
    if ($canApprove) {
        echo "<p class='success'>✅ User CAN approve/reject (role: $role)</p>";
        echo "<p>Permission check: (\$role == 'admin' || \$role == 'atasan') = TRUE</p>";
    } else {
        echo "<p class='error'>❌ User CANNOT approve/reject (role: $role)</p>";
        echo "<p>Permission check: (\$role == 'admin' || \$role == 'atasan') = FALSE</p>";
    }
} else {
    echo "<p class='error'>❌ Cannot test permissions - no user session</p>";
}
echo "</div>";

echo "<a href='index.php?page=approval' class='btn' style='background: #595cf3; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px; display: inline-block; margin: 10px 5px 10px 0;'>Go to Approval Page</a>";
echo "<a href='index.php' class='btn' style='background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px; display: inline-block; margin: 10px 5px 10px 0;'>Back to Home</a>";
echo "</body></html>";
