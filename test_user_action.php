<?php
/**
 * Test User Action - Debug user save functionality
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

echo "<!DOCTYPE html>
<html>
<head>
    <title>Test User Action</title>
    <style>
        body { font-family: 'Courier New', monospace; background: #0a0b1e; color: #fff; padding: 20px; }
        .box { background: rgba(255,255,255,0.05); padding: 20px; border-radius: 12px; margin: 20px 0; border: 1px solid rgba(255,255,255,0.1); }
        .success { color: #10b981; font-weight: bold; }
        .error { color: #ef4444; font-weight: bold; }
        .warning { color: #f59e0b; font-weight: bold; }
        .info { color: #3b82f6; font-weight: bold; }
        pre { background: rgba(0,0,0,0.4); padding: 15px; border-radius: 8px; overflow-x: auto; font-size: 12px; }
        .btn { background: linear-gradient(135deg, #595cf3 0%, #4a4dcf 100%); color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; display: inline-block; margin: 5px; }
    </style>
</head>
<body>
<h1>🧪 Test User Action</h1>
";

require_once 'config/database.php';
require_once 'config/supabase_storage.php';

// Test 1: Database Connection
echo "<div class='box'>";
echo "<h2>1. Database Connection</h2>";
if ($conn) {
    echo "<p class='success'>✅ Database connected!</p>";
    $result = $conn->query("SHOW TABLES");
    echo "<p class='info'>Tables: " . $result->num_rows . "</p>";
} else {
    echo "<p class='error'>❌ Database connection failed!</p>";
}
echo "</div>";

// Test 2: Supabase Storage Functions
echo "<div class='box'>";
echo "<h2>2. Supabase Storage Functions</h2>";
if (function_exists('uploadToSupabase')) {
    echo "<p class='success'>✅ uploadToSupabase() exists</p>";
} else {
    echo "<p class='error'>❌ uploadToSupabase() NOT found!</p>";
}

if (function_exists('deleteFromSupabase')) {
    echo "<p class='success'>✅ deleteFromSupabase() exists</p>";
} else {
    echo "<p class='error'>❌ deleteFromSupabase() NOT found!</p>";
}

echo "<p class='info'>SUPABASE_URL: " . SUPABASE_URL . "</p>";
echo "<p class='info'>SUPABASE_BUCKET: " . SUPABASE_BUCKET . "</p>";
echo "<p class='info'>LOCAL_UPLOAD_DIR: " . LOCAL_UPLOAD_DIR . "</p>";
echo "</div>";

// Test 3: Check users table structure
echo "<div class='box'>";
echo "<h2>3. Users Table Structure</h2>";
$result = $conn->query("DESCRIBE users");
if ($result) {
    echo "<table style='width: 100%; border-collapse: collapse;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr style='border-bottom: 1px solid rgba(255,255,255,0.1);'>";
        echo "<td style='padding: 8px;'>" . htmlspecialchars($row['Field']) . "</td>";
        echo "<td style='padding: 8px;'>" . htmlspecialchars($row['Type']) . "</td>";
        echo "<td style='padding: 8px;'>" . htmlspecialchars($row['Null']) . "</td>";
        echo "<td style='padding: 8px;'>" . htmlspecialchars($row['Key']) . "</td>";
        echo "<td style='padding: 8px;'>" . htmlspecialchars($row['Default'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p class='error'>❌ Cannot describe users table: " . $conn->error . "</p>";
}
echo "</div>";

// Test 4: Local upload directory
echo "<div class='box'>";
echo "<h2>4. Upload Directory</h2>";
if (is_dir(LOCAL_UPLOAD_DIR)) {
    echo "<p class='success'>✅ Upload directory exists!</p>";
    echo "<p class='info'>Path: " . LOCAL_UPLOAD_DIR . "</p>";
    echo "<p class='info'>Writable: " . (is_writable(LOCAL_UPLOAD_DIR) ? 'Yes' : 'No') . "</p>";
} else {
    echo "<p class='warning'>⚠️ Upload directory does not exist. Creating...</p>";
    if (mkdir(LOCAL_UPLOAD_DIR, 0755, true)) {
        echo "<p class='success'>✅ Directory created!</p>";
    } else {
        echo "<p class='error'>❌ Failed to create directory!</p>";
    }
}
echo "</div>";

echo "<a href='index.php?page=users' class='btn'>Back to Users</a>";
echo "<a href='debug_upload.php' class='btn'>Test Upload</a>";
echo "</body></html>";
