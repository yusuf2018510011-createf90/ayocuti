<?php
/**
 * Performance Benchmark - AyoCuti
 * Test database and application performance
 */

require_once 'config/database.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Performance Benchmark - AyoCuti</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #0a0b1e 0%, #1a1b3a 100%);
            color: #fff;
            padding: 20px;
        }
        .container { max-width: 1000px; margin: 0 auto; }
        h1 { color: #595cf3; margin-bottom: 30px; text-align: center; }
        .box {
            background: rgba(255,255,255,0.05);
            padding: 20px;
            border-radius: 12px;
            margin: 15px 0;
            border: 1px solid rgba(255,255,255,0.1);
        }
        .metric {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            background: rgba(89, 92, 243, 0.1);
            border-radius: 8px;
            margin: 10px 0;
        }
        .metric-name { font-weight: 600; }
        .metric-value { 
            font-size: 1.5em; 
            font-weight: bold;
            color: #10b981;
        }
        .metric-value.slow { color: #ef4444; }
        .metric-value.warning { color: #f59e0b; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid rgba(255,255,255,0.1); }
        th { color: #595cf3; font-weight: 600; }
        .success { color: #10b981; }
        .error { color: #ef4444; }
        .info { color: #595cf3; }
        pre { background: rgba(0,0,0,0.3); padding: 15px; border-radius: 8px; overflow-x: auto; }
    </style>
</head>
<body>
<div class="container">
    <h1>⚡ Performance Benchmark</h1>
    
    <?php
    $results = [];
    
    // Test 1: Database Connection Time
    echo "<div class='box'>";
    echo "<h2>1. Database Connection</h2>";
    
    $start = microtime(true);
    $conn = null;
    require_once 'config/database.php';
    $end = microtime(true);
    
    $connectionTime = ($end - $start) * 1000;
    $results['connection_time'] = $connectionTime;
    
    echo "<div class='metric'>";
    echo "<span class='metric-name'>Connection Time</span>";
    echo "<span class='metric-value " . ($connectionTime > 1000 ? 'slow' : '') . "'>";
    echo number_format($connectionTime, 2) . " ms";
    echo "</span>";
    echo "</div>";
    
    if ($connectionTime > 2000) {
        echo "<p class='warning'>⚠️ Koneksi lambat (>2 detik). Kemungkinan penyebab:</p>";
        echo "<ul style='margin-left: 20px; margin-top: 10px;'>";
        echo "<li>Jarak server Supabase terlalu jauh</li>";
        echo "<li>Koneksi internet lambat</li>";
        echo "<li>SSL verification memakan waktu</li>";
        echo "</ul>";
    }
    echo "</div>";
    
    // Test 2: Simple Query
    echo "<div class='box'>";
    echo "<h2>2. Simple Query Performance</h2>";
    
    $queries = [
        'SELECT version()' => 'PostgreSQL Version',
        'SELECT COUNT(*) FROM users' => 'Count Users',
        'SELECT COUNT(*) FROM cuti' => 'Count Cuti',
        'SELECT COUNT(*) FROM chat_messages' => 'Count Messages',
    ];
    
    foreach ($queries as $sql => $name) {
        $start = microtime(true);
        try {
            $result = $conn->query($sql);
            $row = $result->fetch_assoc();
            $value = reset($row);
        } catch (Exception $e) {
            $value = 'Error: ' . $e->getMessage();
        }
        $end = microtime(true);
        $queryTime = ($end - $start) * 1000;
        
        echo "<div class='metric'>";
        echo "<span class='metric-name'>{$name}</span>";
        echo "<span class='metric-value " . ($queryTime > 500 ? 'slow' : '') . "'>";
        echo number_format($queryTime, 2) . " ms";
        echo "</span>";
        echo "</div>";
    }
    echo "</div>";
    
    // Test 3: Prepared Statement
    echo "<div class='box'>";
    echo "<h2>3. Prepared Statement Performance</h2>";
    
    $start = microtime(true);
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param("i", $param);
    for ($i = 0; $i < 10; $i++) {
        $param = 1;
        $stmt->execute();
        $stmt->get_result()->fetch_assoc();
    }
    $end = microtime(true);
    $preparedTime = (($end - $start) / 10) * 1000;
    
    echo "<div class='metric'>";
    echo "<span class='metric-name'>Prepared Statement (avg)</span>";
    echo "<span class='metric-value " . ($preparedTime > 200 ? 'slow' : '') . "'>";
    echo number_format($preparedTime, 2) . " ms";
    echo "</span>";
    echo "</div>";
    echo "</div>";
    
    // Test 4: SQL Conversion Cache
    echo "<div class='box'>";
    echo "<h2>4. SQL Conversion Performance</h2>";
    
    $testSql = "SELECT * FROM users WHERE YEAR(created_at) = 2024 AND MONTH(created_at) = 1";
    
    // First conversion (no cache)
    $start = microtime(true);
    convert_mysql_to_pg($testSql);
    $end = microtime(true);
    $firstConversion = ($end - $start) * 1000;
    
    // Second conversion (cached)
    $start = microtime(true);
    convert_mysql_to_pg($testSql);
    $end = microtime(true);
    $cachedConversion = ($end - $start) * 1000;
    
    echo "<div class='metric'>";
    echo "<span class='metric-name'>First Conversion</span>";
    echo "<span class='metric-value'>" . number_format($firstConversion, 2) . " ms</span>";
    echo "</div>";
    
    echo "<div class='metric'>";
    echo "<span class='metric-name'>Cached Conversion</span>";
    echo "<span class='metric-value'>" . number_format($cachedConversion, 2) . " ms</span>";
    echo "</div>";
    
    echo "<p class='success'>✓ SQL Cache working: " . ($cachedConversion < $firstConversion ? 'YES' : 'NO') . "</p>";
    echo "</div>";
    
    // Test 5: Network Latency
    echo "<div class='box'>";
    echo "<h2>5. Network Latency Test</h2>";
    
    $latencies = [];
    for ($i = 0; $i < 5; $i++) {
        $start = microtime(true);
        $conn->query("SELECT 1");
        $end = microtime(true);
        $latencies[] = ($end - $start) * 1000;
    }
    
    $avgLatency = array_sum($latencies) / count($latencies);
    $minLatency = min($latencies);
    $maxLatency = max($latencies);
    
    echo "<div class='metric'>";
    echo "<span class='metric-name'>Average Latency</span>";
    echo "<span class='metric-value " . ($avgLatency > 500 ? 'slow' : '') . "'>";
    echo number_format($avgLatency, 2) . " ms";
    echo "</span>";
    echo "</div>";
    
    echo "<div class='metric'>";
    echo "<span class='metric-name'>Min Latency</span>";
    echo "<span class='metric-value'>" . number_format($minLatency, 2) . " ms</span>";
    echo "</div>";
    
    echo "<div class='metric'>";
    echo "<span class='metric-name'>Max Latency</span>";
    echo "<span class='metric-value'>" . number_format($maxLatency, 2) . " ms</span>";
    echo "</div>";
    
    if ($avgLatency > 300) {
        echo "<p class='warning'>⚠️ Latency tinggi. Supabase server mungkin jauh dari lokasi Anda.</p>";
    }
    echo "</div>";
    
    // Summary
    echo "<div class='box'>";
    echo "<h2>📊 Performance Summary</h2>";
    
    $overallScore = 100;
    
    if ($results['connection_time'] > 2000) $overallScore -= 30;
    elseif ($results['connection_time'] > 1000) $overallScore -= 15;
    
    if ($avgLatency > 500) $overallScore -= 30;
    elseif ($avgLatency > 300) $overallScore -= 15;
    
    $scoreColor = $overallScore >= 80 ? '#10b981' : ($overallScore >= 60 ? '#f59e0b' : '#ef4444');
    
    echo "<div class='metric' style='background: rgba(" . ($overallScore >= 80 ? '16, 185, 129' : ($overallScore >= 60 ? '245, 158, 11' : '239, 68, 68')) . ", 0.2);'>";
    echo "<span class='metric-name'>Overall Performance Score</span>";
    echo "<span class='metric-value' style='color: {$scoreColor}'>{$overallScore}/100</span>";
    echo "</div>";
    
    echo "<h3 style='margin-top: 20px;'>💡 Recommendations:</h3>";
    echo "<ul style='margin-left: 20px; margin-top: 10px;'>";
    
    if ($results['connection_time'] > 1000) {
        echo "<li>Enable persistent connections (already enabled in config)</li>";
    }
    
    if ($avgLatency > 300) {
        echo "<li>Consider using Supabase region closer to your location (Singapore/Tokyo for Indonesia)</li>";
        echo "<li>Enable connection pooling in Supabase dashboard</li>";
    }
    
    echo "<li>Use query caching for frequently accessed data</li>";
    echo "<li>Add database indexes for faster queries</li>";
    echo "<li>Consider using a CDN for static assets</li>";
    echo "</ul>";
    echo "</div>";
    
    // Action buttons
    echo "<div class='box' style='text-align: center;'>";
    echo "<a href='index.php' class='btn' style='display: inline-block; padding: 12px 30px; background: linear-gradient(135deg, #595cf3 0%, #4a4dcf 100%); color: white; text-decoration: none; border-radius: 8px; margin: 5px;'>📊 Dashboard</a>";
    echo "<a href='setup_database.php' class='btn' style='display: inline-block; padding: 12px 30px; background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%); color: white; text-decoration: none; border-radius: 8px; margin: 5px;'>🗄️ Setup Database</a>";
    echo "</div>";
    ?>
</div>

<style>
.btn { transition: all 0.3s ease; }
.btn:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(89, 92, 243, 0.4); }
</style>
</body>
</html>
