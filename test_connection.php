<?php
/**
 * Database Connection Test Script
 * Access this file to test PostgreSQL connection
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html>
<html>
<head>
    <title>Database Connection Test</title>
    <style>
        body { 
            font-family: 'Segoe UI', sans-serif; 
            background: #0a0b1e; 
            color: #fff; 
            padding: 20px;
            max-width: 800px;
            margin: 0 auto;
        }
        .box { 
            background: rgba(255,255,255,0.05); 
            padding: 20px; 
            border-radius: 12px; 
            margin: 15px 0;
            border: 1px solid rgba(255,255,255,0.1);
        }
        .success { color: #10b981; }
        .error { color: #ef4444; }
        .info { color: #595cf3; }
        pre { background: rgba(0,0,0,0.3); padding: 15px; border-radius: 8px; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        td { padding: 8px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        td:first-child { font-weight: 600; color: #595cf3; }
    </style>
</head>
<body>
<h1>🔍 PostgreSQL Connection Test</h1>
";

// Test 1: Check PDO extension
echo "<div class='box'>";
echo "<h2>1. PHP PDO Extension</h2>";
if (extension_loaded('pdo')) {
    echo "<p class='success'>✓ PDO extension is loaded</p>";
} else {
    echo "<p class='error'>✗ PDO extension is NOT loaded</p>";
    echo "<p class='info'>Enable PDO in php.ini (extension=pdo_pgsql)</p>";
}
echo "</div>";

// Test 2: Check PostgreSQL PDO driver
echo "<div class='box'>";
echo "<h2>2. PostgreSQL PDO Driver</h2>";
if (in_array('pgsql', PDO::getAvailableDrivers())) {
    echo "<p class='success'>✓ PostgreSQL PDO driver is available</p>";
} else {
    echo "<p class='error'>✗ PostgreSQL PDO driver is NOT available</p>";
    echo "<p class='info'>Enable PostgreSQL driver in php.ini (extension=pdo_pgsql)</p>";
}
echo "</div>";

// Test 3: Connection attempt
echo "<div class='box'>";
echo "<h2>3. Connection Test</h2>";

$supabase_host = "db.niifycyypvhaossecvdk.supabase.co";
$supabase_port = "5432";
$supabase_db   = "postgres";
$supabase_user = "postgres";
$supabase_pass = "29Agustus1998";
$ssl_mode = "require";

echo "<table>";
echo "<tr><td>Host</td><td>{$supabase_host}</td></tr>";
echo "<tr><td>Port</td><td>{$supabase_port}</td></tr>";
echo "<tr><td>Database</td><td>{$supabase_db}</td></tr>";
echo "<tr><td>User</td><td>{$supabase_user}</td></tr>";
echo "<tr><td>SSL Mode</td><td>{$ssl_mode}</td></tr>";
echo "</table>";

// Try different SSL modes
$ssl_modes_to_try = ['require', 'verify-full', 'verify-ca', 'prefer', 'disable'];

foreach ($ssl_modes_to_try as $mode) {
    echo "<h3>Testing SSL mode: <strong>{$mode}</strong></h3>";
    
    try {
        $dsn = "pgsql:host={$supabase_host};port={$supabase_port};dbname={$supabase_db};sslmode={$mode}";
        echo "<pre>DSN: " . htmlspecialchars($dsn) . "</pre>";
        
        $pdo = new PDO($dsn, $supabase_user, $supabase_pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
            PDO::ATTR_TIMEOUT => 10,
        ]);
        
        echo "<p class='success'>✓ Connection successful with sslmode={$mode}!</p>";
        
        // Test query
        $result = $pdo->query("SELECT version()")->fetch();
        echo "<p class='info'>PostgreSQL Version: " . htmlspecialchars($result['version']) . "</p>";
        
        // Test current database
        $result = $pdo->query("SELECT current_database()")->fetch();
        echo "<p class='info'>Current Database: " . htmlspecialchars($result['current_database']) . "</p>";
        
        // Test current user
        $result = $pdo->query("SELECT current_user")->fetch();
        echo "<p class='info'>Current User: " . htmlspecialchars($result['current_user']) . "</p>";
        
        // Test tables
        $result = $pdo->query("SELECT tablename FROM pg_tables WHERE schemaname = 'public' ORDER BY tablename")->fetchAll();
        echo "<h3>Tables in database:</h3>";
        if (count($result) > 0) {
            echo "<ul>";
            foreach ($result as $table) {
                echo "<li class='success'>" . htmlspecialchars($table['tablename']) . "</li>";
            }
            echo "</ul>";
        } else {
            echo "<p class='info'>No tables found. Run migration to create tables.</p>";
        }
        
        echo "<p class='success' style='margin-top: 20px; font-size: 1.2em;'>🎉 Connection test PASSED!</p>";
        echo "<a href='index.php' class='button' style='display: inline-block; padding: 10px 20px; background: #595cf3; color: white; text-decoration: none; border-radius: 8px; margin-top: 10px;'>Go to Dashboard</a>";
        break;
        
    } catch (PDOException $e) {
        echo "<p class='error'>✗ Connection failed: " . htmlspecialchars($e->getMessage()) . "</p>";
        
        // Additional debug info
        $errorInfo = $e->errorInfo ?? [];
        if (!empty($errorInfo)) {
            echo "<pre>Error Info: " . print_r($errorInfo, true) . "</pre>";
        }
    }
}

echo "</div>";

// Test 4: Network connectivity
echo "<div class='box'>";
echo "<h2>4. Network Test</h2>";
$fp = @fsockopen($supabase_host, $supabase_port, $errno, $errstr, 5);
if ($fp) {
    echo "<p class='success'>✓ Network connection to {$supabase_host}:{$supabase_port} successful</p>";
    fclose($fp);
} else {
    echo "<p class='error'>✗ Cannot connect to {$supabase_host}:{$supabase_port}</p>";
    echo "<p>Error: {$errstr} ({$errno})</p>";
    echo "<p class='info'>Check your internet connection and firewall settings.</p>";
}
echo "</div>";

echo "</body></html>";
?>
