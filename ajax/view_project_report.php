<?php
/**
 * View Project Report in Browser
 * User can print/save as PDF or download Excel
 */
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user'])) {
    http_response_code(401);
    die("Unauthorized");
}

$user_id = filter_input(INPUT_GET, 'user', FILTER_VALIDATE_INT);
$project = trim($_GET['project'] ?? '');

if (!$user_id || $user_id <= 0) {
    http_response_code(400);
    die("Invalid user ID");
}

// Get user info
$userStmt = $conn->prepare("SELECT name, department, jabatan FROM users WHERE id = ?");
$userStmt->bind_param("i", $user_id);
$userStmt->execute();
$userInfo = $userStmt->get_result()->fetch_assoc();
$userStmt->close();

// Get main data
$stmt = $conn->prepare("
    SELECT * FROM cuti
    WHERE user_id = ?
    AND status = 'approved'
    AND LOWER(jenis) NOT LIKE '%cuti%'
    AND (? = '' OR keterangan = ?)
    ORDER BY keterangan, tanggal ASC
");
$stmt->bind_param("iss", $user_id, $project, $project);
$stmt->execute();
$res = $stmt->get_result();

// Load holiday cache
$holidayFile = __DIR__ . '/holiday_cache.json';
$holidayData = [];
if (file_exists($holidayFile)) {
    $holidayData = json_decode(file_get_contents($holidayFile), true);
}

function hitung($conn, $start, $end, $holidayData) {
    $current = strtotime($start);
    $last = strtotime($end);
    $hariKerja = 0;
    $totalHari = 0;
    $totalFee = 0;

    while ($current <= $last) {
        $date = date("Y-m-d", $current);
        $day = date("N", $current);
        $dayName = date("l", $current);
        $isHoliday = isset($holidayData[$date]);

        if ($isHoliday) {
            $fee = 150000;
        } elseif ($day >= 6) {
            $fee = 150000;
        } else {
            $fee = 100000;
            $hariKerja++;
        }

        $totalFee += $fee;
        $totalHari++;
        $current = strtotime("+1 day", $current);
    }

    return [$hariKerja, $totalHari, $totalFee];
}

// Group by project
$projects = [];
while ($row = $res->fetch_assoc()) {
    $projectName = $row['keterangan'] ?: 'Tanpa Project';
    $projects[$projectName][] = $row;
}

// Calculate statistics
$grandTotal = 0;
$totalCutiEarned = 0;

foreach ($projects as $projectName => $rows) {
    foreach ($rows as $row) {
        list($hariKerja, $totalHari, $totalFee) = hitung($conn, $row['tanggal'], $row['tanggal_selesai'], $holidayData);
        $cuti = floor($totalHari / 10);
        $grandTotal += $totalFee;
        $totalCutiEarned += $cuti;
    }
}

// Get saldo
$saldoQuery = $conn->prepare("
    SELECT ROUND(SUM(kredit - debit), 0) as total_sisa
    FROM cuti
    WHERE user_id = ? AND status = 'approved'
");
$saldoQuery->bind_param("i", $user_id);
$saldoQuery->execute();
$saldoResult = $saldoQuery->get_result()->fetch_assoc();
$saldoLast = (int)($saldoResult['total_sisa'] ?? 0);
$saldoQuery->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Project - <?= htmlspecialchars($userInfo['name']) ?></title>
    <style>
        @page { size: A4; margin: 2cm; }
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .toolbar {
            position: fixed;
            top: 20px;
            right: 20px;
            background: white;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
            z-index: 1000;
        }
        .toolbar button {
            display: block;
            width: 100%;
            margin: 5px 0;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
        }
        .btn-print { background: #595cf3; color: white; }
        .btn-save { background: #10b981; color: white; }
        .btn-close { background: #ef4444; color: white; }
        .container { max-width: 210mm; margin: 0 auto; background: white; padding: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h2 { color: #333; border-bottom: 3px double #595cf3; padding-bottom: 15px; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th { background: #595cf3; color: white; padding: 12px; text-align: left; border: 1px solid #333; }
        td { padding: 10px; border: 1px solid #333; }
        .summary { background: #e3f2fd; padding: 15px; margin: 20px 0; border-radius: 5px; }
        @media print {
            .toolbar { display: none; }
            body { background: white; padding: 0; }
            .container { box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button class="btn-print" onclick="window.print()">🖨️ Print / Save as PDF</button>
        <button class="btn-save" onclick="downloadExcel()">📊 Download Excel</button>
        <button class="btn-close" onclick="window.close()">❌ Close</button>
    </div>

    <div class="container">
        <h2>Laporan Project</h2>
        <p><strong>Karyawan:</strong> <?= htmlspecialchars($userInfo['name']) ?></p>
        <p><strong>Departemen:</strong> <?= htmlspecialchars($userInfo['department'] ?? '-') ?></p>
        <p><strong>Jabatan:</strong> <?= htmlspecialchars($userInfo['jabatan'] ?? '-') ?></p>
        <p><strong>Project:</strong> <?= $project ?: 'Semua Project' ?></p>
        <p><strong>Tanggal Cetak:</strong> <?= date('d F Y H:i:s') ?></p>

        <table>
            <thead>
                <tr>
                    <th>Tanggal Mulai</th>
                    <th>Tanggal Selesai</th>
                    <th>Project</th>
                    <th>Hari Kerja</th>
                    <th>Total Hari</th>
                    <th>Total Fee</th>
                    <th>Total Cuti (÷10)</th>
                </tr>
            </thead>
            <tbody>
                <?php
                foreach ($projects as $projectName => $rows) {
                    foreach ($rows as $row) {
                        list($hariKerja, $totalHari, $totalFee) = hitung($conn, $row['tanggal'], $row['tanggal_selesai'], $holidayData);
                        $cuti = floor($totalHari / 10);
                        
                        echo "<tr>";
                        echo "<td>" . htmlspecialchars($row['tanggal']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['tanggal_selesai']) . "</td>";
                        echo "<td>" . htmlspecialchars($projectName) . "</td>";
                        echo "<td>$hariKerja</td>";
                        echo "<td>$totalHari</td>";
                        echo "<td>Rp " . number_format($totalFee, 0, ',', '.') . "</td>";
                        echo "<td>$cuti</td>";
                        echo "</tr>";
                    }
                }
                ?>
            </tbody>
        </table>

        <div class="summary">
            <h3>Ringkasan</h3>
            <p><strong>Grand Total Fee:</strong> Rp <?= number_format($grandTotal, 0, ',', '.') ?></p>
            <p><strong>Total Cuti Didapat:</strong> +<?= $totalCutiEarned ?> hari</p>
            <p><strong>Sisa Cuti Saat Ini:</strong> <?= $saldoLast ?> hari</p>
        </div>
    </div>

    <script>
        function downloadExcel() {
            const url = 'export_project_excel_download.php?user=<?= $user_id ?>&project=<?= urlencode($project) ?>';
            window.location.href = url;
        }
    </script>
</body>
</html>
