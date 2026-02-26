<?php
/**
 * Fix Saldo Migration - Round all decimal saldo to integer
 * Run this ONCE to fix existing decimal values in database
 */
require_once 'config/database.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Fix Saldo - Cutiku</title>
    <style>
        body { font-family: monospace; background: #1a1b3a; color: #fff; padding: 20px; }
        .success { color: #10b981; }
        .error { color: #ef4444; }
        .info { color: #595cf3; }
        .warning { color: #f59e0b; }
        .box { background: rgba(255,255,255,0.05); padding: 15px; border-radius: 8px; margin: 10px 0; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        th, td { padding: 8px; text-align: left; border: 1px solid rgba(255,255,255,0.1); }
        th { background: rgba(89,92,243,0.3); }
    </style>
</head>
<body>
<h1>🔧 Fix Saldo Migration</h1>
<div class='box'>
<h2>Step 1: Backup Current Saldo Values</h2>";

// Backup current saldo values
$backup = $conn->query("
    SELECT id, user_id, tanggal, jenis, debit, kredit, saldo, 
           ROUND(saldo, 0) as rounded_saldo
    FROM cuti 
    WHERE saldo IS NOT NULL AND saldo != 0
    ORDER BY user_id, tanggal
");

if ($backup && $backup->num_rows > 0) {
    echo "<table>
        <tr>
            <th>ID</th>
            <th>User ID</th>
            <th>Tanggal</th>
            <th>Jenis</th>
            <th>Saldo Lama</th>
            <th>Saldo Baru (Rounded)</th>
        </tr>";
    
    while ($row = $backup->fetch_assoc()) {
        $oldSaldo = $row['saldo'];
        $newSaldo = round($oldSaldo, 0);
        $diff = abs($oldSaldo - $newSaldo);
        $warning = $diff > 0 ? "<span class='warning'>⚠️ {$diff}</span>" : "<span class='success'>✓</span>";
        
        echo "<tr>
            <td>{$row['id']}</td>
            <td>{$row['user_id']}</td>
            <td>{$row['tanggal']}</td>
            <td>{$row['jenis']}</td>
            <td>{$oldSaldo}</td>
            <td>{$newSaldo} {$warning}</td>
        </tr>";
    }
    echo "</table>";
} else {
    echo "<p class='info'>No saldo records found</p>";
}

echo "</div>";
echo "<div class='box'>
<h2>Step 2: Update All Saldo to Rounded Integer</h2>";

// Fix 1: Update all existing saldo to rounded integer
$updateSql = "UPDATE cuti SET saldo = ROUND(saldo, 0) WHERE saldo IS NOT NULL";
if ($conn->query($updateSql)) {
    $affected = $conn->affected_rows;
    echo "<p class='success'>✓ Updated {$affected} records with rounded saldo</p>";
} else {
    echo "<p class='error'>✗ Error: " . $conn->error . "</p>";
}

echo "</div>";
echo "<div class='box'>
<h2>Step 3: Recalculate All User Saldo from Scratch</h2>";

// Get all unique user_ids from cuti table
$users = $conn->query("SELECT DISTINCT user_id FROM cuti WHERE status = 'approved'");

$recalculated = 0;
$errors = 0;

while ($user = $users->fetch_assoc()) {
    $user_id = $user['user_id'];
    
    // Reset saldo to 0
    $conn->query("UPDATE cuti SET saldo = 0 WHERE user_id = $user_id");
    
    // Get all approved records in chronological order
    $records = $conn->query("
        SELECT id, debit, kredit 
        FROM cuti 
        WHERE user_id = $user_id AND status = 'approved'
        ORDER BY tanggal ASC, id ASC
    ");
    
    if ($records && $records->num_rows > 0) {
        $runningSaldo = 0;
        
        while ($record = $records->fetch_assoc()) {
            $runningSaldo = $runningSaldo - $record['debit'] + $record['kredit'];
            $roundedSaldo = round($runningSaldo, 0);
            
            $updateStmt = $conn->prepare("UPDATE cuti SET saldo = ? WHERE id = ?");
            $updateStmt->bind_param("ii", $roundedSaldo, $record['id']);
            if ($updateStmt->execute()) {
                $recalculated++;
            } else {
                $errors++;
            }
            $updateStmt->close();
        }
    }
}

echo "<p class='success'>✓ Recalculated {$recalculated} records</p>";
if ($errors > 0) {
    echo "<p class='error'>✗ {$errors} errors occurred</p>";
}

echo "</div>";
echo "<div class='box'>
<h2>Step 4: Verify Results</h2>";

// Verify no more decimal values
$verify = $conn->query("
    SELECT id, user_id, jenis, saldo, 
           CASE 
               WHEN saldo = ROUND(saldo, 0) THEN 'OK'
               ELSE 'ERROR'
           END as status
    FROM cuti 
    WHERE saldo IS NOT NULL AND saldo != ROUND(saldo, 0)
");

if ($verify && $verify->num_rows == 0) {
    echo "<p class='success'>✓ All saldo values are now integers (no decimals)</p>";
} else {
    echo "<p class='error'>✗ Found {$verify->num_rows} records still with decimal values</p>";
}

// Show summary per user
echo "<h3>Saldo Summary Per User:</h3>";
$summary = $conn->query("
    SELECT 
        u.id as user_id,
        u.name,
        u.nik,
        ROUND(SUM(c.kredit - c.debit), 0) as total_saldo,
        SUM(c.kredit) as total_kredit,
        SUM(c.debit) as total_debit
    FROM users u
    LEFT JOIN cuti c ON u.id = c.user_id AND c.status = 'approved'
    WHERE u.role = 'member'
    GROUP BY u.id, u.name, u.nik
    ORDER BY total_saldo DESC
");

if ($summary && $summary->num_rows > 0) {
    echo "<table>
        <tr>
            <th>User ID</th>
            <th>Nama</th>
            <th>NIK</th>
            <th>Total Kredit</th>
            <th>Total Debit</th>
            <th>Saldo Akhir</th>
        </tr>";
    
    while ($row = $summary->fetch_assoc()) {
        $saldoClass = $row['total_saldo'] >= 0 ? 'success' : 'error';
        echo "<tr>
            <td>{$row['user_id']}</td>
            <td>{$row['name']}</td>
            <td>{$row['nik'] ?? '-'}</td>
            <td>{$row['total_kredit'] ?? 0}</td>
            <td>{$row['total_debit'] ?? 0}</td>
            <td class='{$saldoClass}'>{$row['total_saldo'] ?? 0}</td>
        </tr>";
    }
    echo "</table>";
}

echo "</div>";
echo "<div class='box'>
<h2>✅ Migration Complete!</h2>
<p class='info'>All saldo values have been rounded to integers and recalculated.</p>
<p class='info'>Saldo sekarang = Total Kredit (dari Lapangan) - Total Debit (Cuti terpakai)</p>
<p><a href='index.php' style='color: #595cf3;'>← Back to Dashboard</a></p>
</div>";
?>
</body>
</html>
