<?php
session_start();
require_once '../config/database.php';

if(!isset($_SESSION['user'])){
    die("Unauthorized");
}

$cuti_id = intval($_GET['id'] ?? 0);

// Debug logging
error_log("Export Lapangan PDF - ID: " . $cuti_id);

// Get lapangan data with employee details and signatures
$cuti_id_escaped = $conn->real_escape_string($cuti_id);
$query = "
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
    WHERE c.id = $cuti_id_escaped
";

$result = $conn->query($query);

if (!$result) {
    die("Database error: " . $conn->error);
}

$cuti = $result->fetch_assoc();

// Debug: Log what we found
if ($cuti) {
    error_log("Found cuti ID: " . $cuti_id . ", Jenis: " . $cuti['jenis']);
} else {
    error_log("No data found for cuti ID: " . $cuti_id);
    // Try to get all lapangan records for debugging
    $debugResult = $conn->query("SELECT id, jenis FROM cuti WHERE LOWER(jenis) = 'lapangan' LIMIT 5");
    while($row = $debugResult->fetch_assoc()) {
        error_log("Available lapangan ID: " . $row['id']);
    }
}

if(!$cuti){
    die("Data lapangan tidak ditemukan. ID: " . $cuti_id);
}

// Check if it's actually a lapangan record
if (strtolower($cuti['jenis']) !== 'lapangan') {
    die("Data ini bukan lapangan. Jenis: " . $cuti['jenis']);
}

// Check permission
$user_role = $_SESSION['user']['role'];
$user_id = $_SESSION['user']['id'];

if($user_role != 'admin' && $user_role != 'atasan' && $cuti['user_id'] != $user_id){
    die("Unauthorized");
}

// Get company settings
$company = $conn->query("SELECT * FROM company_settings LIMIT 1")->fetch_assoc();

// Calculate dates
$start = strtotime($cuti['tanggal']);
$end = strtotime($cuti['tanggal_selesai']);
$totalCalendarDays = round(($end - $start) / 86400 + 1);

// Get holiday data
$holidayFile = __DIR__ . '/holiday_cache.json';
$holidayData = [];
if (file_exists($holidayFile)) {
    $holidayData = json_decode(file_get_contents($holidayFile), true);
}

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

// Calculate daily breakdown with fees
$dailyBreakdown = [];
$current = $start;
$totalFee = 0;

while($current <= $end){
    $date = date("Y-m-d", $current);
    $day = date("N", $current);
    $dayNameEn = date("l", $current);
    $dayName = $dayNames[$dayNameEn] ?? $dayNameEn;
    $dateDisplayEn = date("d F Y", $current);
    $dateDisplay = preg_replace_callback('/[A-Za-z]+/', function($matches) use ($monthNames) {
        return $monthNames[$matches[0]] ?? $matches[0];
    }, $dateDisplayEn);

    $isHoliday = isset($holidayData[$date]);
    $isWeekend = ($day >= 6);

    if($isHoliday){
        $type = "Libur Nasional";
        $fee = 150000;
    } elseif($isWeekend){
        $type = "Akhir Pekan (Weekend)";
        $fee = 150000;
    } else {
        $type = "Hari Kerja (Weekday)";
        $fee = 100000;
    }

    $totalFee += $fee;

    $dailyBreakdown[] = [
        'date' => $dateDisplay,
        'day' => $dayName,
        'type' => $type,
        'fee' => $fee
    ];

    $current = strtotime("+1 day", $current);
}

$kreditCuti = round($cuti['kredit']);

