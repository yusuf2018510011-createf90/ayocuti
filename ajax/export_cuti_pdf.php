<?php
/**
 * Export Cuti PDF
 * Fixed: IDOR vulnerability, proper authorization checks
 */
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user'])) {
    http_response_code(401);
    die("Unauthorized");
}

$cuti_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$cuti_id || $cuti_id <= 0) {
    http_response_code(400);
    die("Invalid ID");
}

// Get cuti data with employee details and signatures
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

if (!$cuti) {
    http_response_code(404);
    die("Data tidak ditemukan");
}

// Check permission - IDOR FIX
$user_role = $_SESSION['user']['role'];
$user_id = $_SESSION['user']['id'];

// Only allow: admin, atasan, or the owner of the leave request
if ($user_role != 'admin' && $user_role != 'atasan' && $cuti['user_id'] != $user_id) {
    http_response_code(403);
    die("Unauthorized - You can only access your own leave records");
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

// Calculate working days breakdown
$workingDaysBreakdown = [];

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

$current = $start;
while ($current <= $end) {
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

    if ($isHoliday) {
        $type = "Libur Nasional";
        $fee = 0;
    } elseif ($isWeekend) {
        $type = "Akhir Pekan";
        $fee = 0;
    } else {
        $type = "Hari Kerja";
        $fee = 1;
    }

    $workingDaysBreakdown[] = [
        'date' => $dateDisplay,
        'day' => $dayName,
        'type' => $type,
        'is_working' => !$isHoliday && !$isWeekend
    ];

    $current = strtotime("+1 day", $current);
}

$totalWorkingDays = $cuti['total_working_days'] ?? $cuti['debit'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form Permohonan Cuti - <?php echo htmlspecialchars($cuti['employee_name']); ?></title>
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

        .breakdown-table .working-day {
            background-color: #e8f5e9;
        }

        .breakdown-table .non-working {
            background-color: #ffebee;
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

        .signature-image {
            max-width: 150px;
            max-height: 50px;
            width: 150px;
            height: 50px;
            object-fit: contain;
            margin-bottom: 5px;
            display: block;
            margin-left: auto;
            margin-right: auto;
        }

        .signature-image-container {
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 5px;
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

        .status-rejected {
            color: #ff0000;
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
            background: #595cf3;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            margin: 5px;
        }

        .btn-print:hover {
            background: #4a4dcf;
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
                    <div>Form No: CUTI/<?php echo date('Ymd', strtotime($cuti['created_at'])); ?>/<?php echo $cuti['id']; ?></div>
                    <div>Tanggal: <?php echo formatDateIndonesian($cuti['created_at'], $monthNames); ?></div>
                </div>
            </div>
        </div>

        <!-- Title -->
        <div class="form-title">FORMULIR PERMOHONAN CUTI</div>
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
                <td><?php echo formatDateIndonesian($cuti['join_date'], $monthNames); ?></td>
            </tr>
            <tr>
                <td class="label">No. Telepon</td>
                <td>:</td>
                <td><?php echo htmlspecialchars($cuti['phone'] ?? '-'); ?></td>
            </tr>
        </table>

        <!-- Leave Information -->
        <div class="section-title">I. INFORMASI CUTI</div>

        <table class="content-table">
            <tr>
                <th style="width: 30%;">Jenis Cuti</th>
                <td>
                    <strong><?php echo htmlspecialchars($cuti['jenis']); ?></strong>
                    <?php if ($cuti['jenis'] == 'Cuti'): ?>
                        <br><small>(Cuti Tahunan)</small>
                    <?php else: ?>
                        <br><small>(Dinas Lapangan)</small>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <th>Periode Cuti</th>
                <td>
                    Dari: <strong><?php echo formatDateIndonesian($cuti['tanggal'], $monthNames); ?></strong><br>
                    Sampai: <strong><?php echo formatDateIndonesian($cuti['tanggal_selesai'], $monthNames); ?></strong>
                </td>
            </tr>
            <tr>
                <th>Total Hari Kalender</th>
                <td><strong><?php echo $totalCalendarDays; ?> hari</strong></td>
            </tr>
            <tr>
                <th>Total Hari Kerja</th>
                <td><strong><?php echo $totalWorkingDays; ?> hari</strong></td>
            </tr>
            <?php if ($cuti['jenis'] == 'Lapangan'): ?>
            <tr>
                <th>Kredit Cuti Didapat</th>
                <td><strong>+<?php echo $cuti['kredit']; ?> hari</strong></td>
            </tr>
            <?php else: ?>
            <tr>
                <th>Debit Cuti Digunakan</th>
                <td><strong>-<?php echo $cuti['debit']; ?> hari</strong></td>
            </tr>
            <tr>
                <th>Saldo Cuti Setelahnya</th>
                <td><strong><?php echo $cuti['saldo']; ?> hari</strong></td>
            </tr>
            <?php endif; ?>
            <tr>
                <th>Keterangan / Tujuan</th>
                <td><?php echo nl2br(htmlspecialchars($cuti['keterangan'] ?? '-')); ?></td>
            </tr>
            <tr>
                <th>Catatan</th>
                <td><?php echo nl2br(htmlspecialchars($cuti['notes'] ?? '-')); ?></td>
            </tr>
        </table>

        <!-- Working Days Breakdown (only for Cuti) -->
        <?php if ($cuti['jenis'] == 'Cuti'): ?>
        <div class="section-title">II. RINCIAN HARI CUTI</div>

        <table class="breakdown-table">
            <thead>
                <tr>
                    <th style="width: 10%;">No</th>
                    <th style="width: 25%;">Tanggal</th>
                    <th style="width: 25%;">Hari</th>
                    <th style="width: 25%;">Keterangan</th>
                    <th style="width: 15%;">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $no = 1;
                $workingCount = 0;
                foreach ($workingDaysBreakdown as $day):
                    $workingCount += $day['is_working'] ? 1 : 0;
                ?>
                <tr class="<?php echo $day['is_working'] ? 'working-day' : 'non-working'; ?>">
                    <td><?php echo $no++; ?></td>
                    <td><?php echo $day['date']; ?></td>
                    <td><?php echo $day['day']; ?></td>
                    <td><?php echo $day['type']; ?></td>
                    <td>
                        <?php if ($day['is_working']): ?>
                            <strong>✓ Cuti</strong>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <tr style="background-color: #e0e0e0; font-weight: bold;">
                    <td colspan="4" style="text-align: right;">Total Hari Cuti:</td>
                    <td><?php echo $workingCount; ?> hari</td>
                </tr>
            </tbody>
        </table>
        <?php endif; ?>

        <!-- Approval Section -->
        <div class="section-title">III. PERSETUJUAN</div>

        <div class="approval-section">
            <table class="approval-table">
                <tr>
                    <td class="approval-header" colspan="2">STATUS PERMOHONAN</td>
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
                        Menunggu persetujuan dari Atasan / HRD
                    </td>
                </tr>
                <?php endif; ?>
            </table>
        </div>

        <!-- Signature Section -->
        <div class="signature-section">
            <div class="signature-box">
                <div class="signature-title">Pemohon,</div>
                <div class="signature-line">
                    <div class="signature-image-container">
                        <?php if (!empty($cuti['employee_signature'])): ?>
                        <img src="<?php echo htmlspecialchars($cuti['employee_signature']); ?>" alt="Tanda Tangan" class="signature-image">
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
                        <img src="<?php echo htmlspecialchars($cuti['approver_signature']); ?>" alt="Tanda Tangan" class="signature-image">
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

        <!-- Footer -->
        <div class="footer">
            <p><strong><?php echo htmlspecialchars($company['company_name'] ?? 'PT. CUTIKU INDONESIA'); ?></strong></p>
            <p><?php echo htmlspecialchars($company['company_address'] ?? ''); ?></p>
            <p>Dokumen ini dicetak pada: <?php echo formatDateIndonesian(date('Y-m-d H:i:s'), $monthNames); ?> WIB</p>
            <p style="margin-top: 10px; font-style: italic;">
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
