<?php
/**
 * Debug Export Lapangan PDF
 * Test lapangan data and PDF export
 */
session_start();
require_once '../config/database.php';

if(!isset($_SESSION['user'])){
    die("Unauthorized");
}

echo "<!DOCTYPE html>
<html>
<head>
    <title>Debug Export Lapangan PDF</title>
    <style>
        body { font-family: monospace; background: #0a0b1e; color: #fff; padding: 20px; }
        .box { background: rgba(255,255,255,0.05); padding: 15px; border-radius: 8px; margin: 10px 0; }
        .success { color: #10b981; }
        .error { color: #ef4444; }
        .info { color: #595cf3; }
        table { width: 100%; border-collapse: collapse; }
        td, th { padding: 8px; border: 1px solid rgba(255,255,255,0.1); }
    </style>
</head>
<body>
<h1>🔍 Debug Export Lapangan PDF</h1>
";

// Get all lapangan records
echo "<div class='box'>";
echo "<h2>1. All Lapangan Records</h2>";

$result = $conn->query("
    SELECT c.id, c.user_id, c.jenis, c.keterangan, c.status, c.tanggal, u.name as user_name
    FROM cuti c
    JOIN users u ON c.user_id = u.id
    WHERE LOWER(c.jenis) = 'lapangan'
    ORDER BY c.id DESC
    LIMIT 20
");

$lapanganRecords = [];
while ($row = $result->fetch_assoc()) {
    $lapanganRecords[] = $row;
}

if (count($lapanganRecords) > 0) {
    echo "<table>";
    echo "<tr><th>ID</th><th>User</th><th>Jenis</th><th>Keterangan</th><th>Status</th><th>Tanggal</th><th>Action</th></tr>";
    foreach ($lapanganRecords as $row) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['id']) . "</td>";
        echo "<td>" . htmlspecialchars($row['user_name']) . "</td>";
        echo "<td>" . htmlspecialchars($row['jenis']) . "</td>";
        echo "<td>" . htmlspecialchars($row['keterangan']) . "</td>";
        echo "<td>" . htmlspecialchars($row['status']) . "</td>";
        echo "<td>" . htmlspecialchars($row['tanggal']) . "</td>";
        echo "<td><a href='ajax/export_lapangan_pdf.php?id=" . $row['id'] . "' target='_blank' class='btn'>Export PDF</a></td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p class='error'>❌ Tidak ada record lapangan!</p>";
}
echo "</div>";

// Test specific ID
if (isset($_GET['test_id'])) {
    $testId = intval($_GET['test_id']);
    
    echo "<div class='box'>";
    echo "<h2>2. Test Specific ID: $testId</h2>";
    
    $stmt = $conn->prepare("
        SELECT
            c.*,
            u.nik,
            u.name as employee_name,
            u.department,
            u.jabatan,
            u.phone,
            u.join_date,
            u.address,
            u.user_signature as employee_signature,
            au.name as approved_by_name,
            au.jabatan as approved_by_jabatan,
            au.user_signature as approver_signature
        FROM cuti c
        JOIN users u ON c.user_id = u.id
        LEFT JOIN users au ON c.approved_by = au.id
        WHERE c.id = ?
    ");
    $stmt->bind_param("i", $testId);
    $stmt->execute();
    $cuti = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if ($cuti) {
        echo "<p class='success'>✅ Data found!</p>";
        echo "<pre>";
        print_r($cuti);
        echo "</pre>";
        
        echo "<p><strong>Jenis:</strong> " . htmlspecialchars($cuti['jenis']) . "</p>";
        echo "<p><strong>Lower Jenis:</strong> " . htmlspecialchars(strtolower($cuti['jenis'])) . "</p>";
        echo "<p><strong>Is Lapangan?</strong> " . (strtolower($cuti['jenis']) === 'lapangan' ? '<span class="success">YES</span>' : '<span class="error">NO</span>') . "</p>";
        
        echo "<p><a href='ajax/export_lapangan_pdf.php?id=$testId' target='_blank' class='btn'>📄 Export PDF</a></p>";
    } else {
        echo "<p class='error'>❌ Data not found for ID: $testId</p>";
    }
    
    echo "</div>";
}

// Test form to select ID
echo "<div class='box'>";
echo "<h2>3. Test Export Specific ID</h2>";
echo "<form method='GET'>";
echo "<label>Test ID: </label>";
echo "<input type='number' name='test_id' style='padding: 5px; background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); color: #fff; border-radius: 4px;'>";
echo "<button type='submit' class='btn' style='background: #595cf3; color: white; padding: 5px 15px; border: none; border-radius: 4px; cursor: pointer;'>Test</button>";
echo "</form>";
echo "</div>";

echo "<a href='index.php?page=lapangan' style='color: #595cf3;'>← Back to Lapangan</a>";
echo "</body></html>";
?>