// Fungsi terbilang dalam bahasa Indonesia
function terbilang($angka) {
    $angka = abs($angka);
    $baca = array('', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas');
    $terbilang = '';

    if ($angka < 12) {
        $terbilang = ' ' . $baca[$angka];
    } elseif ($angka < 20) {
        $terbilang = terbilang($angka - 10) . ' Belas';
    } elseif ($angka < 100) {
        $terbilang = terbilang($angka / 10) . ' Puluh' . terbilang($angka % 10);
    } elseif ($angka < 200) {
        $terbilang = ' Seratus' . terbilang($angka - 100);
    } elseif ($angka < 1000) {
        $terbilang = terbilang($angka / 100) . ' Ratus' . terbilang($angka % 100);
    } elseif ($angka < 2000) {
        $terbilang = ' Seribu' . terbilang($angka - 1000);
    } elseif ($angka < 1000000) {
        $terbilang = terbilang($angka / 1000) . ' Ribu' . terbilang($angka % 1000);
    } elseif ($angka < 1000000000) {
        $terbilang = terbilang($angka / 1000000) . ' Juta' . terbilang($angka % 1000000);
    } elseif ($angka < 1000000000000) {
        $terbilang = terbilang($angka / 1000000000) . ' Miliar' . terbilang(fmod($angka, 1000000000));
    } elseif ($angka < 1000000000000000) {
        $terbilang = terbilang($angka / 1000000000000) . ' Triliun' . terbilang(fmod($angka, 1000000000000));
    }

    return $terbilang;
}

// Hitung breakdown statistics
$weekdayCount = 0;
$weekendCount = 0;
$holidayCount = 0;
$weekdayFee = 0;
$weekendHolidayFee = 0;

foreach ($dailyBreakdown as $day) {
    if (strpos($day['type'], 'Hari Kerja') !== false) {
        $weekdayCount++;
        $weekdayFee += $day['fee'];
    } elseif (strpos($day['type'], 'Akhir Pekan') !== false) {
        $weekendCount++;
        $weekendHolidayFee += $day['fee'];
    } else {
        $holidayCount++;
        $weekendHolidayFee += $day['fee'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Dinas Lapangan - <?php echo htmlspecialchars($cuti['employee_name']); ?></title>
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
            padding: 20px;
        }
        
        /* Header */
        .header {
            border-bottom: 3px double #000;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        
        .header-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 10px;
        }
        
        .header-left {
            flex: 1;
        }
        
        .header-center {
            text-align: center;
            flex: 2;
        }
        
        .header-right {
            flex: 1;
            text-align: right;
            font-size: 9pt;
        }
        
        .company-name {
            font-size: 16pt;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 5px;
        }
        
        .company-address {
            font-size: 9pt;
            margin-bottom: 3px;
        }
        
        .company-contact {
            font-size: 9pt;
        }
        
        .form-title {
            text-align: center;
            font-size: 14pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 20px 0;
            text-decoration: underline;
        }
        
        .form-number {
            text-align: center;
            font-size: 10pt;
            margin-bottom: 20px;
        }
        
        /* Employee Info Table */
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        
        .info-table td {
            padding: 5px;
            vertical-align: top;
        }
        
        .info-table td:first-child {
            width: 180px;
        }
        
        .info-table td:nth-child(2) {
            width: 20px;
        }
        
        .label {
            font-weight: normal;
        }
        
        /* Main Content Table */
        .content-table {
            width: 100%;
            border: 1px solid #000;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        
        .content-table th,
        .content-table td {
            border: 1px solid #000;
            padding: 8px;
            text-align: left;
        }
        
        .content-table th {
            background-color: #f0f0f0;
            font-weight: bold;
            text-align: center;
        }
        
        .section-title {
            background-color: #e0e0e0;
            font-weight: bold;
            padding: 8px;
            border: 1px solid #000;
            margin-top: 15px;
            margin-bottom: 10px;
        }
        
        /* Breakdown Table */
        .breakdown-table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
            font-size: 10pt;
        }
        
        .breakdown-table th,
        .breakdown-table td {
            border: 1px solid #000;
            padding: 6px;
            text-align: center;
        }
        
        .breakdown-table th {
            background-color: #f0f0f0;
        }
        
        .breakdown-table .weekday {
            background-color: #e3f2fd;
        }
        
        .breakdown-table .weekend {
            background-color: #fff3e0;
        }
        
        .breakdown-table .holiday {
            background-color: #ffebee;
        }
        
        .text-right {
            text-align: right;
        }
        
        .text-bold {
            font-weight: bold;
        }
        
        /* Signature Section */
        .signature-section {
            margin-top: 40px;
            display: flex;
            justify-content: space-between;
            page-break-inside: avoid;
        }

        .signature-box {
            width: 45%;
            text-align: center;
        }

        .signature-title {
            font-weight: bold;
            margin-bottom: 10px;
        }

        .signature-line {
            display: inline-block;
            min-width: 200px;
            text-align: center;
        }

        .signature-image-container {
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 5px;
        }

        .signature-image {
            max-width: 150px;
            max-height: 50px;
            width: 150px;
            height: 50px;
            object-fit: contain;
            display: block;
            margin: 0 auto;
        }

        .signature-placeholder {
            color: #999;
            font-size: 9pt;
            font-style: italic;
        }

        .signature-name {
            font-weight: bold;
            margin-top: 5px;
            min-height: 20px;
        }

        .signature-nik {
            font-size: 9pt;
            color: #666;
            min-height: 16px;
        }

        /* Approval Section */
        .approval-section {
            margin-top: 30px;
            border: 1px solid #000;
            padding: 15px;
        }
        
        .approval-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .approval-table td {
            padding: 10px;
            border: 1px solid #000;
        }
        
        .approval-header {
            background-color: #f0f0f0;
            font-weight: bold;
            text-align: center;
        }
        
        .approval-status {
            text-align: center;
            padding: 20px;
            font-size: 14pt;
            font-weight: bold;
        }
        
        .status-approved {
            color: #008000;
        }
        
        .status-pending {
            color: #ff8c00;
        }
        
        /* Summary Box */
        .summary-box {
            border: 2px solid #000;
            padding: 15px;
            margin: 20px 0;
            background-color: #f9f9f9;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px dashed #ccc;
        }
        
        .summary-row:last-child {
            border-bottom: none;
            font-weight: bold;
            font-size: 12pt;
            margin-top: 10px;
            padding-top: 10px;
            border-top: 2px solid #000;
        }
        
        /* Footer */
        .footer {
            margin-top: 30px;
            padding-top: 15px;
            border-top: 1px solid #000;
            text-align: center;
            font-size: 9pt;
        }
        
        .watermark {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            font-size: 80pt;
            color: rgba(0,0,0,0.05);
            z-index: -1;
            font-weight: bold;
        }
        
        /* Print Button */
        .no-print {
            text-align: center;
            margin: 20px 0;
        }
        
        .btn-print {
            background: #10b981;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            margin: 5px;
        }
        
        .btn-print:hover {
            background: #059669;
        }
        
        @media print {
            .no-print {
                display: none;
            }
            
            body {
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button class="btn-print" onclick="window.print()">📄 Print / Save as PDF</button>
        <button class="btn-print" onclick="window.close()">✕ Close</button>
    </div>

    <div class="container">
        <?php if ($cuti['status'] == 'approved'): ?>
        <div class="watermark">APPROVED</div>
        <?php elseif ($cuti['status'] == 'pending'): ?>
        <div class="watermark">PENDING</div>
        <?php endif; ?>
        
        <!-- Header -->
        <div class="header">
            <div class="header-top">
                <div class="header-left">
                    <div class="company-name"><?php echo htmlspecialchars($company['company_name'] ?? 'PT. CUTIKU INDONESIA'); ?></div>
                    <div class="company-address"><?php echo htmlspecialchars($company['company_address'] ?? 'Jl. Jendral Sudirman No. 123, Jakarta'); ?></div>
                    <div class="company-contact">
                        Telp: <?php echo htmlspecialchars($company['company_phone'] ?? '(021) 5555-8888'); ?> | 
                        Email: <?php echo htmlspecialchars($company['company_email'] ?? 'hrd@cutiku.co.id'); ?>
                    </div>
                </div>
                <div class="header-right">
                    <div>Form No: LAP/<?php echo date('Ymd', strtotime($cuti['created_at'])); ?>/<?php echo $cuti['id']; ?></div>
                    <div>Tanggal: <?php echo date('d F Y', strtotime($cuti['created_at'])); ?></div>
                </div>
            </div>
        </div>
        
        <!-- Title -->
        <div class="form-title">LAPORAN DINAS LAPANGAN</div>
        <div class="form-number">Karyawan</div>
        
        <!-- Employee Information -->
        <table class="info-table">
            <tr>
                <td class="label">Nama Karyawan</td>
                <td>:</td>
                <td><strong><?php echo htmlspecialchars($cuti['employee_name']); ?></strong></td>
            </tr>
            <tr>
                <td class="label">NIK / Employee ID</td>
                <td>:</td>
                <td><?php echo htmlspecialchars($cuti['nik'] ?? '-'); ?></td>
            </tr>
            <tr>
                <td class="label">Departemen</td>
                <td>:</td>
                <td><?php echo htmlspecialchars($cuti['department'] ?? '-'); ?></td>
            </tr>
            <tr>
                <td class="label">Jabatan</td>
                <td>:</td>
                <td><?php echo htmlspecialchars($cuti['jabatan'] ?? '-'); ?></td>
            </tr>
            <tr>
                <td class="label">Status Karyawan</td>
                <td>:</td>
                <td><?php echo htmlspecialchars($cuti['employee_type'] ?? 'Tetap'); ?></td>
            </tr>
            <tr>
                <td class="label">Tanggal Bergabung</td>
                <td>:</td>
                <td><?php echo $cuti['join_date'] ? date('d F Y', strtotime($cuti['join_date'])) : '-'; ?></td>
            </tr>
            <tr>
                <td class="label">No. Telepon</td>
                <td>:</td>
                <td><?php echo htmlspecialchars($cuti['phone'] ?? '-'); ?></td>
            </tr>
        </table>
        
        <!-- Lapangan Information -->
        <div class="section-title">I. INFORMASI DINAS LAPANGAN</div>
        
        <table class="content-table">
            <tr>
                <th style="width: 30%;">Jenis Kegiatan</th>
                <td><strong>Dinas Lapangan</strong></td>
            </tr>
            <tr>
                <th>Periode Lapangan</th>
                <td>
                    Dari: <strong><?php echo date('d F Y', strtotime($cuti['tanggal'])); ?></strong><br>
                    Sampai: <strong><?php echo date('d F Y', strtotime($cuti['tanggal_selesai'])); ?></strong>
                </td>
            </tr>
            <tr>
                <th>Total Hari</th>
                <td><strong><?php echo $totalCalendarDays; ?> (<?php echo $totalCalendarDays == 1 ? 'satu' : ($totalCalendarDays == 2 ? 'dua' : ($totalCalendarDays == 3 ? 'tiga' : $totalCalendarDays)) ?>) hari kalender</strong></td>
            </tr>
            <tr>
                <th>Project / Kegiatan</th>
                <td><?php echo nl2br(htmlspecialchars($cuti['keterangan'] ?? '-')); ?></td>
            </tr>
            <tr>
                <th>Kredit Cuti Didapat</th>
                <td><strong style="color: #008000; font-size: 12pt;">+<?php echo $kreditCuti; ?> hari cuti</strong></td>
            </tr>
            <tr>
                <th>Status</th>
                <td>
                    <span style="padding: 5px 15px; background: <?php echo $cuti['status'] == 'approved' ? '#d4edda' : '#fff3cd'; ?>; border: 1px solid <?php echo $cuti['status'] == 'approved' ? '#28a745' : '#ffc107'; ?>; border-radius: 4px; font-weight: bold;">
                        <?php echo strtoupper($cuti['status']); ?>
                    </span>
                </td>
            </tr>
        </table>
        
        <!-- Daily Breakdown -->
        <div class="section-title">II. RINCIAN HARIAN DAN FEE</div>
        
        <table class="breakdown-table">
            <thead>
                <tr>
                    <th style="width: 8%;">No</th>
                    <th style="width: 22%;">Tanggal</th>
                    <th style="width: 20%;">Hari</th>
                    <th style="width: 25%;">Tipe Hari</th>
                    <th style="width: 25%;">Fee Harian</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $weekdayCount = 0;
                $weekendCount = 0;
                $holidayCount = 0;
                $weekdayFee = 0;
                $weekendHolidayFee = 0;
                
                foreach ($dailyBreakdown as $i => $day): 
                    $class = '';
                    if (strpos($day['type'], 'Hari Kerja') !== false) {
                        $class = 'weekday';
                        $weekdayCount++;
                        $weekdayFee += $day['fee'];
                    } elseif (strpos($day['type'], 'Akhir Pekan') !== false) {
                        $class = 'weekend';
                        $weekendCount++;
                        $weekendHolidayFee += $day['fee'];
                    } else {
                        $class = 'holiday';
                        $holidayCount++;
                        $weekendHolidayFee += $day['fee'];
                    }
                ?>
                <tr class="<?php echo $class; ?>">
                    <td><?php echo ($i + 1); ?></td>
                    <td><?php echo $day['date']; ?></td>
                    <td><?php echo $day['day']; ?></td>
                    <td><?php echo $day['type']; ?></td>
                    <td class="text-right">Rp <?php echo number_format($day['fee'], 0, ',', '.'); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr style="background-color: #e0e0e0; font-weight: bold;">
                    <td colspan="4" class="text-right">Subtotal Hari Kerja (Rp 100.000):</td>
                    <td class="text-right"><?php echo $weekdayCount; ?> hari × Rp 100.000</td>
                </tr>
                <tr style="background-color: #e0e0e0; font-weight: bold;">
                    <td colspan="4" class="text-right">Subtotal Weekend/Libur (Rp 150.000):</td>
                    <td class="text-right"><?php echo ($weekendCount + $holidayCount); ?> hari × Rp 150.000</td>
                </tr>
                <tr style="background-color: #c0c0c0; font-weight: bold; font-size: 11pt;">
                    <td colspan="4" class="text-right">TOTAL FEE LAPANGAN:</td>
                    <td class="text-right">Rp <?php echo number_format($totalFee, 0, ',', '.'); ?></td>
                </tr>
                <tr style="background-color: #c0c0c0; font-weight: bold; font-size: 10pt;">
                    <td colspan="4" class="text-right">Terbilang:</td>
                    <td class="text-right"><em><?php echo ucwords(terbilang($totalFee)); ?> Rupiah</em></td>
                </tr>
            </tfoot>
        </table>
        
        <!-- Summary Box -->
        <div class="summary-box">
            <h3 style="margin-bottom: 15px; color: #1976d2;">📊 RINGKASAN DINAS LAPANGAN</h3>
            <div class="summary-row">
                <span>Total Hari Kalender:</span>
                <span><strong><?php echo $totalCalendarDays; ?> hari</strong></span>
            </div>
            <div class="summary-row">
                <span>Hari Kerja (Rp 100.000):</span>
                <span><?php echo $weekdayCount; ?> hari</span>
            </div>
            <div class="summary-row">
                <span>Akhir Pekan (Rp 150.000):</span>
                <span><?php echo $weekendCount; ?> hari</span>
            </div>
            <div class="summary-row">
                <span>Libur Nasional (Rp 150.000):</span>
                <span><?php echo $holidayCount; ?> hari</span>
            </div>
            <div class="summary-row" style="border-bottom: 2px solid #2196f3;">
                <span>Cuti Didapat:</span>
                <span><strong style="color: #008000;">+<?php echo $kreditCuti; ?> hari</strong></span>
            </div>
            <div class="summary-row" style="background-color: #e8f5e9; padding: 10px; border-radius: 4px; margin-top: 10px;">
                <span style="font-size: 12pt;">💰 Total Fee Lapangan:</span>
                <span><strong style="color: #008000; font-size: 12pt;">Rp <?php echo number_format($totalFee, 0, ',', '.'); ?></strong></span>
            </div>
            <div class="summary-row" style="font-style: italic; font-size: 9pt; color: #666;">
                <span>Terbilang:</span>
                <span><em><?php echo ucwords(strtolower(terbilang($totalFee))); ?> Rupiah</em></span>
            </div>
        </div>
        
        <!-- Approval Section -->
        <div class="section-title">III. PERSETUJUAN</div>

        <div class="approval-section">
            <table class="approval-table">
                <tr>
                    <td class="approval-header" colspan="2">STATUS LAPORAN</td>
                </tr>
                <tr>
                    <td colspan="2" class="approval-status <?php echo 'status-' . $cuti['status']; ?>">
                        <?php echo strtoupper($cuti['status']); ?>
                    </td>
                </tr>
                <?php if ($cuti['status'] == 'approved' && $cuti['approved_by']): ?>
                <tr>
                    <td style="width: 50%;">Disetujui Oleh:</td>
                    <td><strong><?php echo htmlspecialchars($cuti['approved_by_name']); ?></strong></td>
                </tr>
                <tr>
                    <td>Jabatan:</td>
                    <td><?php echo htmlspecialchars($cuti['approved_by_jabatan'] ?? '-'); ?></td>
                </tr>
                <tr>
                    <td>Tanggal Approval:</td>
                    <td><?php echo formatDateIndonesian($cuti['created_at'], $monthNames); ?> WIB</td>
                </tr>
                <?php elseif ($cuti['status'] == 'pending'): ?>
                <tr>
                    <td colspan="2" style="text-align: center; padding: 15px;">
                        ⏳ Menunggu persetujuan dari Atasan / HRD
                    </td>
                </tr>
                <?php endif; ?>
            </table>
        </div>
        
        <!-- Signature Section -->
        <div class="signature-section">
            <div class="signature-box">
                <div class="signature-title">Pelapor,</div>
                <div class="signature-line">
                    <div class="signature-image-container">
                        <?php if (!empty($cuti['employee_signature'])): ?>
                        <img src="<?php echo $cuti['employee_signature']; ?>" alt="Tanda Tangan" class="signature-image">
                        <?php else: ?>
                        <div class="signature-placeholder">(Tidak ada tanda tangan)</div>
                        <?php endif; ?>
                    </div>
                    <div class="signature-name"><?php echo htmlspecialchars($cuti['employee_name']); ?></div>
                    <div class="signature-nik">NIK: <?php echo htmlspecialchars($cuti['nik'] ?? '-'); ?></div>
                </div>
            </div>

            <?php if ($cuti['status'] == 'approved' && $cuti['approved_by']): ?>
            <div class="signature-box">
                <div class="signature-title">Menyetujui,</div>
                <div class="signature-line">
                    <div class="signature-image-container">
                        <?php if (!empty($cuti['approver_signature'])): ?>
                        <img src="<?php echo $cuti['approver_signature']; ?>" alt="Tanda Tangan" class="signature-image">
                        <?php else: ?>
                        <div class="signature-placeholder">(Tidak ada tanda tangan)</div>
                        <?php endif; ?>
                    </div>
                    <div class="signature-name"><?php echo htmlspecialchars($cuti['approved_by_name']); ?></div>
                    <div class="signature-nik"><?php echo htmlspecialchars($cuti['approved_by_jabatan'] ?? '-'); ?></div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Additional Information -->
        <div class="section-title">IV. INFORMASI TAMBAHAN</div>
        <div class="info-box" style="background: #f9f9f9; border: 1px solid #ddd; padding: 15px; margin-top: 15px; border-radius: 4px;">
            <p style="margin-bottom: 10px;"><strong>Catatan:</strong></p>
            <ul style="margin: 0; padding-left: 20px; line-height: 1.6;">
                <li>Laporan ini dibuat secara otomatis oleh sistem Cutiku</li>
                <li>Fee lapangan dihitung berdasarkan hari kerja (Rp 100.000) dan weekend/libur (Rp 150.000)</li>
                <li>Kredit cuti dihitung 1 hari untuk setiap 10 hari kerja lapangan</li>
                <li>Dokumen ini sah dan dapat dipertanggungjawabkan</li>
            </ul>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p><strong><?php echo htmlspecialchars($company['company_name'] ?? 'PT. CUTIKU INDONESIA'); ?></strong></p>
            <p><?php echo htmlspecialchars($company['company_address'] ?? ''); ?></p>
            <p>Telp: <?php echo htmlspecialchars($company['company_phone'] ?? '-'); ?> | Email: <?php echo htmlspecialchars($company['company_email'] ?? '-'); ?></p>
            <p style="margin-top: 10px; font-size: 9pt; color: #666;">
                Dokumen ini dicetak pada: <?php echo formatDateIndonesian(date('Y-m-d H:i:s'), $monthNames); ?> WIB
            </p>
            <p style="margin-top: 5px; font-style: italic; font-size: 9pt; color: #999;">
                <?php echo htmlspecialchars($company['footer_text'] ?? 'Formulir ini adalah dokumen resmi perusahaan'); ?>
            </p>
        </div>
    </div>

    <script>
        // Auto print dialog (optional)
        // window.onload = function() { window.print(); }
    </script>
</body>
</html>
