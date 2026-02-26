<?php
/**
 * Direct Test Export Lapangan PDF
 * Test langsung tanpa browser
 */
session_start();
require_once 'config/database.php';

header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html>
<html>
<head>
    <title>Test Export ID=1</title>
    <style>
        body { font-family: monospace; background: #0a0b1e; color: #fff; padding: 20px; }
        .box { background: rgba(255,255,255,0.05); padding: 15px; border-radius: 8px; margin: 10px 0; }
        .success { color: #10b981; }
        .error { color: #ef4444; }
        .info { color: #595cf3; }
        pre { background: rgba(0,0,0,0.3); padding: 10px; border-radius: 4px; overflow-x: auto; }
    </style>
</head>
<body>
<h1>🔍 Test Export Lapangan PDF - ID=1</h1>
";

$cuti_id = 1;

echo "<div class='box'>";
echo "<h2>1. Check ID=1</h2>";

// Get data
$stmt = $conn->prepare("SELECT c.*, u.name as user_name FROM cuti c JOIN users u ON c.user_id = u.id WHERE c.id = ?");
$stmt->bind_param("i", $cuti_id);
$stmt->execute();
$cuti = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($cuti) {
    echo "<p class='success'>✅ ID=1 FOUND!</p>";
    echo "<p><strong>Jenis:</strong> " . htmlspecialchars($cuti['jenis']) . "</p>";
    echo "<p><strong>Keterangan:</strong> " . htmlspecialchars($cuti['keterangan'] ?? '-') . "</p>";
    
    if (strtolower($cuti['jenis']) === 'lapangan') {
        echo "<p class='success'>✅ Ini adalah LAPANGAN record!</p>";
        echo "<p><a href='ajax/export_lapangan_pdf.php?id=$cuti_id' target='_blank' style='background: #10b981; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px;'>📄 Export Lapangan PDF</a></p>";
    } else {
        echo "<p class='error'>❌ Ini BUKAN lapangan, tapi '" . htmlspecialchars($cuti['jenis']) . "'</p>";
        if (strtolower($cuti['jenis']) === 'cuti') {
            echo "<p><a href='ajax/export_cuti_pdf.php?id=$cuti_id' target='_blank' style='background: #595cf3; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px;'>📄 Export Cuti PDF</a></p>";
        }
    }
} else {
    echo "<p class='error'>❌ ID=1 TIDAK DITEMUKAN di database!</p>";
    echo "<p class='info'>ℹ️ Database mungkin kosong atau ID mulai dari angka lain</p>";
}

echo "</div>";

// Get ALL cuti records
echo "<div class='box'>";
echo "<h2>2. Semua Data Cuti/Lapangan</h2>";

$result = $conn->query("SELECT c.id, c.jenis, c.keterangan, c.status, c.tanggal, u.name as user_name FROM cuti c JOIN users u ON c.user_id = u.id ORDER BY c.id ASC LIMIT 50");

if ($result->num_rows > 0) {
    echo "<p>Total: <strong>" . $result->num_rows . " records</strong></p>";
    
    // Count lapangan vs cuti
    $lapanganCount = 0;
    $cutiCount = 0;
    $result->data_seek(0);
    while($row = $result->fetch_assoc()) {
        if (strtolower($row['jenis']) === 'lapangan') $lapanganCount++;
        else if (strtolower($row['jenis']) === 'cuti') $cutiCount++;
    }
    
    echo "<p>Lapangan: <strong class='success'>$lapanganCount</strong> | Cuti: <strong class='info'>$cutiCount</strong></p>";
    
    echo "<table style='width: 100%; border-collapse: collapse; font-size: 14px;'>";
    echo "<tr style='background: rgba(89, 92, 243, 0.2);'>";
    echo "<th style='padding: 8px; border: 1px solid rgba(255,255,255,0.1);'>ID</th>";
    echo "<th style='padding: 8px; border: 1px solid rgba(255,255,255,0.1);'>User</th>";
    echo "<th style='padding: 8px; border: 1px solid rgba(255,255,255,0.1);'>Jenis</th>";
    echo "<th style='padding: 8px; border: 1px solid rgba(255,255,255,0.1);'>Keterangan</th>";
    echo "<th style='padding: 8px; border: 1px solid rgba(255,255,255,0.1);'>Tanggal</th>";
    echo "<th style='padding: 8px; border: 1px solid rgba(255,255,255,0.1);'>Status</th>";
    echo "<th style='padding: 8px; border: 1px solid rgba(255,255,255,0.1);'>Export</th>";
    echo "</tr>";
    
    $result->data_seek(0);
    while ($row = $result->fetch_assoc()) {
        $jenis = strtolower($row['jenis']);
        $isLapangan = ($jenis === 'lapangan');
        $exportFile = $isLapangan ? 'export_lapangan_pdf.php' : 'export_cuti_pdf.php';
        $exportColor = $isLapangan ? '#10b981' : '#595cf3';
        
        echo "<tr>";
        echo "<td style='padding: 8px; border: 1px solid rgba(255,255,255,0.1); font-weight: bold;'>" . htmlspecialchars($row['id']) . "</td>";
        echo "<td style='padding: 8px; border: 1px solid rgba(255,255,255,0.1);'>" . htmlspecialchars($row['user_name']) . "</td>";
        echo "<td style='padding: 8px; border: 1px solid rgba(255,255,255,0.1);'>" . htmlspecialchars($row['jenis']) . "</td>";
        echo "<td style='padding: 8px; border: 1px solid rgba(255,255,255,0.1);'>" . htmlspecialchars($row['keterangan'] ?? '-') . "</td>";
        echo "<td style='padding: 8px; border: 1px solid rgba(255,255,255,0.1);'>" . htmlspecialchars($row['tanggal']) . "</td>";
        echo "<td style='padding: 8px; border: 1px solid rgba(255,255,255,0.1);'>" . htmlspecialchars($row['status']) . "</td>";
        echo "<td style='padding: 8px; border: 1px solid rgba(255,255,255,0.1);'>";
        echo "<a href='ajax/$exportFile?id=" . $row['id'] . "' target='_blank' style='background: $exportColor; color: white; padding: 5px 10px; text-decoration: none; border-radius: 4px; font-size: 12px; display: inline-block;'>📄 Export " . ($isLapangan ? 'Lapangan' : 'Cuti') . "</a>";
        echo "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p class='error'>❌ TIDAK ADA DATA di tabel cuti!</p>";
    echo "<p class='info'>Silakan buat data cuti/lapangan terlebih dahulu di halaman:</p>";
    echo "<p><a href='index.php?page=cuti' style='color: #595cf3;'>📝 Buat Cuti</a> | <a href='index.php?page=lapangan' style='color: #595cf3;'>🏞️ Buat Lapangan</a></p>";
}

echo "</div>";

echo "<a href='index.php?page=lapangan' style='color: #595cf3;'>← Back to Lapangan</a>";
echo "</body></html>";
?>
