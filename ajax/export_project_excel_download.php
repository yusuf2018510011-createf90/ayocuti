<?php
/**
 * Export Project Excel - Enhanced Version
 * Complete with analytics and breakdown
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
    $breakdown = [];

    while ($current <= $last) {
        $date = date("Y-m-d", $current);
        $day = date("N", $current);
        $dayName = date("l", $current);
        $isHoliday = isset($holidayData[$date]);

        if ($isHoliday) {
            $fee = 150000;
            $type = "Libur Nasional";
            $typeName = $holidayData[$date];
        } elseif ($day >= 6) {
            $fee = 150000;
            $type = "Weekend";
            $typeName = $dayName;
        } else {
            $fee = 100000;
            $hariKerja++;
            $type = "Weekday";
            $typeName = $dayName;
        }

        $breakdown[] = [
            'date' => $date,
            'day' => $dayName,
            'type' => $type,
            'type_name' => $typeName,
            'fee' => $fee
        ];

        $totalFee += $fee;
        $totalHari++;
        $current = strtotime("+1 day", $current);
    }

    return [$hariKerja, $totalHari, $totalFee, $breakdown];
}

// Group by project
$projects = [];
while ($row = $res->fetch_assoc()) {
    $projectName = $row['keterangan'] ?: 'Tanpa Project';
    $projects[$projectName][] = $row;
}

// Calculate statistics
$grandTotal = 0;
$totalWorkingDays = 0;
$totalWeekendDays = 0;
$totalHolidayDays = 0;
$totalCutiEarned = 0;
$projectStats = [];

foreach ($projects as $projectName => $rows) {
    $projectTotal = 0;
    $projectDays = 0;
    
    foreach ($rows as $row) {
        list($hariKerja, $totalHari, $totalFee, $breakdown) = hitung($conn, $row['tanggal'], $row['tanggal_selesai'], $holidayData);
        
        foreach ($breakdown as $d) {
            $projectDays++;
            if ($d['type'] === 'Weekday') $totalWorkingDays++;
            elseif ($d['type'] === 'Weekend') $totalWeekendDays++;
            elseif ($d['type'] === 'Holiday') $totalHolidayDays++;
        }
        
        $projectTotal += $totalFee;
        $grandTotal += $totalFee;
    }
    
    $projectUnit = floor($projectDays / 10);
    $totalCutiEarned += $projectUnit;
    
    $projectStats[$projectName] = [
        'total' => $projectTotal,
        'days' => $projectDays,
        'cuti' => $projectUnit,
        'records' => count($rows)
    ];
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

// Excel headers
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=Laporan_Project_" . date('Y-m-d_His') . ".xls");
header("Pragma: no-cache");
header("Expires: 0");

// Excel content
?>
<html xmlns:o="urn:schemas-microsoft-com:office:office" 
      xmlns:x="urn:schemas-microsoft-com:office:excel" 
      xmlns="http://www.w3.org/TR/REC-html40">
<head>
    <meta charset="UTF-8">
    <style>
        table { border-collapse: collapse; width: 100%; }
        th { background-color: #595cf3; color: white; font-weight: bold; padding: 10px; border: 1px solid #000; }
        td { padding: 8px; border: 1px solid #000; }
        .header { background-color: #f0f0f0; font-weight: bold; }
        .subtotal { background-color: #e8f5e9; font-weight: bold; }
        .total { background-color: #fff3e0; font-weight: bold; font-size: 14px; }
        .summary { background-color: #e3f2fd; }
        .holiday { background-color: #ffebee; }
        .weekend { background-color: #fff8e1; }
        .weekday { background-color: #e8eaf6; }
    </style>
</head>
<body>
    <!-- Title -->
    <table>
        <tr>
            <td colspan="7" style="text-align: center; font-size: 20px; font-weight: bold; padding: 20px;">
                LAPORAN ANALYTICS PROJECT<br>
                <span style="font-size: 14px; font-weight: normal;">AyoCuti Leave Management System</span>
            </td>
        </tr>
    </table>

    <br>

    <!-- Employee Info -->
    <table style="width: 50%;">
        <tr>
            <td class="header" width="30%">Nama Karyawan</td>
            <td>: <?= htmlspecialchars($userInfo['name']) ?></td>
        </tr>
        <tr>
            <td class="header">Departemen</td>
            <td>: <?= htmlspecialchars($userInfo['department'] ?? '-') ?></td>
        </tr>
        <tr>
            <td class="header">Jabatan</td>
            <td>: <?= htmlspecialchars($userInfo['jabatan'] ?? '-') ?></td>
        </tr>
        <tr>
            <td class="header">Periode Laporan</td>
            <td>: <?= $project ? htmlspecialchars($project) : 'Semua Project' ?></td>
        </tr>
        <tr>
            <td class="header">Tanggal Export</td>
            <td>: <?= date('d F Y H:i:s') ?></td>
        </tr>
    </table>

    <br>

    <!-- Summary Statistics -->
    <table>
        <tr>
            <th colspan="6" style="text-align: center; font-size: 16px;">RINGKASAN STATISTIK</th>
        </tr>
        <tr class="summary">
            <td style="text-align: center;"><strong>Total Project</strong></td>
            <td style="text-align: center;"><strong>Total Hari</strong></td>
            <td style="text-align: center;"><strong>Hari Kerja</strong></td>
            <td style="text-align: center;"><strong>Weekend</strong></td>
            <td style="text-align: center;"><strong>Libur</strong></td>
            <td style="text-align: center;"><strong>Cuti Didapat</strong></td>
        </tr>
        <tr class="summary">
            <td style="text-align: center; font-size: 16px;"><?= count($projects) ?></td>
            <td style="text-align: center; font-size: 16px;"><?= $totalWorkingDays + $totalWeekendDays + $totalHolidayDays ?></td>
            <td style="text-align: center; font-size: 16px;"><?= $totalWorkingDays ?></td>
            <td style="text-align: center; font-size: 16px;"><?= $totalWeekendDays ?></td>
            <td style="text-align: center; font-size: 16px;"><?= $totalHolidayDays ?></td>
            <td style="text-align: center; font-size: 16px; color: green;">+<?= $totalCutiEarned ?></td>
        </tr>
    </table>

    <br>

    <!-- Project Details -->
    <?php foreach ($projects as $projectName => $rows): 
        $stats = $projectStats[$projectName];
    ?>
    <table>
        <tr>
            <th colspan="6" style="background-color: #1a1b3a; color: white; text-align: left;">
                📁 <?= htmlspecialchars($projectName) ?>
                <span style="float: right; font-weight: normal;">
                    Rp <?= number_format($stats['total'], 0, ',', '.') ?> 
                    | <?= $stats['days'] ?> hari 
                    | +<?= $stats['cuti'] ?> cuti
                </span>
            </th>
        </tr>
        <tr class="header">
            <th width="5%">No</th>
            <th width="15%">Tanggal</th>
            <th width="15%">Hari</th>
            <th width="20%">Keterangan</th>
            <th width="15%">Jenis</th>
            <th width="15%" style="text-align: right;">Fee</th>
        </tr>
        <?php 
        $no = 1;
        $projectGrandTotal = 0;
        foreach ($rows as $row): 
            list($hariKerja, $totalHari, $totalFee, $breakdown) = hitung($conn, $row['tanggal'], $row['tanggal_selesai'], $holidayData);
            $projectGrandTotal += $totalFee;
        ?>
            <tr>
                <td colspan="6" style="background-color: #f5f5f5; font-weight: bold;">
                    Periode: <?= date('d M Y', strtotime($row['tanggal'])) ?> - <?= date('d M Y', strtotime($row['tanggal_selesai'])) ?>
                </td>
            </tr>
            <?php foreach ($breakdown as $d): ?>
            <tr class="<?= strtolower($d['type']) ?>">
                <td><?= $no++ ?></td>
                <td><?= date('d/m/Y', strtotime($d['date'])) ?></td>
                <td><?= $d['day'] ?></td>
                <td><?= $d['type_name'] ?></td>
                <td><?= $d['type'] ?></td>
                <td style="text-align: right;">Rp <?= number_format($d['fee'], 0, ',', '.') ?></td>
            </tr>
            <?php endforeach; ?>
            <tr class="subtotal">
                <td colspan="5" style="text-align: right;"><strong>Subtotal:</strong></td>
                <td style="text-align: right;"><strong>Rp <?= number_format($totalFee, 0, ',', '.') ?></strong></td>
            </tr>
        <?php endforeach; ?>
        <tr class="total">
            <td colspan="5" style="text-align: right;">TOTAL PROJECT:</td>
            <td style="text-align: right; color: #595cf3;">
                <strong>Rp <?= number_format($projectGrandTotal, 0, ',', '.') ?></strong>
            </td>
        </tr>
    </table>
    <br>
    <?php endforeach; ?>

    <!-- Grand Total -->
    <table>
        <tr class="total">
            <td colspan="3" style="text-align: right; font-size: 16px; padding: 15px;">
                <strong>💰 GRAND TOTAL SEMUA PROJECT:</strong>
            </td>
            <td colspan="3" style="text-align: left; font-size: 18px; padding: 15px; color: #595cf3;">
                <strong>Rp <?= number_format($grandTotal, 0, ',', '.') ?></strong>
            </td>
        </tr>
        <tr class="summary">
            <td colspan="3" style="text-align: right; padding: 10px;">
                <strong>Total Cuti Didapat:</strong>
            </td>
            <td colspan="3" style="text-align: left; padding: 10px;">
                <strong style="color: green;">+<?= $totalCutiEarned ?> Hari</strong>
            </td>
        </tr>
        <tr class="summary">
            <td colspan="3" style="text-align: right; padding: 10px;">
                <strong>Sisa Cuti Saat Ini:</strong>
            </td>
            <td colspan="3" style="text-align: left; padding: 10px;">
                <strong style="color: blue;"><?= $saldoLast ?> Hari</strong>
            </td>
        </tr>
    </table>

    <br><br>

    <!-- Footer -->
    <table>
        <tr>
            <td style="text-align: center; font-size: 11px; color: #666; border-top: 1px solid #ccc; padding-top: 10px;">
                Laporan ini dibuat secara otomatis oleh sistem AyoCuti pada <?= date('d F Y H:i:s') ?>.<br>
                Dokumen ini sah dan dapat dipertanggungjawabkan.
            </td>
        </tr>
    </table>
</body>
</html>
