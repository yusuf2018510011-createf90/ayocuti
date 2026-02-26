<?php
/**
 * Export Project PDF - Enhanced Version
 * Professional layout with complete analytics
 * 
 * DIRECT PDF GENERATION using Dompdf
 */
session_start();
require_once '../config/database.php';
require_once '../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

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

// Start output buffering to capture HTML for PDF
ob_start();

// Indonesian day names
$dayNames = [
    'Monday' => 'Senin',
    'Tuesday' => 'Selasa',
    'Wednesday' => 'Rabu',
    'Thursday' => 'Kamis',
    'Friday' => 'Jumat',
    'Saturday' => 'Sabtu',
    'Sunday' => 'Minggu'
];

// Indonesian month names
$monthNames = [
    'January' => 'Januari',
    'February' => 'Februari',
    'March' => 'Maret',
    'April' => 'April',
    'May' => 'Mei',
    'June' => 'Juni',
    'July' => 'Juli',
    'August' => 'Agustus',
    'September' => 'September',
    'October' => 'Oktober',
    'November' => 'November',
    'December' => 'Desember'
];

// Function to format date in Indonesian
function formatDateIndonesian($dateString, $monthNames) {
    if (!$dateString) return '-';
    $dateEn = date("d F Y", strtotime($dateString));
    return preg_replace_callback('/[A-Za-z]+/', function($matches) use ($monthNames) {
        return $monthNames[$matches[0]] ?? $matches[0];
    }, $dateEn);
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

function hitung($conn, $start, $end, $holidayData, $dayNames, $monthNames) {
    $current = strtotime($start);
    $last = strtotime($end);
    $hariKerja = 0;
    $totalHari = 0;
    $totalFee = 0;
    $breakdown = [];

    while ($current <= $last) {
        $date = date("Y-m-d", $current);
        $day = date("N", $current);
        $dayNameEn = date("l", $current);
        $dayName = $dayNames[$dayNameEn] ?? $dayNameEn;
        $dateDisplayEn = date("d F Y", $current);
        $dateDisplay = preg_replace_callback('/[A-Za-z]+/', function($matches) use ($monthNames) {
            return $monthNames[$matches[0]] ?? $matches[0];
        }, $dateDisplayEn);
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
            'date' => $dateDisplay,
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
        list($hariKerja, $totalHari, $totalFee, $breakdown) = hitung($conn, $row['tanggal'], $row['tanggal_selesai'], $holidayData, $dayNames, $monthNames);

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
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Project - <?= htmlspecialchars($userInfo['name']) ?></title>
    <style>
        @page {
            size: A4;
            margin: 2cm;
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 11pt;
            line-height: 1.4;
            color: #000;
        }
        .container {
            max-width: 210mm;
            margin: 0 auto;
        }
        .header {
            border-bottom: 3px double #000;
            padding-bottom: 15px;
            margin-bottom: 20px;
            text-align: center;
        }
        .header h1 {
            font-size: 18pt;
            font-weight: bold;
            margin-bottom: 5px;
            text-transform: uppercase;
        }
        .header h2 {
            font-size: 12pt;
            font-weight: normal;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            border: 1px solid #000;
        }
        .info-table td {
            padding: 8px;
            border: 1px solid #000;
        }
        .info-table .label {
            font-weight: bold;
            width: 25%;
            background: #f0f0f0;
        }
        .summary-box {
            border: 2px solid #000;
            padding: 15px;
            margin-bottom: 20px;
            background: #f9f9f9;
        }
        .summary-grid {
            display: table;
            width: 100%;
        }
        .summary-row {
            display: table-row;
        }
        .summary-item {
            display: table-cell;
            width: 25%;
            text-align: center;
            border: 1px solid #ccc;
            padding: 10px;
        }
        .summary-item .value {
            font-size: 16pt;
            font-weight: bold;
            display: block;
        }
        .summary-item .label {
            font-size: 9pt;
            text-transform: uppercase;
            display: block;
            margin-top: 5px;
        }
        .project-section {
            margin-bottom: 25px;
            border: 1px solid #000;
            page-break-inside: avoid;
        }
        .project-header {
            background: #333;
            color: #fff;
            padding: 10px 15px;
        }
        .project-header h3 {
            margin: 0;
            font-size: 14pt;
            font-weight: bold;
            margin-bottom: 8px;
        }
        .project-stats {
            font-size: 9pt;
            display: table;
            width: 100%;
        }
        .project-stats-row {
            display: table-row;
        }
        .project-stat-item {
            display: table-cell;
            width: 25%;
            text-align: center;
            border-right: 1px solid #666;
        }
        .project-stat-item:last-child {
            border-right: none;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        .data-table th {
            background: #f0f0f0;
            padding: 8px;
            text-align: left;
            font-weight: bold;
            border: 1px solid #000;
            font-size: 10pt;
        }
        .data-table td {
            padding: 6px;
            border: 1px solid #000;
            font-size: 9pt;
        }
        .data-table tr:nth-child(even) {
            background: #f9f9f9;
        }
        .data-table .subtotal {
            background: #e0e0e0;
            font-weight: bold;
        }
        .data-table .subtotal td {
            border: 1px solid #000;
            padding: 10px;
        }
        .grand-total {
            border: 2px solid #000;
            padding: 15px;
            margin-top: 20px;
            background: #f9f9f9;
        }
        .grand-total-row {
            display: table;
            width: 100%;
            margin-bottom: 8px;
        }
        .grand-total-row .label {
            display: table-cell;
            width: 60%;
            font-weight: bold;
            font-size: 11pt;
        }
        .grand-total-row .value {
            display: table-cell;
            text-align: right;
            font-weight: bold;
            font-size: 12pt;
        }
        .footer {
            margin-top: 30px;
            padding-top: 15px;
            border-top: 1px solid #000;
            text-align: center;
            font-size: 9pt;
        }
        .footer p {
            margin-bottom: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>LAPORAN ANALYTICS PROJECT</h1>
            <h2>AyoCuti Leave Management System</h2>
        </div>

        <!-- Employee Info -->
        <table class="info-table">
            <tr>
                <td class="label">Nama Karyawan</td>
                <td><?= htmlspecialchars($userInfo['name']) ?></td>
                <td class="label">Tanggal Export</td>
                <td><?= formatDateIndonesian(date('Y-m-d H:i:s'), $monthNames) ?></td>
            </tr>
            <tr>
                <td class="label">Departemen</td>
                <td><?= htmlspecialchars($userInfo['department'] ?? '-') ?></td>
                <td class="label">Periode</td>
                <td><?= $project ? htmlspecialchars($project) : 'Semua Project' ?></td>
            </tr>
            <tr>
                <td class="label">Jabatan</td>
                <td><?= htmlspecialchars($userInfo['jabatan'] ?? '-') ?></td>
            </tr>
        </table>

        <!-- Summary Statistics -->
        <div class="summary-box">
            <div class="summary-grid">
                <div class="summary-row">
                    <div class="summary-item">
                        <span class="value"><?= count($projects) ?></span>
                        <span class="label">Total Project</span>
                    </div>
                    <div class="summary-item">
                        <span class="value"><?= number_format($grandTotal / 1000000, 1) ?> Juta</span>
                        <span class="label">Total Fee</span>
                    </div>
                    <div class="summary-item">
                        <span class="value">+<?= $totalCutiEarned ?></span>
                        <span class="label">Cuti Didapat</span>
                    </div>
                    <div class="summary-item">
                        <span class="value"><?= $saldoLast ?> Hari</span>
                        <span class="label">Sisa Cuti</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Project Details -->
        <?php foreach ($projects as $projectName => $rows):
            $stats = $projectStats[$projectName];
        ?>
        <div class="project-section">
            <div class="project-header">
                <h3><?= htmlspecialchars($projectName) ?></h3>
                <div class="project-stats">
                    <div class="project-stats-row">
                        <div class="project-stat-item"><?= count($rows) ?> Periode</div>
                        <div class="project-stat-item"><?= round($stats['days']) ?> Hari</div>
                        <div class="project-stat-item">+<?= round($stats['cuti']) ?> Cuti</div>
                        <div class="project-stat-item">Rp <?= number_format($stats['total'], 0, ',', '.') ?></div>
                    </div>
                </div>
            </div>

            <?php foreach ($rows as $row):
                list($hariKerja, $totalHari, $totalFee, $breakdown) = hitung($conn, $row['tanggal'], $row['tanggal_selesai'], $holidayData, $dayNames, $monthNames);
            ?>
            <table class="data-table">
                <tr>
                    <td colspan="6" style="font-weight: bold; padding: 8px; background: #f0f0f0; border: 1px solid #000;">
                        Periode: <?= date('d/m/Y', strtotime($row['tanggal'])) ?> s/d <?= date('d/m/Y', strtotime($row['tanggal_selesai'])) ?>
                    </td>
                </tr>
                <tr>
                    <th width="5%">No</th>
                    <th width="15%">Tanggal</th>
                    <th width="15%">Hari</th>
                    <th width="25%">Keterangan</th>
                    <th width="15%">Jenis</th>
                    <th width="25%" style="text-align: right;">Fee</th>
                </tr>
                <?php
                $no = 1;
                foreach ($breakdown as $d):
                ?>
                <tr>
                    <td style="text-align: center;"><?= $no++ ?></td>
                    <td><?= date('d/m/Y', strtotime($d['date'])) ?></td>
                    <td><?= $d['day'] ?></td>
                    <td><?= $d['type_name'] ?></td>
                    <td><?= $d['type'] ?></td>
                    <td style="text-align: right;">Rp <?= number_format($d['fee'], 0, ',', '.') ?></td>
                </tr>
                <?php endforeach; ?>
                <tr class="subtotal">
                    <td colspan="5" style="text-align: right; padding: 10px;">Subtotal:</td>
                    <td style="text-align: right; padding: 10px;">Rp <?= number_format($totalFee, 0, ',', '.') ?></td>
                </tr>
            </table>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>

        <!-- Grand Total -->
        <div class="grand-total">
            <div class="grand-total-row">
                <span class="label">GRAND TOTAL SEMUA PROJECT:</span>
                <span class="value">Rp <?= number_format($grandTotal, 0, ',', '.') ?></span>
            </div>
            <div class="grand-total-row">
                <span class="label">Total Cuti Didapat:</span>
                <span class="value">+<?= round($totalCutiEarned) ?> Hari</span>
            </div>
            <div class="grand-total-row">
                <span class="label">Sisa Cuti Saat Ini:</span>
                <span class="value"><?= round($saldoLast) ?> Hari</span>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p><strong>AyoCuti Leave Management System</strong></p>
            <p>Laporan ini dibuat secara otomatis dan sah untuk digunakan.</p>
            <p>Dicetak pada: <?= formatDateIndonesian(date('Y-m-d H:i:s'), $monthNames) ?></p>
        </div>
    </div>
</body>
</html>
<?php
// Generate PDF using Dompdf
$html = ob_get_clean();

// Configure Dompdf options
$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true);
$options->set('defaultFont', 'Times New Roman');
$options->set('defaultPaperSize', 'A4');
$options->set('defaultPaperOrientation', 'portrait');

// Create Dompdf instance
$dompdf = new Dompdf($options);

// Load HTML content
$dompdf->loadHtml($html);

// Render PDF
$dompdf->render();

// Get user info for filename
$userStmt = $conn->prepare("SELECT name FROM users WHERE id = ?");
$userStmt->bind_param("i", $user_id);
$userStmt->execute();
$userData = $userStmt->get_result()->fetch_assoc();
$userStmt->close();

$filename = "Laporan_Project_" . preg_replace('/[^A-Za-z0-9]/', '_', $userInfo['name']) . "_" . date('Ymd_His') . ".pdf";

// Output PDF (download)
$dompdf->stream($filename, [
    "Attachment" => true,
    "compress" => true
]);
exit;
?>
