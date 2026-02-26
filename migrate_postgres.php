<?php
/**
 * PostgreSQL Database Migration Script
 * Run this file once to set up/update the PostgreSQL database schema
 * 
 * Usage: Access this file via browser: http://localhost/ayocuti_oldchat/migrate_postgres.php
 */
require_once 'config/database.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>PostgreSQL Migration - AyoCuti</title>
    <style>
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: linear-gradient(135deg, #0a0b1e 0%, #1a1b3a 100%); 
            color: #fff; 
            padding: 20px; 
            margin: 0;
            min-height: 100vh;
        }
        .container { max-width: 900px; margin: 0 auto; }
        h1 { 
            color: #595cf3; 
            text-align: center; 
            margin-bottom: 30px;
            font-size: 2em;
        }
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
        .warning { color: #f59e0b; font-weight: 600; }
        .step { 
            display: flex; 
            align-items: center; 
            gap: 10px; 
            padding: 8px 0;
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }
        .step:last-child { border-bottom: none; }
        .icon { font-size: 1.2em; }
        .btn { 
            display: inline-block; 
            padding: 12px 24px; 
            background: linear-gradient(135deg, #595cf3 0%, #4a4dcf 100%); 
            color: white; 
            text-decoration: none; 
            border-radius: 8px; 
            margin-top: 20px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn:hover { 
            transform: translateY(-2px); 
            box-shadow: 0 8px 20px rgba(89, 92, 243, 0.4);
        }
        .stats { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); 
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
        .stat-number { font-size: 2em; font-weight: bold; color: #595cf3; }
        .stat-label { color: rgba(255,255,255,0.7); font-size: 0.9em; margin-top: 5px; }
        pre { 
            background: rgba(0,0,0,0.3); 
            padding: 15px; 
            border-radius: 8px; 
            overflow-x: auto;
            font-size: 0.85em;
        }
    </style>
</head>
<body>
<div class="container">
    <h1>🔄 PostgreSQL Database Migration</h1>
    
    <div class="box">
        <h2 style="margin-top: 0;">📋 Migration Status</h2>
        <div class="stats">
            <div class="stat-card">
                <div class="stat-number" id="success-count">0</div>
                <div class="stat-label">Successful</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" id="error-count">0</div>
                <div class="stat-label">Errors</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" id="total-count">0</div>
                <div class="stat-label">Total Steps</div>
            </div>
        </div>
    </div>

    <div class="box">
        <h2 style="margin-top: 0;">🔧 Migration Steps</h2>
        <?php
        $success = 0;
        $error = 0;
        
        // PostgreSQL migration queries
        $queries = [
            // Create extensions
            "CREATE EXTENSION IF NOT EXISTS \"uuid-ossp\"",
            
            // Users table
            "CREATE TABLE IF NOT EXISTS users (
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
            
            // Cuti table
            "CREATE TABLE IF NOT EXISTS cuti (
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
            
            // Login logs table
            "CREATE TABLE IF NOT EXISTS login_logs (
                id SERIAL PRIMARY KEY,
                user_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
                login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                ip_address VARCHAR(45),
                user_agent TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )",
            
            // Chat messages table
            "CREATE TABLE IF NOT EXISTS chat_messages (
                id SERIAL PRIMARY KEY,
                sender_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
                receiver_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
                message TEXT NOT NULL,
                is_read BOOLEAN DEFAULT FALSE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )",
            
            // Holidays table
            "CREATE TABLE IF NOT EXISTS holidays (
                id SERIAL PRIMARY KEY,
                holiday_date DATE UNIQUE NOT NULL,
                holiday_name VARCHAR(255) NOT NULL,
                name VARCHAR(255),
                keterangan TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )",
            
            // Company settings table
            "CREATE TABLE IF NOT EXISTS company_settings (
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
            
            // Cuti approvals table
            "CREATE TABLE IF NOT EXISTS cuti_approvals (
                id SERIAL PRIMARY KEY,
                cuti_id INTEGER NOT NULL REFERENCES cuti(id) ON DELETE CASCADE,
                approver_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
                approver_level INTEGER DEFAULT 1,
                approver_type VARCHAR(50) DEFAULT 'supervisor',
                status VARCHAR(20) DEFAULT 'pending',
                notes TEXT,
                approved_at TIMESTAMP,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )",
            
            // Create indexes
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
            "CREATE INDEX IF NOT EXISTS idx_holidays_date ON holidays(holiday_date)",
        ];
        
        foreach ($queries as $i => $sql) {
            $stepNum = $i + 1;
            $shortSql = strlen($sql) > 80 ? substr($sql, 0, 80) . '...' : $sql;
            
            echo "<div class='step'>";
            echo "<span class='info'>[$stepNum]</span>";
            
            try {
                // Skip CREATE EXTENSION if not superuser
                if (strpos($sql, 'CREATE EXTENSION') !== false) {
                    echo "<span class='warning'>⚠ Skipped (requires superuser)</span>";
                    echo "<span style='color: rgba(255,255,255,0.5); font-size: 0.85em;'>".htmlspecialchars($shortSql)."</span>";
                } else {
                    $conn->exec($sql);
                    echo "<span class='success'>✓ Success</span>";
                    echo "<span style='color: rgba(255,255,255,0.5); font-size: 0.85em;'>".htmlspecialchars($shortSql)."</span>";
                    $success++;
                }
            } catch (Exception $e) {
                echo "<span class='error'>✗ Error</span>";
                echo "<span style='color: rgba(255,255,255,0.5); font-size: 0.85em;'>".htmlspecialchars($shortSql)."</span>";
                echo "<br><small style='color: #ef4444; margin-left: 60px;'>".$e->getMessage()."</small>";
                $error++;
            }
            echo "</div>";
        }
        
        $total = count($queries);
        echo "<script>
            document.getElementById('success-count').textContent = '$success';
            document.getElementById('error-count').textContent = '$error';
            document.getElementById('total-count').textContent = '$total';
        </script>";
        ?>
    </div>

    <div class="box">
        <h2 style="margin-top: 0;">📊 Migration Summary</h2>
        <p><span class="success">✓ Successful: <?php echo $success; ?></span></p>
        <p><span class="error">✗ Errors: <?php echo $error; ?></span></p>
        <p><span class="info">ℹ Total Steps: <?php echo $total; ?></span></p>
        
        <?php if ($error == 0): ?>
            <p class="success" style="font-size: 1.2em; margin-top: 20px;">
                🎉 Migration completed successfully!
            </p>
        <?php else: ?>
            <p class="warning" style="font-size: 1.2em; margin-top: 20px;">
                ⚠ Migration completed with errors. Please review the errors above.
            </p>
        <?php endif; ?>
    </div>

    <div class="box">
        <h3 style="margin-top: 0;">📝 Next Steps:</h3>
        <ol>
            <li>Verify all tables were created successfully</li>
            <li>Insert initial data (admin user, company settings)</li>
            <li>Test the application login and features</li>
            <li>Configure the database connection in <code>config/database.php</code></li>
        </ol>
        
        <h3>🔐 Default Credentials:</h3>
        <pre>
Admin User:
  Username: admin
  Password: admin123

Supervisor User:
  Username: atasan
  Password: atasan123
        </pre>
        
        <p class="warning">⚠ <strong>Important:</strong> Please change these default passwords immediately!</p>
    </div>

    <div style="text-align: center;">
        <a href="index.php" class="btn">← Back to Dashboard</a>
        <a href="login.php" class="btn">Go to Login →</a>
    </div>
</div>
</body>
</html>
