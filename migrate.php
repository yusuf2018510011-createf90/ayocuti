<?php
/**
 * Migration Script - Update Database Schema
 * Run this file once to update database structure
 */
require_once 'config/database.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Migration - Cutiku Database</title>
    <style>
        body { font-family: monospace; background: #1a1b3a; color: #fff; padding: 20px; }
        .success { color: #10b981; }
        .error { color: #ef4444; }
        .info { color: #595cf3; }
        .box { background: rgba(255,255,255,0.05); padding: 15px; border-radius: 8px; margin: 10px 0; }
    </style>
</head>
<body>
<h1>🔄 Cutiku Database Migration</h1>
<div class='box'>";

$queries = [
    // Users table
    "ALTER TABLE users ADD COLUMN IF NOT EXISTS nik VARCHAR(20) NULL AFTER id",
    "ALTER TABLE users ADD COLUMN IF NOT EXISTS department VARCHAR(100) NULL AFTER role",
    "ALTER TABLE users ADD COLUMN IF NOT EXISTS jabatan VARCHAR(100) NULL AFTER department",
    "ALTER TABLE users ADD COLUMN IF NOT EXISTS join_date DATE NULL AFTER jabatan",
    "ALTER TABLE users ADD COLUMN IF NOT EXISTS phone VARCHAR(20) NULL AFTER join_date",
    "ALTER TABLE users ADD COLUMN IF NOT EXISTS address TEXT NULL AFTER phone",
    
    // Cuti table
    "ALTER TABLE cuti ADD COLUMN IF NOT EXISTS employee_type VARCHAR(50) NULL AFTER user_id",
    "ALTER TABLE cuti ADD COLUMN IF NOT EXISTS work_location VARCHAR(100) NULL AFTER keterangan",
    "ALTER TABLE cuti ADD COLUMN IF NOT EXISTS supervisor_name VARCHAR(100) NULL AFTER work_location",
    "ALTER TABLE cuti ADD COLUMN IF NOT EXISTS replacement_name VARCHAR(100) NULL AFTER supervisor_name",
    "ALTER TABLE cuti ADD COLUMN IF NOT EXISTS contact_during_leave VARCHAR(50) NULL AFTER replacement_name",
    "ALTER TABLE cuti ADD COLUMN IF NOT EXISTS total_calendar_days INT NULL AFTER contact_during_leave",
    "ALTER TABLE cuti ADD COLUMN IF NOT EXISTS total_working_days INT NULL AFTER total_calendar_days",
    "ALTER TABLE cuti ADD COLUMN IF NOT EXISTS leave_category VARCHAR(50) DEFAULT 'cuti' AFTER jenis",
    "ALTER TABLE cuti ADD COLUMN IF NOT EXISTS notes TEXT NULL AFTER leave_category",
    
    // Company settings table
    "CREATE TABLE IF NOT EXISTS company_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        company_name VARCHAR(200) NOT NULL DEFAULT 'PT. Cutiku Indonesia',
        company_address TEXT,
        company_phone VARCHAR(20),
        company_email VARCHAR(100),
        company_logo VARCHAR(255),
        header_left TEXT,
        header_right TEXT,
        footer_text TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )",
    
    // Cuti approvals table
    "CREATE TABLE IF NOT EXISTS cuti_approvals (
        id INT AUTO_INCREMENT PRIMARY KEY,
        cuti_id INT NOT NULL,
        approver_id INT NOT NULL,
        approver_level INT DEFAULT 1,
        approver_type ENUM('supervisor', 'hr', 'manager', 'director') DEFAULT 'supervisor',
        status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
        notes TEXT,
        approved_at TIMESTAMP NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (cuti_id) REFERENCES cuti(id) ON DELETE CASCADE,
        FOREIGN KEY (approver_id) REFERENCES users(id) ON DELETE CASCADE
    )",
    
    // Indexes
    "CREATE INDEX IF NOT EXISTS idx_cuti_user_id ON cuti(user_id)",
    "CREATE INDEX IF NOT EXISTS idx_cuti_status ON cuti(status)",
    "CREATE INDEX IF NOT EXISTS idx_cuti_tanggal ON cuti(tanggal)",
    "CREATE INDEX IF NOT EXISTS idx_users_nik ON users(nik)",
    "CREATE INDEX IF NOT EXISTS idx_users_department ON users(department)",
];

$success = 0;
$error = 0;

foreach ($queries as $i => $sql) {
    echo "<div>";
    echo "<span class='info'>[" . ($i + 1) . "] </span>";
    
    if ($conn->query($sql)) {
        echo "<span class='success'>✓ Success</span>";
        $success++;
    } else {
        echo "<span class='error'>✗ Error: " . $conn->error . "</span>";
        $error++;
    }
    echo "</div>";
}

// Insert default company settings
$checkSettings = $conn->query("SELECT COUNT(*) as count FROM company_settings");
if ($checkSettings && $checkSettings->fetch_assoc()['count'] == 0) {
    $conn->query("INSERT INTO company_settings (company_name, company_address, company_phone, company_email, header_left, header_right, footer_text) VALUES 
    ('PT. CUTIKU INDONESIA', 
     'Jl. Jendral Sudirman No. 123, Jakarta Pusat, DKI Jakarta 10220', 
     '(021) 5555-8888', 
     'hrd@cutiku.co.id',
     'Human Resources Department',
     'Formulir ini wajib diisi dengan lengkap dan ditandatangani',
     'Formulir ini adalah dokumen resmi perusahaan - Wajib disimpan dengan baik')");
    echo "<div><span class='success'>✓ Company settings inserted</span></div>";
}

// Update existing users
$conn->query("UPDATE users SET 
    nik = CONCAT('EMP', LPAD(id, 5, '0')),
    department = CASE 
        WHEN role = 'admin' THEN 'Human Resources'
        WHEN role = 'atasan' THEN 'Operations'
        ELSE 'Field Operations'
    END,
    jabatan = CASE 
        WHEN role = 'admin' THEN 'HR Manager'
        WHEN role = 'atasan' THEN 'Operations Supervisor'
        ELSE 'Field Staff'
    END,
    join_date = DATE_SUB(CURDATE(), INTERVAL FLOOR(RAND() * 730) DAY),
    phone = CONCAT('08', LPAD(FLOOR(RAND() * 1000000000), 9, '0')),
    address = 'Indonesia'
WHERE nik IS NULL OR nik = ''");
echo "<div><span class='success'>✓ Existing users updated</span></div>";

// Update existing cuti records
$conn->query("UPDATE cuti SET 
    employee_type = 'Tetap',
    total_calendar_days = DATEDIFF(tanggal_selesai, tanggal) + 1,
    total_working_days = debit,
    leave_category = LOWER(jenis),
    notes = keterangan
WHERE employee_type IS NULL");
echo "<div><span class='success'>✓ Existing cuti records updated</span></div>";

echo "</div>";

echo "<div class='box'>
<h2>Summary</h2>
<p class='success'>Success: $success</p>
<p class='error'>Errors: $error</p>
<p class='info'>Migration " . ($error == 0 ? "completed successfully!" : "completed with errors.") . "</p>
</div>";

echo "<div class='box'>
<h3>Next Steps:</h3>
<ol>
    <li>Update company settings in phpMyAdmin if needed</li>
    <li>Test PDF export for Cuti and Lapangan</li>
    <li>Verify all forms display correctly</li>
</ol>
</div>";

echo "<p><a href='index.php' style='color: #595cf3;'>← Back to Dashboard</a></p>";
?>
</body>
</html>
