<?php
/**
 * Test Submit Cuti Directly
 * Bypass modal and submit directly to database
 */
session_start();
require_once '../config/database.php';

header('Content-Type: text/html; charset=utf-8');

// Mock login as admin
$_SESSION['user'] = [
    'id' => 1,
    'username' => 'admin',
    'name' => 'Administrator',
    'role' => 'admin'
];

$user = $_SESSION['user'];
$user_id = $user['id'];
$role = $user['role'];

echo "<!DOCTYPE html>
<html>
<head>
    <title>Test Submit Cuti</title>
    <style>
        body { font-family: monospace; background: #0a0b1e; color: #fff; padding: 20px; }
        .box { background: rgba(255,255,255,0.05); padding: 15px; border-radius: 8px; margin: 10px 0; }
        .success { color: #10b981; }
        .error { color: #ef4444; }
        .info { color: #595cf3; }
        pre { background: rgba(0,0,0,0.3); padding: 10px; border-radius: 4px; overflow-x: auto; }
        .btn { background: #595cf3; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px; display: inline-block; margin: 5px; }
    </style>
</head>
<body>
<h1>🧪 Test Submit Cuti Directly</h1>
";

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    echo "<div class='box'>";
    echo "<h2>📥 Processing POST Data</h2>";
    
    echo "<h3>POST Data:</h3>";
    echo "<pre>" . print_r($_POST, true) . "</pre>";
    
    $edit_id = intval($_POST['edit_id'] ?? 0);
    $tanggal_mulai = trim($_POST['tanggal_mulai']);
    $tanggal_selesai = trim($_POST['tanggal_selesai']);
    $jenis = trim($_POST['jenis']);
    $keterangan = trim($_POST['keterangan']);
    $notes = trim($_POST['notes'] ?? '');
    $user_signature = trim($_POST['user_signature'] ?? '');
    $debit = intval($_POST['debit'] ?? 0);
    $kredit = intval($_POST['kredit'] ?? 0);
    
    echo "<h3>Processed Data:</h3>";
    echo "<ul>";
    echo "<li>Edit ID: $edit_id</li>";
    echo "<li>Tanggal Mulai: $tanggal_mulai</li>";
    echo "<li>Tanggal Selesai: $tanggal_selesai</li>";
    echo "<li>Jenis: $jenis</li>";
    echo "<li>Keterangan: $keterangan</li>";
    echo "<li>Debit: $debit</li>";
    echo "<li>Kredit: $kredit</li>";
    echo "<li>Signature: " . (empty($user_signature) ? '(empty)' : 'HAS DATA') . "</li>";
    echo "</ul>";
    
    // Calculate days
    $start = strtotime($tanggal_mulai);
    $end = strtotime($tanggal_selesai);
    $totalCalendarDays = (int)(floor(($end - $start) / 86400) + 1);
    $totalWorkingDays = $debit;
    
    echo "<p><strong>Total Calendar Days:</strong> $totalCalendarDays</p>";
    echo "<p><strong>Total Working Days:</strong> $totalWorkingDays</p>";
    
    // Insert to database
    $status = 'pending';
    $approved_by = NULL;
    
    try {
        $stmt = $conn->prepare("INSERT INTO cuti (user_id, tanggal, tanggal_selesai, jenis, keterangan, debit, kredit, saldo, status, approved_by, total_calendar_days, total_working_days, notes, leave_category, user_signature) VALUES (?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?, ?, ?, ?)");
        
        echo "<h3>SQL Statement:</h3>";
        echo "<pre>" . htmlspecialchars($stmt) . "</pre>";
        
        $stmt->bind_param("issssiisiiisss", $user_id, $tanggal_mulai, $tanggal_selesai, $jenis, $keterangan, $debit, $kredit, $status, $approved_by, $totalCalendarDays, $totalWorkingDays, $notes, $jenis, $user_signature);
        
        if ($stmt->execute()) {
            $new_id = $stmt->insert_id();
            echo "<p class='success'>✅ SUCCESS! Data inserted with ID: <strong>$new_id</strong></p>";
            echo "<p><a href='ajax/export_cuti_pdf.php?id=$new_id' target='_blank' class='btn'>📄 Export PDF</a></p>";
        } else {
            echo "<p class='error'>❌ FAILED: " . htmlspecialchars($stmt->error) . "</p>";
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        echo "<p class='error'>❌ EXCEPTION: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
    
    echo "</div>";
}

// Show form
echo "<div class='box'>";
echo "<h2>📝 Submit Cuti Form</h2>";
echo "<form method='POST'>";

echo "<label>Tanggal Mulai:</label><br>";
echo "<input type='date' name='tanggal_mulai' value='" . date('Y-m-d') . "' required style='padding: 8px; background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); color: #fff; border-radius: 4px;'><br><br>";

echo "<label>Tanggal Selesai:</label><br>";
echo "<input type='date' name='tanggal_selesai' value='" . date('Y-m-d', strtotime('+7 days')) . "' required style='padding: 8px; background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); color: #fff; border-radius: 4px;'><br><br>";

echo "<label>Jenis:</label><br>";
echo "<input type='text' name='jenis' value='Cuti' readonly style='padding: 8px; background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); color: #fff; border-radius: 4px;'><br><br>";

echo "<label>Keterangan:</label><br>";
echo "<input type='text' name='keterangan' value='Test Cuti Submission' required style='padding: 8px; background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); color: #fff; border-radius: 4px; width: 300px;'><br><br>";

echo "<label>Notes:</label><br>";
echo "<textarea name='notes' style='padding: 8px; background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); color: #fff; border-radius: 4px; width: 300px; height: 80px;'>Test notes</textarea><br><br>";

echo "<label>Debit (Working Days):</label><br>";
echo "<input type='number' name='debit' value='5' readonly style='padding: 8px; background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); color: #fff; border-radius: 4px;'><br><br>";

echo "<label>Kredit:</label><br>";
echo "<input type='number' name='kredit' value='0' readonly style='padding: 8px; background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); color: #fff; border-radius: 4px;'><br><br>";

echo "<input type='hidden' name='edit_id' value='0'>";
echo "<input type='hidden' name='user_signature' value='data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='>";

echo "<button type='submit' class='btn' style='background: #10b981; border: none; cursor: pointer;'>📝 Submit Cuti</button>";
echo "</form>";
echo "</div>";

// Show recent cuti records
echo "<div class='box'>";
echo "<h2>📋 Recent Cuti Records</h2>";

$result = $conn->query("SELECT c.id, c.tanggal, c.jenis, c.keterangan, c.status, u.name as user_name FROM cuti c JOIN users u ON c.user_id = u.id ORDER BY c.id DESC LIMIT 10");

if ($result && $result->num_rows > 0) {
    echo "<table style='width: 100%; border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>User</th><th>Tanggal</th><th>Jenis</th><th>Keterangan</th><th>Status</th><th>Export</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr style='border-bottom: 1px solid rgba(255,255,255,0.1);'>";
        echo "<td style='padding: 8px;'>" . htmlspecialchars($row['id']) . "</td>";
        echo "<td style='padding: 8px;'>" . htmlspecialchars($row['user_name']) . "</td>";
        echo "<td style='padding: 8px;'>" . htmlspecialchars($row['tanggal']) . "</td>";
        echo "<td style='padding: 8px;'>" . htmlspecialchars($row['jenis']) . "</td>";
        echo "<td style='padding: 8px;'>" . htmlspecialchars($row['keterangan']) . "</td>";
        echo "<td style='padding: 8px;'>" . htmlspecialchars($row['status']) . "</td>";
        echo "<td style='padding: 8px;'><a href='ajax/export_cuti_pdf.php?id=" . $row['id'] . "' target='_blank' class='btn' style='font-size: 11px; padding: 4px 8px;'>📄 PDF</a></td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p class='info'>ℹ️ No cuti records yet.</p>";
}

echo "</div>";

echo "<a href='index.php?page=cuti' class='btn'>← Back to Cuti Page</a>";
echo "</body></html>";
?>
