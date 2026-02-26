<?php
/**
 * Supabase Database Migration Tool
 * Import schema and data to Supabase PostgreSQL
 * 
 * Usage: Access via browser http://localhost/ayocuti_oldchat/migrate_to_supabase.php
 */

session_start();
require_once 'config/database.php';

// Increase execution time
set_time_limit(300);
ini_set('memory_limit', '256M');

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supabase Migration - AyoCuti</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #0a0b1e 0%, #1a1b3a 100%);
            color: #fff;
            padding: 20px;
            min-height: 100vh;
        }
        .container { max-width: 1000px; margin: 0 auto; }
        h1 {
            color: #595cf3;
            text-align: center;
            margin-bottom: 30px;
            font-size: 2.5em;
        }
        .box {
            background: rgba(255,255,255,0.05);
            padding: 25px;
            border-radius: 12px;
            margin: 20px 0;
            border: 1px solid rgba(255,255,255,0.1);
        }
        .box h2 {
            color: #595cf3;
            margin-bottom: 15px;
            font-size: 1.5em;
        }
        .success { color: #10b981; font-weight: 600; }
        .error { color: #ef4444; font-weight: 600; }
        .info { color: #3b82f6; font-weight: 600; }
        .warning { color: #f59e0b; font-weight: 600; }
        
        .step {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 12px;
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }
        .step:last-child { border-bottom: none; }
        .step-icon {
            font-size: 1.5em;
            min-width: 30px;
        }
        .step-content { flex: 1; }
        .step-status { font-weight: 600; min-width: 100px; }
        
        .btn {
            display: inline-block;
            padding: 12px 30px;
            background: linear-gradient(135deg, #595cf3 0%, #4a4dcf 100%);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            margin: 10px 5px;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(89, 92, 243, 0.4);
        }
        .btn-secondary {
            background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%);
        }
        .btn-danger {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        }
        
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }
        .stat-card {
            background: rgba(89, 92, 243, 0.1);
            border: 1px solid rgba(89, 92, 243, 0.3);
            border-radius: 8px;
            padding: 15px;
            text-align: center;
        }
        .stat-number {
            font-size: 2em;
            font-weight: bold;
            color: #595cf3;
        }
        .stat-label {
            color: rgba(255,255,255,0.7);
            font-size: 0.85em;
            margin-top: 5px;
        }
        
        pre {
            background: rgba(0,0,0,0.3);
            padding: 15px;
            border-radius: 8px;
            overflow-x: auto;
            font-size: 0.85em;
        }
        
        .progress-bar {
            width: 100%;
            height: 20px;
            background: rgba(255,255,255,0.1);
            border-radius: 10px;
            overflow: hidden;
            margin: 15px 0;
        }
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #595cf3 0%, #10b981 100%);
            transition: width 0.3s ease;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0;
        }
        th, td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        th {
            background: rgba(89, 92, 243, 0.2);
            color: #595cf3;
        }
    </style>
</head>
<body>
<div class="container">
    <h1>🚀 Supabase Database Migration</h1>
    
    <?php
    $success = 0;
    $error = 0;
    $skipped = 0;
    $totalSteps = 0;
    $completedSteps = 0;
    
    // Check if schema file exists
    $schemaFile = __DIR__ . '/database/schema_postgresql.sql';
    $dataFile = __DIR__ . '/database/data.sql';
    
    echo "<div class='box'>";
    echo "<h2>📋 Migration Information</h2>";
    echo "<p><strong>Database Host:</strong> " . htmlspecialchars($GLOBALS['supabase_host'] ?? 'db.niifycyypvhaossecvdk.supabase.co') . "</p>";
    echo "<p><strong>Database Name:</strong> postgres</p>";
    echo "<p><strong>Schema File:</strong> " . (file_exists($schemaFile) ? '<span class="success">✓ Found</span>' : '<span class="error">✗ Not Found</span>') . "</p>";
    echo "<p><strong>Data File:</strong> " . (file_exists($dataFile) ? '<span class="success">✓ Found</span>' : '<span class="warning">⚠ Not Found (will use sample data)</span>') . "</p>";
    echo "</div>";
    
    // Step 1: Check connection
    echo "<div class='box'>";
    echo "<h2>1. Database Connection Test</h2>";
    
    try {
        $result = $conn->query("SELECT version()");
        $row = $result->fetch_assoc();
        echo "<p class='success'>✓ Connected to Supabase PostgreSQL</p>";
        echo "<pre>" . htmlspecialchars($row['version']) . "</pre>";
        $success++;
    } catch (Exception $e) {
        echo "<p class='error'>✗ Connection failed: " . htmlspecialchars($e->getMessage()) . "</p>";
        $error++;
        echo "</div>";
        echo "<p><a href='index.php' class='btn'>← Back to Dashboard</a></p>";
        echo "</div>";
        exit;
    }
    echo "</div>";
    
    // Step 2: Create tables
    echo "<div class='box'>";
    echo "<h2>2. Creating Database Tables</h2>";
    
    $tables = [
        'users' => "CREATE TABLE IF NOT EXISTS users (
            id SERIAL PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            username VARCHAR(50) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            role VARCHAR(20) DEFAULT 'member',
            nik VARCHAR(20),
            department VARCHAR(100),
            jabatan VARCHAR(100),
            join_date DATE,
            phone VARCHAR(20),
            address TEXT,
            profile_photo VARCHAR(255) DEFAULT 'uploads/profile/default.png',
            user_signature TEXT,
            last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        
        'cuti' => "CREATE TABLE IF NOT EXISTS cuti (
            id SERIAL PRIMARY KEY,
            user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
            tanggal DATE NOT NULL,
            tanggal_selesai DATE NOT NULL,
            jenis VARCHAR(50) NOT NULL,
            keterangan TEXT,
            debit INTEGER DEFAULT 0,
            kredit INTEGER DEFAULT 0,
            saldo INTEGER DEFAULT 0,
            status VARCHAR(20) DEFAULT 'pending',
            approved_by INTEGER REFERENCES users(id),
            employee_type VARCHAR(50) DEFAULT 'Tetap',
            work_location VARCHAR(100),
            supervisor_name VARCHAR(100),
            replacement_name VARCHAR(100),
            contact_during_leave VARCHAR(50),
            total_calendar_days INTEGER,
            total_working_days INTEGER,
            leave_category VARCHAR(50) DEFAULT 'cuti',
            notes TEXT,
            user_signature TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        
        'login_logs' => "CREATE TABLE IF NOT EXISTS login_logs (
            id SERIAL PRIMARY KEY,
            user_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
            login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            ip_address VARCHAR(45),
            user_agent TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        
        'chat_messages' => "CREATE TABLE IF NOT EXISTS chat_messages (
            id SERIAL PRIMARY KEY,
            sender_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
            receiver_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
            message TEXT NOT NULL,
            is_read BOOLEAN DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        
        'holidays' => "CREATE TABLE IF NOT EXISTS holidays (
            id SERIAL PRIMARY KEY,
            holiday_date DATE UNIQUE NOT NULL,
            holiday_name VARCHAR(255) NOT NULL,
            name VARCHAR(255),
            keterangan TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        
        'company_settings' => "CREATE TABLE IF NOT EXISTS company_settings (
            id SERIAL PRIMARY KEY,
            company_name VARCHAR(200) NOT NULL DEFAULT 'PT. Cutiku Indonesia',
            company_address TEXT,
            company_phone VARCHAR(20),
            company_email VARCHAR(100),
            company_logo VARCHAR(255),
            header_left TEXT,
            header_right TEXT,
            footer_text TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )"
    ];
    
    foreach ($tables as $tableName => $sql) {
        try {
            $conn->exec($sql);
            echo "<div class='step'>";
            echo "<span class='step-icon'>✅</span>";
            echo "<span class='step-content'>Table <strong>$tableName</strong></span>";
            echo "<span class='step-status success'>Created</span>";
            echo "</div>";
            $success++;
            $completedSteps++;
        } catch (Exception $e) {
            echo "<div class='step'>";
            echo "<span class='step-icon'>⚠️</span>";
            echo "<span class='step-content'>Table <strong>$tableName</strong></span>";
            echo "<span class='step-status warning'>Exists/Error</span>";
            echo "</div>";
            $skipped++;
            $completedSteps++;
        }
    }
    
    echo "</div>";
    
    // Step 3: Create indexes
    echo "<div class='box'>";
    echo "<h2>3. Creating Indexes</h2>";
    
    $indexes = [
        "CREATE INDEX IF NOT EXISTS idx_users_username ON users(username)",
        "CREATE INDEX IF NOT EXISTS idx_users_nik ON users(nik)",
        "CREATE INDEX IF NOT EXISTS idx_users_department ON users(department)",
        "CREATE INDEX IF NOT EXISTS idx_users_role ON users(role)",
        "CREATE INDEX IF NOT EXISTS idx_users_last_activity ON users(last_activity)",
        "CREATE INDEX IF NOT EXISTS idx_cuti_user_id ON cuti(user_id)",
        "CREATE INDEX IF NOT EXISTS idx_cuti_status ON cuti(status)",
        "CREATE INDEX IF NOT EXISTS idx_cuti_tanggal ON cuti(tanggal)",
        "CREATE INDEX IF NOT EXISTS idx_cuti_tanggal_selesai ON cuti(tanggal_selesai)",
        "CREATE INDEX IF NOT EXISTS idx_chat_messages_sender ON chat_messages(sender_id)",
        "CREATE INDEX IF NOT EXISTS idx_chat_messages_receiver ON chat_messages(receiver_id)",
        "CREATE INDEX IF NOT EXISTS idx_chat_messages_is_read ON chat_messages(is_read)",
        "CREATE INDEX IF NOT EXISTS idx_holidays_date ON holidays(holiday_date)"
    ];
    
    foreach ($indexes as $i => $sql) {
        try {
            $conn->exec($sql);
            echo "<div class='step'>";
            echo "<span class='step-icon'>✅</span>";
            echo "<span class='step-content'>Index #" . ($i + 1) . "</span>";
            echo "<span class='step-status success'>Created</span>";
            echo "</div>";
            $success++;
        } catch (Exception $e) {
            echo "<div class='step'>";
            echo "<span class='step-icon'>⚠️</span>";
            echo "<span class='step-content'>Index #" . ($i + 1) . "</span>";
            echo "<span class='step-status warning'>Exists</span>";
            echo "</div>";
            $skipped++;
        }
    }
    
    echo "</div>";
    
    // Step 4: Insert sample data
    echo "<div class='box'>";
    echo "<h2>4. Inserting Sample Data</h2>";
    
    // Check if admin user exists
    try {
        $check = $conn->query("SELECT COUNT(*) as count FROM users WHERE username = 'admin'")->fetch_assoc();
        if ($check['count'] == 0) {
            $conn->exec("INSERT INTO users (name, username, password, role, nik, department, jabatan, join_date, phone, address) 
                VALUES ('Administrator', 'admin', 'admin123', 'admin', 'EMP00001', 'Human Resources', 'HR Manager', CURRENT_DATE - INTERVAL '365 days', '081234567890', 'Jakarta')");
            echo "<div class='step'>";
            echo "<span class='step-icon'>✅</span>";
            echo "<span class='step-content'>User <strong>admin</strong></span>";
            echo "<span class='step-status success'>Created</span>";
            echo "</div>";
            $success++;
        } else {
            echo "<div class='step'>";
            echo "<span class='step-icon'>ℹ️</span>";
            echo "<span class='step-content'>User <strong>admin</strong></span>";
            echo "<span class='step-status info'>Exists</span>";
            echo "</div>";
            $skipped++;
        }
    } catch (Exception $e) {
        echo "<div class='step'>";
        echo "<span class='step-icon'>⚠️</span>";
        echo "<span class='step-content'>User <strong>admin</strong></span>";
        echo "<span class='step-status error'>Error</span>";
        echo "</div>";
        $error++;
    }
    
    // Check if atasan user exists
    try {
        $check = $conn->query("SELECT COUNT(*) as count FROM users WHERE username = 'atasan'")->fetch_assoc();
        if ($check['count'] == 0) {
            $conn->exec("INSERT INTO users (name, username, password, role, nik, department, jabatan, join_date, phone, address) 
                VALUES ('Supervisor', 'atasan', 'atasan123', 'atasan', 'EMP00002', 'Operations', 'Operations Supervisor', CURRENT_DATE - INTERVAL '300 days', '081234567891', 'Bandung')");
            echo "<div class='step'>";
            echo "<span class='step-icon'>✅</span>";
            echo "<span class='step-content'>User <strong>atasan</strong></span>";
            echo "<span class='step-status success'>Created</span>";
            echo "</div>";
            $success++;
        } else {
            echo "<div class='step'>";
            echo "<span class='step-icon'>ℹ️</span>";
            echo "<span class='step-content'>User <strong>atasan</strong></span>";
            echo "<span class='step-status info'>Exists</span>";
            echo "</div>";
            $skipped++;
        }
    } catch (Exception $e) {
        echo "<div class='step'>";
        echo "<span class='step-icon'>⚠️</span>";
        echo "<span class='step-content'>User <strong>atasan</strong></span>";
        echo "<span class='step-status error'>Error</span>";
        echo "</div>";
        $error++;
    }
    
    // Check if company settings exist
    try {
        $check = $conn->query("SELECT COUNT(*) as count FROM company_settings")->fetch_assoc();
        if ($check['count'] == 0) {
            $conn->exec("INSERT INTO company_settings (company_name, company_address, company_phone, company_email, header_left, header_right, footer_text) 
                VALUES ('PT. CUTIKU INDONESIA', 'Jl. Jendral Sudirman No. 123, Jakarta Pusat, DKI Jakarta 10220', '(021) 5555-8888', 'hrd@cutiku.co.id', 'Human Resources Department', 'Formulir ini wajib diisi dengan lengkap dan ditandatangani', 'Formulir ini adalah dokumen resmi perusahaan - Wajib disimpan dengan baik')");
            echo "<div class='step'>";
            echo "<span class='step-icon'>✅</span>";
            echo "<span class='step-content'>Company Settings</span>";
            echo "<span class='step-status success'>Created</span>";
            echo "</div>";
            $success++;
        } else {
            echo "<div class='step'>";
            echo "<span class='step-icon'>ℹ️</span>";
            echo "<span class='step-content'>Company Settings</span>";
            echo "<span class='step-status info'>Exists</span>";
            echo "</div>";
            $skipped++;
        }
    } catch (Exception $e) {
        echo "<div class='step'>";
        echo "<span class='step-icon'>⚠️</span>";
        echo "<span class='step-content'>Company Settings</span>";
        echo "<span class='step-status error'>Error</span>";
        echo "</div>";
        $error++;
    }
    
    echo "</div>";
    
    // Step 5: Summary
    echo "<div class='box'>";
    echo "<h2>📊 Migration Summary</h2>";
    
    echo "<div class='stats'>";
    echo "<div class='stat-card'>";
    echo "<div class='stat-number' style='color: #10b981;'>$success</div>";
    echo "<div class='stat-label'>Successful</div>";
    echo "</div>";
    echo "<div class='stat-card'>";
    echo "<div class='stat-number' style='color: #f59e0b;'>$skipped</div>";
    echo "<div class='stat-label'>Skipped</div>";
    echo "</div>";
    echo "<div class='stat-card'>";
    echo "<div class='stat-number' style='color: #ef4444;'>$error</div>";
    echo "<div class='stat-label'>Errors</div>";
    echo "</div>";
    echo "</div>";
    
    if ($error == 0) {
        echo "<p class='success' style='font-size: 1.3em; margin-top: 20px;'>🎉 Migration completed successfully!</p>";
    } else {
        echo "<p class='warning' style='font-size: 1.3em; margin-top: 20px;'>⚠️ Migration completed with errors.</p>";
    }
    
    echo "<h3 style='margin-top: 20px;'>🔐 Default Login Credentials:</h3>";
    echo "<div style='background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.3); padding: 15px; border-radius: 8px; margin: 10px 0;'>";
    echo "<h4 class='success'>✅ Admin User</h4>";
    echo "<pre>Username: <strong>admin</strong>
Password: <strong>admin123</strong></pre>";
    echo "</div>";
    echo "<div style='background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.3); padding: 15px; border-radius: 8px; margin: 10px 0;'>";
    echo "<h4 class='success'>✅ Supervisor User</h4>";
    echo "<pre>Username: <strong>atasan</strong>
Password: <strong>atasan123</strong></pre>";
    echo "</div>";
    echo "<p class='warning'>⚠️ <strong>IMPORTANT:</strong> Change these default passwords immediately after first login!</p>";
    
    echo "</div>";
    
    // Action buttons
    echo "<div class='box' style='text-align: center;'>";
    echo "<h3 style='margin-bottom: 15px;'>🎯 Next Steps</h3>";
    echo "<a href='login.php' class='btn'>🔐 Login Now</a>";
    echo "<a href='index.php' class='btn btn-secondary'>📊 Dashboard</a>";
    echo "<a href='check_supabase_db.php' class='btn btn-secondary'>🔍 Check Database</a>";
    echo "</div>";
    ?>
</div>
</body>
</html>
