<?php
/**
 * Supabase Database Checker
 * Check all tables and data in Supabase
 */
session_start();
require_once 'config/database.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Supabase Database Checker</title>
    <style>
        body { font-family: monospace; background: #0a0b1e; color: #fff; padding: 20px; }
        .box { background: rgba(255,255,255,0.05); padding: 15px; border-radius: 8px; margin: 10px 0; }
        .success { color: #10b981; }
        .error { color: #ef4444; }
        .info { color: #595cf3; }
        .warning { color: #f59e0b; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        td, th { padding: 6px; border: 1px solid rgba(255,255,255,0.1); }
        th { background: rgba(89, 92, 243, 0.2); }
        pre { background: rgba(0,0,0,0.3); padding: 10px; border-radius: 4px; overflow-x: auto; }
    </style>
</head>
<body>
<h1>🔍 Supabase Database Checker</h1>
<p>Host: <strong>db.niifycyypvhaossecvdk.supabase.co</strong></p>
";

// Test connection
echo "<div class='box'>";
echo "<h2>1. Connection Test</h2>";
try {
    $result = $conn->query("SELECT version()");
    $row = $result->fetch_assoc();
    echo "<p class='success'>✅ Connected to Supabase!</p>";
    echo "<pre>" . htmlspecialchars($row['version']) . "</pre>";
    
    $result = $conn->query("SELECT current_database()");
    $row = $result->fetch_assoc();
    echo "<p><strong>Database:</strong> " . htmlspecialchars($row['current_database']) . "</p>";
    
    $result = $conn->query("SELECT current_user");
    $row = $result->fetch_assoc();
    echo "<p><strong>User:</strong> " . htmlspecialchars($row['current_user']) . "</p>";
} catch (Exception $e) {
    echo "<p class='error'>❌ Connection failed: " . htmlspecialchars($e->getMessage()) . "</p>";
}
echo "</div>";

// List all tables
echo "<div class='box'>";
echo "<h2>2. All Tables in Database</h2>";

$result = $conn->query("
    SELECT tablename 
    FROM pg_tables 
    WHERE schemaname = 'public' 
    ORDER BY tablename
");

if ($result && $result->num_rows > 0) {
    echo "<p class='success'>✅ Found " . $result->num_rows . " tables:</p>";
    echo "<table><tr><th>Table Name</th><th>Row Count</th></tr>";
    while ($row = $result->fetch_assoc()) {
        $tableName = $row['tablename'];
        $countResult = $conn->query("SELECT COUNT(*) as count FROM $tableName");
        $count = $countResult ? $countResult->fetch_assoc()['count'] : 0;
        echo "<tr>";
        echo "<td><strong>" . htmlspecialchars($tableName) . "</strong></td>";
        echo "<td>" . number_format($count) . " rows</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p class='error'>❌ No tables found!</p>";
}
echo "</div>";

// Check cuti table structure
echo "<div class='box'>";
echo "<h2>3. Cuti Table Structure</h2>";

$result = $conn->query("
    SELECT column_name, data_type, is_nullable, column_default
    FROM information_schema.columns
    WHERE table_name = 'cuti'
    ORDER BY ordinal_position
");

if ($result && $result->num_rows > 0) {
    echo "<table>";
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
} else {
    echo "<p class='error'>❌ Table 'cuti' not found!</p>";
}
echo "</div>";

// Check cuti data
echo "<div class='box'>";
echo "<h2>4. Cuti Table Data</h2>";

$result = $conn->query("SELECT COUNT(*) as count FROM cuti");
$count = $result ? $result->fetch_assoc()['count'] : 0;
echo "<p>Total records: <strong>" . number_format($count) . "</strong></p>";

// Count by jenis
$result = $conn->query("
    SELECT jenis, COUNT(*) as count 
    FROM cuti 
    GROUP BY jenis 
    ORDER BY count DESC
");

if ($result && $result->num_rows > 0) {
    echo "<p>Records by jenis:</p>";
    echo "<table><tr><th>Jenis</th><th>Count</th></tr>";
    while ($row = $result->fetch_assoc()) {
        $jenis = $row['jenis'];
        $count = $row['count'];
        $isLapangan = (strtolower($jenis) === 'lapangan');
        echo "<tr>";
        echo "<td>" . htmlspecialchars($jenis) . ($isLapangan ? " <span class='success'>(Lapangan)</span>" : "") . "</td>";
        echo "<td><strong>" . number_format($count) . "</strong></td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Show all records
echo "<p>All cuti records (first 50):</p>";
$result = $conn->query("
    SELECT c.id, c.jenis, c.keterangan, c.status, c.tanggal, c.user_id, u.name as user_name
    FROM cuti c
    LEFT JOIN users u ON c.user_id = u.id
    ORDER BY c.id ASC
    LIMIT 50
");

if ($result && $result->num_rows > 0) {
    echo "<table>";
    echo "<tr><th>ID</th><th>User</th><th>Jenis</th><th>Keterangan</th><th>Status</th><th>Tanggal</th><th>Export</th></tr>";
    while ($row = $result->fetch_assoc()) {
        $jenis = strtolower($row['jenis']);
        $isLapangan = ($jenis === 'lapangan');
        $exportFile = $isLapangan ? 'export_lapangan_pdf.php' : 'export_cuti_pdf.php';
        $exportColor = $isLapangan ? '#10b981' : '#595cf3';
        
        echo "<tr>";
        echo "<td><strong>" . htmlspecialchars($row['id']) . "</strong></td>";
        echo "<td>" . htmlspecialchars($row['user_name'] ?? 'N/A') . "</td>";
        echo "<td>" . htmlspecialchars($row['jenis']) . "</td>";
        echo "<td>" . htmlspecialchars($row['keterangan'] ?? '-') . "</td>";
        echo "<td>" . htmlspecialchars($row['status']) . "</td>";
        echo "<td>" . htmlspecialchars($row['tanggal']) . "</td>";
        echo "<td><a href='ajax/$exportFile?id=" . $row['id'] . "' target='_blank' style='background: $exportColor; color: white; padding: 4px 8px; text-decoration: none; border-radius: 3px; font-size: 11px;'>📄 Export</a></td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p class='error'>❌ No data in cuti table!</p>";
}
echo "</div>";

// Check users table
echo "<div class='box'>";
echo "<h2>5. Users Table</h2>";

$result = $conn->query("SELECT COUNT(*) as count FROM users");
$count = $result ? $result->fetch_assoc()['count'] : 0;
echo "<p>Total users: <strong>" . number_format($count) . "</strong></p>";

$result = $conn->query("SELECT id, name, username, role FROM users ORDER BY id LIMIT 20");
if ($result && $result->num_rows > 0) {
    echo "<table><tr><th>ID</th><th>Name</th><th>Username</th><th>Role</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['id']) . "</td>";
        echo "<td>" . htmlspecialchars($row['name']) . "</td>";
        echo "<td>" . htmlspecialchars($row['username']) . "</td>";
        echo "<td>" . htmlspecialchars($row['role']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}
echo "</div>";

// Summary and recommendations
echo "<div class='box'>";
echo "<h2>6. Summary & Recommendations</h2>";

$lapanganResult = $conn->query("SELECT COUNT(*) as count FROM cuti WHERE LOWER(jenis) = 'lapangan'");
$lapanganCount = $lapanganResult ? $lapanganResult->fetch_assoc()['count'] : 0;

if ($lapanganCount == 0) {
    echo "<p class='warning'>⚠️ <strong>PROBLEM FOUND:</strong> No lapangan records in database!</p>";
    echo "<p>To fix this:</p>";
    echo "<ol>";
    echo "<li>Go to <a href='index.php?page=lapangan' style='color: #595cf3;'>Lapangan page</a></li>";
    echo "<li>Create a new lapangan record</li>";
    echo "<li>Then try export again</li>";
    echo "</ol>";
} else {
    echo "<p class='success'>✅ Found <strong>$lapanganCount</strong> lapangan records</p>";
    echo "<p>You can export lapangan PDF from:</p>";
    echo "<ul>";
    echo "<li><a href='index.php?page=lapangan' style='color: #595cf3;'>Lapangan page</a> - Click export button on any record</li>";
    echo "</ul>";
}

echo "</div>";

echo "<p><a href='index.php' style='color: #595cf3;'>← Back to Dashboard</a></p>";
echo "</body></html>";
?>
