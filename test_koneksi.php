<?php
/**
 * Test Koneksi Supabase - AyoCuti Project
 * Project Ref: niifycyypvhaossecvdk
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html>
<html>
<head>
    <title>Test Koneksi - AyoCuti Supabase</title>
    <style>
        body { 
            font-family: 'Segoe UI', sans-serif; 
            background: linear-gradient(135deg, #0a0b1e 0%, #1a1b3a 100%); 
            color: #fff; 
            padding: 20px;
        }
        .container { max-width: 800px; margin: 0 auto; }
        .box { 
            background: rgba(255,255,255,0.05); 
            padding: 20px; 
            border-radius: 12px; 
            margin: 15px 0;
            border: 1px solid rgba(255,255,255,0.1);
        }
        .success { color: #10b981; font-weight: 600; }
        .error { color: #ef4444; font-weight: 600; }
        .info { color: #595cf3; font-weight: 600; }
        pre { background: rgba(0,0,0,0.3); padding: 15px; border-radius: 8px; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 10px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        td:first-child { font-weight: 600; color: #595cf3; }
    </style>
</head>
<body>
<div class='container'>
    <h1 style='color: #595cf3; text-align: center;'>🔍 Test Koneksi Supabase</h1>
    <p style='text-align: center; color: rgba(255,255,255,0.7);'>Project Ref: <strong>niifycyypvhaossecvdk</strong></p>
";

// Test 1: Connection
echo "<div class='box'>";
echo "<h2>1. Koneksi Database</h2>";

try {
    require_once 'config/database.php';
    
    echo "<table>";
    echo "<tr><td>Status</td><td class='success'>✓ Terhubung</td></tr>";
    echo "<tr><td>Host</td><td>db.niifycyypvhaossecvdk.supabase.co</td></tr>";
    echo "<tr><td>Database</td><td>postgres</td></tr>";
    echo "<tr><td>User</td><td>postgres</td></tr>";
    echo "</table>";
    
} catch (Exception $e) {
    echo "<p class='error'>✗ Gagal: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
    echo "</body></html>";
    exit;
}

echo "</div>";

// Test 2: PostgreSQL Version
echo "<div class='box'>";
echo "<h2>2. Informasi Database</h2>";

try {
    $result = $conn->query("SELECT version()")->fetch_assoc();
    echo "<p><strong>PostgreSQL Version:</strong> " . htmlspecialchars($result['version']) . "</p>";
    
    $result = $conn->query("SELECT current_database()")->fetch_assoc();
    echo "<p><strong>Database:</strong> " . htmlspecialchars($result['current_database']) . "</p>";
    
    $result = $conn->query("SELECT current_user")->fetch_assoc();
    echo "<p><strong>User:</strong> " . htmlspecialchars($result['current_user']) . "</p>";
    
} catch (Exception $e) {
    echo "<p class='error'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "</div>";

// Test 3: Tables
echo "<div class='box'>";
echo "<h2>3. Tabel dalam Database</h2>";

try {
    $result = $conn->query("SELECT tablename FROM pg_tables WHERE schemaname = 'public' ORDER BY tablename");
    $tables = [];
    while ($row = $result->fetch_assoc()) {
        $tables[] = $row['tablename'];
    }
    
    if (count($tables) > 0) {
        echo "<p class='success'>✓ Ditemukan " . count($tables) . " tabel</p>";
        echo "<ul>";
        foreach ($tables as $table) {
            echo "<li style='padding: 5px 0;'>" . htmlspecialchars($table) . "</li>";
        }
        echo "</ul>";
    } else {
        echo "<p class='info'>ℹ️ Belum ada tabel. Silakan jalankan setup_database.php</p>";
    }
    
} catch (Exception $e) {
    echo "<p class='error'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "</div>";

// Test 4: Performance
echo "<div class='box'>";
echo "<h2>4. Test Performa</h2>";

$times = [];
for ($i = 0; $i < 5; $i++) {
    $start = microtime(true);
    $conn->query("SELECT 1");
    $end = microtime(true);
    $times[] = ($end - $start) * 1000;
}

$avg = array_sum($times) / count($times);
$min = min($times);
$max = max($times);

echo "<table>";
echo "<tr><td>Average</td><td>" . number_format($avg, 2) . " ms</td></tr>";
echo "<tr><td>Min</td><td>" . number_format($min, 2) . " ms</td></tr>";
echo "<tr><td>Max</td><td>" . number_format($max, 2) . " ms</td></tr>";
echo "</table>";

if ($avg < 200) {
    echo "<p class='success' style='margin-top: 10px;'>✓ Performa bagus!</p>";
} elseif ($avg < 500) {
    echo "<p class='info' style='margin-top: 10px;'>ℹ️ Performa cukup</p>";
} else {
    echo "<p class='error' style='margin-top: 10px;'>⚠️ Performa lambat. Enable connection pooling di Supabase.</p>";
}

echo "</div>";

// Action buttons
echo "<div class='box' style='text-align: center;'>";
echo "<a href='setup_database.php' class='btn' style='display: inline-block; padding: 12px 30px; background: linear-gradient(135deg, #595cf3 0%, #4a4dcf 100%); color: white; text-decoration: none; border-radius: 8px; margin: 5px;'>🗄️ Setup Database</a>";
echo "<a href='login.php' class='btn' style='display: inline-block; padding: 12px 30px; background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; text-decoration: none; border-radius: 8px; margin: 5px;'>🔐 Login</a>";
echo "<a href='index.php' class='btn' style='display: inline-block; padding: 12px 30px; background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%); color: white; text-decoration: none; border-radius: 8px; margin: 5px;'>📊 Dashboard</a>";
echo "</div>";

echo "</div>";
echo "</body></html>";
?>
