<?php
/**
 * Setup Database PostgreSQL - AyoCuti
 * File ini akan membuat semua tabel yang diperlukan
 * 
 * CARA MENGGUNAKAN:
 * 1. Akses via browser: http://localhost/ayocuti_oldchat/setup_database.php
 * 2. Atau copy isi file database/schema_postgresql.sql ke Supabase SQL Editor
 */

require_once 'config/database.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Database - AyoCuti</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #0a0b1e 0%, #1a1b3a 100%);
            color: #fff;
            padding: 20px;
            min-height: 100vh;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
        }
        h1 {
            text-align: center;
            color: #595cf3;
            margin-bottom: 30px;
            font-size: 2em;
        }
        .box {
            background: rgba(255,255,255,0.05);
            padding: 25px;
            border-radius: 12px;
            margin: 20px 0;
            border: 1px solid rgba(255,255,255,0.1);
        }
        .success { color: #10b981; font-weight: 600; }
        .error { color: #ef4444; font-weight: 600; }
        .info { color: #595cf3; font-weight: 600; }
        .warning { color: #f59e0b; font-weight: 600; }
        .step {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 12px 0;
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }
        .step:last-child { border-bottom: none; }
        .step-icon {
            font-size: 1.5em;
            min-width: 30px;
        }
        .step-text { flex: 1; }
        .step-status { font-weight: 600; }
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
        .credential-box {
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid rgba(16, 185, 129, 0.3);
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
        }
    </style>
</head>
<body>
<div class="container">
    <h1>🚀 Setup Database AyoCuti</h1>
    
    <?php
    $success = 0;
    $error = 0;
    $skipped = 0;
    
    // Define all tables to create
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
        )",
        
        'cuti_approvals' => "CREATE TABLE IF NOT EXISTS cuti_approvals (
            id SERIAL PRIMARY KEY,
            cuti_id INTEGER NOT NULL REFERENCES cuti(id) ON DELETE CASCADE,
            approver_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
            approver_level INTEGER DEFAULT 1,
            approver_type VARCHAR(50) DEFAULT 'supervisor',
            status VARCHAR(20) DEFAULT 'pending',
            notes TEXT,
            approved_at TIMESTAMP,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )"
    ];
    
    echo "<div class='box'>";
    echo "<h2 style='margin-top: 0;'>📋 Membuat Tabel Database (ayocuti)</h2>";
    
    foreach ($tables as $tableName => $sql) {
        try {
            $conn->exec($sql);
            echo "<div class='step'>";
            echo "<span class='step-icon'>✅</span>";
            echo "<span class='step-text'>Tabel <strong>{$tableName}</strong></span>";
            echo "<span class='step-status success'>Berhasil dibuat</span>";
            echo "</div>";
            $success++;
        } catch (Exception $e) {
            echo "<div class='step'>";
            echo "<span class='step-icon'>⚠️</span>";
            echo "<span class='step-text'>Tabel <strong>{$tableName}</strong></span>";
            echo "<span class='step-status warning'>Sudah ada / Error: " . htmlspecialchars($e->getMessage()) . "</span>";
            echo "</div>";
            $skipped++;
        }
    }
    
    echo "</div>";
    
    // Create indexes
    echo "<div class='box'>";
    echo "<h2 style='margin-top: 0;'>📊 Membuat Indexes</h2>";
    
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
            echo "<span class='step-text'>Index #" . ($i + 1) . "</span>";
            echo "<span class='step-status success'>Berhasil</span>";
            echo "</div>";
            $success++;
        } catch (Exception $e) {
            echo "<div class='step'>";
            echo "<span class='step-icon'>⚠️</span>";
            echo "<span class='step-text'>Index #" . ($i + 1) . "</span>";
            echo "<span class='step-status warning'>" . htmlspecialchars($e->getMessage()) . "</span>";
            echo "</div>";
            $skipped++;
        }
    }
    
    echo "</div>";
    
    // Insert default data
    echo "<div class='box'>";
    echo "<h2 style='margin-top: 0;'>🌱 Menambahkan Data Awal</h2>";
    
    // Check if admin user exists
    try {
        $check = $conn->query("SELECT COUNT(*) as count FROM users WHERE username = 'admin'")->fetch_assoc();
        if ($check['count'] == 0) {
            $conn->exec("INSERT INTO users (name, username, password, role, nik, department, jabatan, join_date, phone, address) 
                VALUES ('Administrator', 'admin', 'admin123', 'admin', 'EMP00001', 'Human Resources', 'HR Manager', CURRENT_DATE - INTERVAL '365 days', '081234567890', 'Jakarta')");
            echo "<div class='step'>";
            echo "<span class='step-icon'>✅</span>";
            echo "<span class='step-text'>User <strong>admin</strong></span>";
            echo "<span class='step-status success'>Berhasil dibuat</span>";
            echo "</div>";
        } else {
            echo "<div class='step'>";
            echo "<span class='step-icon'>ℹ️</span>";
            echo "<span class='step-text'>User <strong>admin</strong></span>";
            echo "<span class='step-status info'>Sudah ada</span>";
            echo "</div>";
        }
    } catch (Exception $e) {
        echo "<div class='step'>";
        echo "<span class='step-icon'>⚠️</span>";
        echo "<span class='step-text'>User <strong>admin</strong></span>";
        echo "<span class='step-status error'>Error: " . htmlspecialchars($e->getMessage()) . "</span>";
        echo "</div>";
    }
    
    // Check if atasan user exists
    try {
        $check = $conn->query("SELECT COUNT(*) as count FROM users WHERE username = 'atasan'")->fetch_assoc();
        if ($check['count'] == 0) {
            $conn->exec("INSERT INTO users (name, username, password, role, nik, department, jabatan, join_date, phone, address) 
                VALUES ('Supervisor', 'atasan', 'atasan123', 'atasan', 'EMP00002', 'Operations', 'Operations Supervisor', CURRENT_DATE - INTERVAL '300 days', '081234567891', 'Bandung')");
            echo "<div class='step'>";
            echo "<span class='step-icon'>✅</span>";
            echo "<span class='step-text'>User <strong>atasan</strong></span>";
            echo "<span class='step-status success'>Berhasil dibuat</span>";
            echo "</div>";
        } else {
            echo "<div class='step'>";
            echo "<span class='step-icon'>ℹ️</span>";
            echo "<span class='step-text'>User <strong>atasan</strong></span>";
            echo "<span class='step-status info'>Sudah ada</span>";
            echo "</div>";
        }
    } catch (Exception $e) {
        echo "<div class='step'>";
        echo "<span class='step-icon'>⚠️</span>";
        echo "<span class='step-text'>User <strong>atasan</strong></span>";
        echo "<span class='step-status error'>Error: " . htmlspecialchars($e->getMessage()) . "</span>";
        echo "</div>";
    }
    
    // Check if company settings exist
    try {
        $check = $conn->query("SELECT COUNT(*) as count FROM company_settings")->fetch_assoc();
        if ($check['count'] == 0) {
            $conn->exec("INSERT INTO company_settings (company_name, company_address, company_phone, company_email, header_left, header_right, footer_text) 
                VALUES ('PT. CUTIKU INDONESIA', 'Jl. Jendral Sudirman No. 123, Jakarta Pusat, DKI Jakarta 10220', '(021) 5555-8888', 'hrd@cutiku.co.id', 'Human Resources Department', 'Formulir ini wajib diisi dengan lengkap dan ditandatangani', 'Formulir ini adalah dokumen resmi perusahaan - Wajib disimpan dengan baik')");
            echo "<div class='step'>";
            echo "<span class='step-icon'>✅</span>";
            echo "<span class='step-text'>Company Settings</span>";
            echo "<span class='step-status success'>Berhasil dibuat</span>";
            echo "</div>";
        } else {
            echo "<div class='step'>";
            echo "<span class='step-icon'>ℹ️</span>";
            echo "<span class='step-text'>Company Settings</span>";
            echo "<span class='step-status info'>Sudah ada</span>";
            echo "</div>";
        }
    } catch (Exception $e) {
        echo "<div class='step'>";
        echo "<span class='step-icon'>⚠️</span>";
        echo "<span class='step-text'>Company Settings</span>";
        echo "<span class='step-status error'>Error: " . htmlspecialchars($e->getMessage()) . "</span>";
        echo "</div>";
    }
    
    echo "</div>";
    
    // Summary
    echo "<div class='box'>";
    echo "<h2 style='margin-top: 0;'>📊 Ringkasan</h2>";
    echo "<div class='stats'>";
    echo "<div class='stat-card'>";
    echo "<div class='stat-number' style='color: #10b981;'>{$success}</div>";
    echo "<div class='stat-label'>Berhasil</div>";
    echo "</div>";
    echo "<div class='stat-card'>";
    echo "<div class='stat-number' style='color: #f59e0b;'>{$skipped}</div>";
    echo "<div class='stat-label'>Sudah Ada</div>";
    echo "</div>";
    echo "<div class='stat-card'>";
    echo "<div class='stat-number' style='color: #ef4444;'>{$error}</div>";
    echo "<div class='stat-label'>Error</div>";
    echo "</div>";
    echo "</div>";
    
    if ($error == 0) {
        echo "<p class='success' style='font-size: 1.3em; margin-top: 20px;'>🎉 Setup database berhasil!</p>";
    } else {
        echo "<p class='warning' style='font-size: 1.3em; margin-top: 20px;'>⚠️ Setup selesai dengan beberapa error.</p>";
    }
    echo "</div>";
    
    // Default credentials
    echo "<div class='box'>";
    echo "<h2 style='margin-top: 0;'>🔐 Default Login Credentials</h2>";
    echo "<div class='credential-box'>";
    echo "<h3 class='success'>✅ Admin User</h3>";
    echo "<pre>Username: <strong>admin</strong>
Password: <strong>admin123</strong></pre>";
    echo "</div>";
    echo "<div class='credential-box'>";
    echo "<h3 class='success'>✅ Supervisor User</h3>";
    echo "<pre>Username: <strong>atasan</strong>
Password: <strong>atasan123</strong></pre>";
    echo "</div>";
    echo "<p class='warning'>⚠️ <strong>PENTING:</strong> Segera ubah password default setelah login pertama kali!</p>";
    echo "</div>";
    
    // Action buttons
    echo "<div class='box' style='text-align: center;'>";
    echo "<h3 style='margin-bottom: 15px;'>🎯 Langkah Selanjutnya</h3>";
    echo "<a href='login.php' class='btn'>🔐 Login Sekarang</a>";
    echo "<a href='index.php' class='btn btn-secondary'>📊 Dashboard</a>";
    echo "<a href='test_connection.php' class='btn btn-secondary'>🔍 Test Koneksi</a>";
    echo "</div>";
    ?>
</div>
</body>
</html>
