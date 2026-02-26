<?php
require_once 'config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$user = $_SESSION['user'];
$role = $user['role'];

// Get filter parameters
$filterPeriod = $_GET['period'] ?? 'all'; // all, this_month, last_month, this_year, custom
$filterProject = $_GET['project'] ?? '';
$filterStartDate = $_GET['start_date'] ?? date('Y-01-01');
$filterEndDate = $_GET['end_date'] ?? date('Y-12-31');

/* ================= USER TAB ================= */
if ($role == 'admin' || $role == 'atasan') {
    $users = $conn->query("SELECT id, name, profile_photo, role FROM users WHERE role = 'member' ORDER BY name ASC");
    $active_user = isset($_GET['user']) ? intval($_GET['user']) : ($users->num_rows > 0 ? $users->fetch_assoc()['id'] : 0);
    $users->data_seek(0);
} else {
    $active_user = $user['id'];
}

/* ================= HOLIDAY CHECK ================= */
function isHoliday($conn, $date) {
    $stmt = $conn->prepare("SELECT * FROM holidays WHERE holiday_date = ?");
    $stmt->bind_param("s", $date);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $holiday = $result->fetch_assoc();
        $stmt->close();
        $name = $holiday['holiday_name'] ?? $holiday['name'] ?? $holiday['keterangan'] ?? 'Libur Nasional';
        return ['is_holiday' => true, 'name' => $name];
    }
    $stmt->close();

    $holidayFile = __DIR__ . '/../ajax/holiday_cache.json';
    if (file_exists($holidayFile)) {
        $holidayData = json_decode(file_get_contents($holidayFile), true);
        if (isset($holidayData[$date])) {
            return ['is_holiday' => true, 'name' => $holidayData[$date]];
        }
    }

    return ['is_holiday' => false, 'name' => ''];
}

/* ================= BREAKDOWN ================= */
function breakdown($conn, $start, $end) {
    $data = [];
    $current = strtotime($start);
    $last = strtotime($end);

    while ($current <= $last) {
        $date = date("Y-m-d", $current);
        $day = date("N", $current);
        $dayName = date("l", $current);

        $holidayInfo = isHoliday($conn, $date);

        if ($holidayInfo['is_holiday']) {
            $fee = 150000;
            $type = "Holiday";
            $typeName = $holidayInfo['name'];
            $badgeClass = "badge-danger";
            $icon = "🎉";
        } elseif ($day >= 6) {
            $fee = 150000;
            $type = "Weekend";
            $typeName = $dayName;
            $badgeClass = "badge-warning";
            $icon = "📅";
        } else {
            $fee = 100000;
            $type = "Weekday";
            $typeName = $dayName;
            $badgeClass = "badge-primary";
            $icon = "💼";
        }

        $data[] = [
            "date" => $date,
            "type" => $type,
            "type_name" => $typeName,
            "fee" => $fee,
            "badge_class" => $badgeClass,
            "icon" => $icon
        ];
        $current = strtotime("+1 day", $current);
    }

    return $data;
}

/* ================= MAIN QUERY WITH FILTERS ================= */
$query = "
    SELECT * FROM cuti
    WHERE user_id = ?
    AND status = 'approved'
    AND LOWER(jenis) NOT LIKE '%cuti%'
";

$params = [$active_user];
$types = "i";

if ($filterPeriod === 'custom' && !empty($filterStartDate) && !empty($filterEndDate)) {
    $query .= " AND tanggal >= ? AND tanggal_selesai <= ?";
    $params[] = $filterStartDate;
    $params[] = $filterEndDate;
    $types .= "ss";
} elseif ($filterPeriod === 'this_month') {
    $query .= " AND MONTH(tanggal) = MONTH(CURRENT_DATE()) AND YEAR(tanggal) = YEAR(CURRENT_DATE())";
} elseif ($filterPeriod === 'last_month') {
    $query .= " AND MONTH(tanggal) = MONTH(CURRENT_DATE() - INTERVAL 1 MONTH) AND YEAR(tanggal) = YEAR(CURRENT_DATE())";
} elseif ($filterPeriod === 'this_year') {
    $query .= " AND YEAR(tanggal) = YEAR(CURRENT_DATE())";
}

if (!empty($filterProject)) {
    $query .= " AND keterangan = ?";
    $params[] = $filterProject;
    $types .= "s";
}

$query .= " ORDER BY tanggal DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

/* ================= GROUP BY PROJECT ================= */
$projects = [];
while ($row = $result->fetch_assoc()) {
    $projectName = $row['keterangan'] ?: 'Tanpa Project';
    $projects[$projectName][] = $row;
}

/* ================= CALCULATE STATISTICS ================= */
$totalProjectCount = count($projects);
$grandTotal = 0;
$totalWorkingDays = 0;
$totalWeekendDays = 0;
$totalHolidayDays = 0;
$totalCutiEarned = 0;
$monthlyData = [];
$projectStats = [];

foreach ($projects as $projectName => $rows) {
    $projectTotal = 0;
    $projectDays = 0;
    
    foreach ($rows as $row) {
        $bd = breakdown($conn, $row['tanggal'], $row['tanggal_selesai']);
        $feeTotal = 0;
        
        foreach ($bd as $d) {
            $feeTotal += $d['fee'];
            $projectDays++;
            
            if ($d['type'] === 'Weekday') $totalWorkingDays++;
            elseif ($d['type'] === 'Weekend') $totalWeekendDays++;
            elseif ($d['type'] === 'Holiday') $totalHolidayDays++;
            
            // Monthly aggregation
            $month = date('Y-m', strtotime($d['date']));
            if (!isset($monthlyData[$month])) {
                $monthlyData[$month] = ['total' => 0, 'days' => 0, 'projects' => 0];
            }
            $monthlyData[$month]['total'] += $d['fee'];
            $monthlyData[$month]['days']++;
        }
        
        $projectTotal += $feeTotal;
        $grandTotal += $feeTotal;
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

// Sort monthly data
ksort($monthlyData);

// Get saldo
$saldoLastQuery = $conn->prepare("
    SELECT ROUND(SUM(kredit - debit), 0) as total_sisa
    FROM cuti
    WHERE user_id = ? AND status = 'approved'
");
$saldoLastQuery->bind_param("i", $active_user);
$saldoLastQuery->execute();
$saldoResult = $saldoLastQuery->get_result()->fetch_assoc();
$saldoLastQuery->close();
$saldoLast = (int)($saldoResult['total_sisa'] ?? 0);

// Get unique projects for filter
$uniqueProjects = array_keys($projects);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Project - AyoCuti</title>
    
    <!-- Chart.js for Analytics -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    
    <style>
        :root {
            --primary: #595cf3;
            --primary-dark: #4a4dcf;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --bg-dark: #0a0b1e;
            --bg-card: rgba(26, 27, 58, 0.6);
            --border-color: rgba(255, 255, 255, 0.1);
        }

        /* Modern Card Styles */
        .stat-card-modern {
            background: linear-gradient(135deg, var(--bg-card) 0%, rgba(26, 27, 58, 0.4) 100%);
            backdrop-filter: blur(20px);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 16px;
            transition: all 0.3s ease;
            overflow: hidden;
            position: relative;
        }

        @media (min-width: 768px) {
            .stat-card-modern {
                padding: 20px;
            }
        }

        .stat-card-modern::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--primary), var(--success));
        }

        .stat-card-modern:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
            border-color: rgba(89, 92, 243, 0.3);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            background: rgba(89, 92, 243, 0.15);
            flex-shrink: 0;
        }

        @media (min-width: 768px) {
            .stat-icon {
                width: 60px;
                height: 60px;
                font-size: 28px;
            }
        }

        /* Filter Section */
        .filter-section {
            background: var(--bg-card);
            backdrop-filter: blur(20px);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 24px;
        }

        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            align-items: end;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-label {
            color: rgba(255, 255, 255, 0.8);
            font-size: 13px;
            font-weight: 500;
        }

        .form-control-modern {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            padding: 10px 14px;
            color: white;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .form-control-modern:focus {
            outline: none;
            border-color: var(--primary);
            background: rgba(255, 255, 255, 0.08);
            box-shadow: 0 0 0 3px rgba(89, 92, 243, 0.15);
        }

        .form-control-modern option {
            background: #1a1b3a;
            color: white;
        }

        .btn-modern {
            padding: 10px 20px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary-modern {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(89, 92, 243, 0.3);
        }

        .btn-primary-modern:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(89, 92, 243, 0.4);
        }

        .btn-success-modern {
            background: linear-gradient(135deg, var(--success) 0%, #059669 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
        }

        .btn-danger-modern {
            background: linear-gradient(135deg, var(--danger) 0%, #dc2626 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(239, 68, 68, 0.3);
        }

        /* Project Card */
        .project-card {
            background: var(--bg-card);
            backdrop-filter: blur(20px);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }

        .project-card:hover {
            border-color: rgba(89, 92, 243, 0.3);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        }

        .project-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            cursor: pointer;
            padding: 10px 0;
        }

        .project-title {
            display: flex;
            align-items: center;
            gap: 12px;
            color: white;
            font-weight: 700;
            font-size: 16px;
        }

        .project-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: rgba(89, 92, 243, 0.15);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .breakdown-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 16px;
            margin: 8px 0;
            background: rgba(255, 255, 255, 0.03);
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.05);
            transition: all 0.2s ease;
        }

        .breakdown-item:hover {
            background: rgba(255, 255, 255, 0.06);
            border-color: rgba(89, 92, 243, 0.2);
        }

        .day-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-holiday {
            background: rgba(239, 68, 68, 0.2);
            color: #fca5a5;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }

        .badge-weekend {
            background: rgba(245, 158, 11, 0.2);
            color: #fcd34d;
            border: 1px solid rgba(245, 158, 11, 0.3);
        }

        .badge-weekday {
            background: rgba(89, 92, 243, 0.2);
            color: #a5b4fc;
            border: 1px solid rgba(89, 92, 243, 0.3);
        }

        /* Analytics Section */
        .analytics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 24px;
        }

        .chart-container {
            background: var(--bg-card);
            backdrop-filter: blur(20px);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 20px;
            height: 300px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .filter-form {
                grid-template-columns: 1fr;
            }

            .analytics-grid {
                grid-template-columns: 1fr;
            }

            .project-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
            }
            
            /* Stats cards - 2 columns on mobile */
            .row .col-md-3.col-sm-6 {
                flex: 0 0 50%;
                max-width: 50%;
            }
            
            /* Smaller stat cards on mobile */
            .stat-card-modern {
                padding: 12px;
            }
            
            .stat-icon {
                width: 45px;
                height: 45px;
                font-size: 20px;
            }
            
            .summary-item .value {
                font-size: 18px !important;
            }
            
            .summary-item .label {
                font-size: 9px !important;
            }
            
            /* Chart containers */
            .chart-container {
                padding: 15px !important;
                min-height: 220px !important;
            }
            
            .chart-container h5 {
                font-size: 13px !important;
            }
            
            /* Member tabs */
            .member-avatar {
                width: 48px !important;
                height: 48px !important;
            }
            
            .member-name {
                font-size: 9px !important;
                max-width: 56px !important;
            }
            
            .member-tab-btn {
                min-width: 60px !important;
            }
        }

        @media (max-width: 576px) {
            /* Single column stats on very small screens */
            .row .col-md-3.col-sm-6 {
                flex: 0 0 100%;
                max-width: 100%;
            }
            
            .summary-box {
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
                padding: 15px;
            }
            
            .summary-item .value {
                font-size: 16px !important;
            }
            
            .summary-item .label {
                font-size: 8px !important;
            }
            
            /* Smaller fonts */
            body {
                font-size: 10pt;
            }
            
            .project-header h3 {
                font-size: 14px !important;
            }
            
            .project-stats {
                font-size: 10px !important;
            }
            
            .data-table {
                font-size: 9pt;
            }
            
            .data-table th,
            .data-table td {
                padding: 6px 8px !important;
            }
            
            .badge {
                padding: 2px 6px;
                font-size: 8pt;
            }
        }

        /* Animation */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .animate-fade-in-up {
            animation: fadeInUp 0.6s ease forwards;
        }

        /* Loading State */
        .loading-skeleton {
            background: linear-gradient(90deg, rgba(255,255,255,0.05) 25%, rgba(255,255,255,0.1) 50%, rgba(255,255,255,0.05) 75%);
            background-size: 200% 100%;
            animation: loading 1.5s infinite;
            border-radius: 8px;
            height: 20px;
        }

        @keyframes loading {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }

        /* Print Styles */
        @media print {
            .filter-section, .btn-modern, .no-print {
                display: none !important;
            }

            .project-card {
                break-inside: avoid;
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body style="background: linear-gradient(135deg, #0a0b1e 0%, #1a1b3a 100%); min-height: 100vh; padding: 2px;">

<div class="container-fluid" style="max-width: 1400px; margin: 0 auto;">
    
    <!-- Header -->
    <div class="d-flex align-items-center justify-content-between mb-4 animate-fade-in-up">
        <div>
            <h1 class="text-white fw-bold mb-1" style="font-size: 28px;">
                <span class="material-symbols-outlined align-middle text-primary">analytics</span>
                Laporan Project Analytics
            </h1>
            <p class="text-white-50 mb-0">Dashboard interaktif dengan analisis lengkap</p>
        </div>
        <div class="d-flex gap-2 no-print">
            <button class="btn-modern btn-success-modern" onclick="exportToExcel()">
                <span class="material-symbols-outlined">table_chart</span>
                Export Excel
            </button>
            <button class="btn-modern btn-danger-modern" onclick="exportToPDF()">
                <span class="material-symbols-outlined">picture_as_pdf</span>
                Export PDF
            </button>
        </div>
    </div>

    <!-- User Tabs (Admin/Atasan only) - AJAX Powered -->
    <?php if ($role == 'admin' || $role == 'atasan'): ?>
    <div class="member-tabs-wrapper mb-4 animate-fade-in-up">
        <ul class="nav member-tabs" role="tablist" style="gap: 8px; overflow-x: auto; display: flex; padding: 8px 4px;">
            <?php
            $users = $conn->query("SELECT id, name, profile_photo FROM users WHERE role = 'member' ORDER BY name ASC");
            while ($u = $users->fetch_assoc()):
            ?>
            <li class="nav-item" role="presentation" style="flex: 0 0 auto;">
                <button type="button"
                   onclick="switchUserLaporan(<?= $u['id'] ?>, '<?= htmlspecialchars($u['name']) ?>')"
                   class="member-tab-btn <?= ($active_user == $u['id']) ? 'active' : ''; ?>"
                   id="user-tab-<?= $u['id'] ?>"
                   style="display: flex; flex-direction: column; align-items: center; gap: 6px; padding: 8px; background: transparent; border: none; border-radius: 12px; transition: all 0.3s; cursor: pointer; min-width: 70px;">
                    <img src="<?= htmlspecialchars(!empty($u['profile_photo']) ? $u['profile_photo'] : 'uploads/profile/default.png') ?>"
                         alt="<?= htmlspecialchars($u['name']) ?>"
                         class="member-avatar"
                         style="width: 56px; height: 56px; border-radius: 50%; object-fit: cover; border: 2px solid rgba(255, 255, 255, 0.1); transition: all 0.3s;">
                    <span class="member-name" style="font-size: 11px; color: rgba(255, 255, 255, 0.6); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 64px; text-align: center; font-weight: 500;"><?= htmlspecialchars(explode(' ', $u['name'])[0]) ?></span>
                </button>
            </li>
            <?php endwhile; ?>
        </ul>
    </div>
    <?php endif; ?>

    <!-- Filter Section -->
    <div class="filter-section animate-fade-in-up">
        <form method="GET" class="filter-form">
            <input type="hidden" name="page" value="laporan">
            <input type="hidden" name="user" value="<?= $active_user ?>">
            
            <div class="form-group">
                <label class="form-label">Periode</label>
                <select name="period" class="form-control-modern" onchange="this.form.submit()">
                    <option value="all" <?= $filterPeriod === 'all' ? 'selected' : '' ?>>Semua Periode</option>
                    <option value="this_month" <?= $filterPeriod === 'this_month' ? 'selected' : '' ?>>Bulan Ini</option>
                    <option value="last_month" <?= $filterPeriod === 'last_month' ? 'selected' : '' ?>>Bulan Lalu</option>
                    <option value="this_year" <?= $filterPeriod === 'this_year' ? 'selected' : '' ?>>Tahun Ini</option>
                    <option value="custom" <?= $filterPeriod === 'custom' ? 'selected' : '' ?>>Kustom</option>
                </select>
            </div>

            <?php if ($filterPeriod === 'custom'): ?>
            <div class="form-group">
                <label class="form-label">Tanggal Mulai</label>
                <input type="date" name="start_date" class="form-control-modern" value="<?= $filterStartDate ?>" onchange="this.form.submit()">
            </div>
            <div class="form-group">
                <label class="form-label">Tanggal Selesai</label>
                <input type="date" name="end_date" class="form-control-modern" value="<?= $filterEndDate ?>" onchange="this.form.submit()">
            </div>
            <?php endif; ?>

            <div class="form-group">
                <label class="form-label">Project</label>
                <select name="project" class="form-control-modern" onchange="this.form.submit()">
                    <option value="">Semua Project</option>
                    <?php foreach ($uniqueProjects as $proj): ?>
                    <option value="<?= htmlspecialchars($proj) ?>" <?= $filterProject === $proj ? 'selected' : '' ?>>
                        <?= htmlspecialchars($proj) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">&nbsp;</label>
                <button type="button" class="btn-modern btn-primary-modern" onclick="resetFilters()" style="width: 100%;">
                    <span class="material-symbols-outlined">refresh</span>
                    Reset
                </button>
            </div>
        </form>
    </div>

    <!-- Statistics Cards -->
    <div class="row g-3 mb-4 animate-fade-in-up">
        <div class="col-md-3 col-sm-6">
            <div class="stat-card-modern">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-white-50 mb-1 small text-uppercase" style="font-size: 11px;">Total Project</p>
                        <h3 class="text-white fw-bold mb-0" style="font-size: 28px;"><?= $totalProjectCount ?></h3>
                        <small class="text-white-50" style="font-size: 11px;">Project selesai</small>
                    </div>
                    <div class="stat-icon">
                        <span class="material-symbols-outlined" style="color: var(--primary);">folder</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-sm-6">
            <div class="stat-card-modern" style="--primary: var(--success);">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-white-50 mb-1 small text-uppercase" style="font-size: 11px;">Grand Total</p>
                        <h3 class="text-success fw-bold mb-0" style="font-size: 24px;">Rp <?= number_format($grandTotal, 0, ',', '.') ?></h3>
                        <small class="text-white-50" style="font-size: 11px;">Total pendapatan</small>
                    </div>
                    <div class="stat-icon" style="background: rgba(16, 185, 129, 0.15);">
                        <span class="material-symbols-outlined" style="color: var(--success);">payments</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-sm-6">
            <div class="stat-card-modern" style="--primary: var(--warning);">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-white-50 mb-1 small text-uppercase" style="font-size: 11px;">Cuti Didapat</p>
                        <h3 class="text-warning fw-bold mb-0" style="font-size: 28px;">+<?= $totalCutiEarned ?></h3>
                        <small class="text-white-50" style="font-size: 11px;">Hari cuti earned</small>
                    </div>
                    <div class="stat-icon" style="background: rgba(245, 158, 11, 0.15);">
                        <span class="material-symbols-outlined" style="color: var(--warning);">event_available</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-sm-6">
            <div class="stat-card-modern" style="--primary: var(--danger);">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-white-50 mb-1 small text-uppercase" style="font-size: 11px;">Sisa Cuti</p>
                        <h3 class="text-danger fw-bold mb-0" style="font-size: 28px;"><?= $saldoLast ?></h3>
                        <small class="text-white-50" style="font-size: 11px;">Hari tersedia</small>
                    </div>
                    <div class="stat-icon" style="background: rgba(239, 68, 68, 0.15);">
                        <span class="material-symbols-outlined" style="color: var(--danger);">calendar_month</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Analytics Charts -->
    <?php if (count($monthlyData) > 0): ?>
    <div class="analytics-grid animate-fade-in-up">
        <div class="chart-container" style="position: relative; min-height: 250px;">
            <h5 class="text-white fw-bold mb-3" style="font-size: 14px;">
                <span class="material-symbols-outlined align-middle text-primary fs-6">trending_up</span>
                Trend Pendapatan per Bulan
            </h5>
            <div style="position: relative; height: calc(100% - 40px); width: 100%;">
                <canvas id="revenueChart"></canvas>
            </div>
        </div>

        <div class="chart-container" style="position: relative; min-height: 250px;">
            <h5 class="text-white fw-bold mb-3" style="font-size: 14px;">
                <span class="material-symbols-outlined align-middle text-warning fs-6">pie_chart</span>
                Komposisi Hari Kerja
            </h5>
            <div style="position: relative; height: calc(100% - 40px); width: 100%;">
                <canvas id="compositionChart"></canvas>
            </div>
        </div>
    </div>

    <script>
        // Global variables for charts
        let revenueChartInstance = null;
        let compositionChartInstance = null;
        
        // Revenue Trend Chart
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        revenueChartInstance = new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: <?= json_encode(array_keys($monthlyData)) ?>,
                datasets: [{
                    label: 'Pendapatan (Rp)',
                    data: <?= json_encode(array_values(array_column($monthlyData, 'total'))) ?>,
                    borderColor: '#595cf3',
                    backgroundColor: 'rgba(89, 92, 243, 0.1)',
                    fill: true,
                    tension: 0.5,
                    pointBackgroundColor: '#595cf3',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: {
                    duration: 750,
                    easing: 'easeInOutQuart'
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: 'rgba(26, 27, 58, 0.98)',
                        titleColor: '#fff',
                        bodyColor: '#fff',
                        borderColor: 'rgba(89, 92, 243, 0.3)',
                        borderWidth: 1,
                        padding: 12,
                        displayColors: false,
                        titleFont: {
                            size: 13
                        },
                        bodyFont: {
                            size: 12
                        },
                        callbacks: {
                            label: function(context) {
                                return 'Rp ' + context.parsed.y.toLocaleString('id-ID');
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        grid: {
                            color: 'rgba(255, 255, 255, 0.05)'
                        },
                        ticks: {
                            color: 'rgba(255, 255, 255, 0.6)',
                            font: {
                                size: 10
                            },
                            callback: function(value) {
                                return 'Rp ' + (value / 1000000).toFixed(1) + 'Jt';
                            }
                        }
                    },
                    x: {
                        grid: {
                            color: 'rgba(255, 255, 255, 0.05)'
                        },
                        ticks: {
                            color: 'rgba(255, 255, 255, 0.6)',
                            font: {
                                size: 10
                            },
                            maxRotation: 45,
                            minRotation: 45
                        }
                    }
                }
            }
        });

        // Composition Chart
        const compCtx = document.getElementById('compositionChart').getContext('2d');
        compositionChartInstance = new Chart(compCtx, {
            type: 'doughnut',
            data: {
                labels: ['Hari Kerja', 'Weekend', 'Libur Nasional'],
                datasets: [{
                    data: [<?= $totalWorkingDays ?>, <?= $totalWeekendDays ?>, <?= $totalHolidayDays ?>],
                    backgroundColor: [
                        'rgba(89, 92, 243, 0.8)',
                        'rgba(245, 158, 11, 0.8)',
                        'rgba(239, 68, 68, 0.8)'
                    ],
                    borderColor: [
                        'rgba(89, 92, 243, 1)',
                        'rgba(245, 158, 11, 1)',
                        'rgba(239, 68, 68, 1)'
                    ],
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: {
                    duration: 750,
                    easing: 'easeInOutQuart'
                },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: '#fff',
                            padding: 12,
                            font: {
                                size: 11
                            },
                            usePointStyle: true,
                            pointStyle: 'circle'
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(26, 27, 58, 0.98)',
                        titleColor: '#fff',
                        bodyColor: '#fff',
                        borderColor: 'rgba(255, 255, 255, 0.1)',
                        borderWidth: 1,
                        padding: 12,
                        titleFont: {
                            size: 13
                        },
                        bodyFont: {
                            size: 12
                        },
                        callbacks: {
                            label: function(context) {
                                let label = context.dataset.label || '';
                                let value = Math.round(context.parsed.y || 0);
                                return label + ': ' + value + ' hari';
                            }
                        }
                    }
                }
            }
        });
        
        // Switch user without page reload (AJAX) - FIXED
        function switchUserLaporan(userId, userName) {
            console.log('🔄 Switching to user:', userId, userName);
            
            // Update active state on tabs
            document.querySelectorAll('.member-tab-btn').forEach(btn => {
                btn.classList.remove('active');
                const avatar = btn.querySelector('.member-avatar');
                const name = btn.querySelector('.member-name');
                if (avatar) {
                    avatar.style.opacity = '0.7';
                    avatar.style.borderColor = 'rgba(255, 255, 255, 0.1)';
                    avatar.style.transform = 'scale(1)';
                    avatar.style.boxShadow = 'none';
                }
                if (name) name.style.color = 'rgba(255, 255, 255, 0.6)';
            });
            
            const activeTab = document.getElementById('user-tab-' + userId);
            if (activeTab) {
                activeTab.classList.add('active');
                const activeAvatar = activeTab.querySelector('.member-avatar');
                const activeName = activeTab.querySelector('.member-name');
                if (activeAvatar) {
                    activeAvatar.style.opacity = '1';
                    activeAvatar.style.borderColor = '#595cf3';
                    activeAvatar.style.transform = 'scale(1.1)';
                    activeAvatar.style.boxShadow = '0 0 20px rgba(89, 92, 243, 0.6)';
                }
                if (activeName) activeName.style.color = 'white';
            }
            
            // Show loading state
            showLoadingState();
            
            // Fallback: reload page with new user
            // Full AJAX implementation requires backend endpoint
            window.location.href = `?page=laporan&user=${userId}`;
        }
        
        // Show loading state
        function showLoadingState() {
            const content = document.querySelector('.mt-4.animate-fade-in-up');
            if (content) {
                content.innerHTML = `
                    <div class="text-center text-white-50 py-5">
                        <div class="spinner-border text-primary mb-3" role="status" style="width: 3rem; height: 3rem;">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p>Memuat data...</p>
                    </div>
                `;
            }
        }
    </script>
    <?php endif; ?>

    <!-- Project Details -->
    <div class="mt-4 animate-fade-in-up">
        <h3 class="text-white fw-bold mb-3">
            <span class="material-symbols-outlined align-middle text-primary">folder_open</span>
            Detail Project
        </h3>

        <?php if (count($projects) > 0): ?>
            <?php foreach ($projects as $projectName => $rows): 
                $projectId = "proj" . md5($projectName);
                $stats = $projectStats[$projectName];
            ?>
            <div class="project-card">
                <div class="project-header" onclick="toggleProject('<?= $projectId ?>')">
                    <div class="project-title">
                        <div class="project-icon">
                            <span class="material-symbols-outlined">folder</span>
                        </div>
                        <div>
                            <div><?= htmlspecialchars($projectName) ?></div>
                            <small class="text-white-50" style="font-size: 11px;"><?= count($rows) ?> periode • <?= $stats['days'] ?> hari</small>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <div class="text-end">
                            <div class="text-white fw-bold" style="font-size: 18px;">Rp <?= number_format($stats['total'], 0, ',', '.') ?></div>
                            <small class="text-warning" style="font-size: 11px;">+<?= $stats['cuti'] ?> cuti</small>
                        </div>
                        <span class="material-symbols-outlined text-white-50" id="<?= $projectId ?>-icon" style="cursor: pointer;">expand_more</span>
                    </div>
                </div>

                <div id="<?= $projectId ?>" class="mt-3" style="display: none;">
                    <?php foreach ($rows as $row): 
                        $bd = breakdown($conn, $row['tanggal'], $row['tanggal_selesai']);
                        $feeTotal = 0;
                        foreach ($bd as $d) {
                            $feeTotal += $d['fee'];
                        }
                    ?>
                        <div class="mb-3">
                            <div class="text-white-50 small mb-2" style="font-size: 12px;">
                                <span class="material-symbols-outlined fs-6 align-middle">calendar_month</span>
                                <?= date('d M Y', strtotime($row['tanggal'])) ?> - <?= date('d M Y', strtotime($row['tanggal_selesai'])) ?>
                            </div>

                            <div class="glass-panel" style="background: rgba(255, 255, 255, 0.03); border: 1px solid rgba(255, 255, 255, 0.05); border-radius: 12px; padding: 16px;">
                                <?php foreach ($bd as $d): ?>
                                <div class="breakdown-item">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="day-badge <?= $d['type'] === 'Holiday' ? 'badge-holiday' : ($d['type'] === 'Weekend' ? 'badge-weekend' : 'badge-weekday') ?>">
                                            <span><?= $d['icon'] ?></span>
                                            <?= $d['type_name'] ?>
                                        </span>
                                        <span class="text-white" style="font-size: 13px;"><?= date('d M Y', strtotime($d['date'])) ?></span>
                                    </div>
                                    <span class="text-white fw-medium" style="font-size: 14px;">Rp <?= number_format($d['fee'], 0, ',', '.') ?></span>
                                </div>
                                <?php endforeach; ?>

                                <div class="text-end fw-bold text-white mt-3" style="font-size: 16px; padding-top: 12px; border-top: 1px solid rgba(255, 255, 255, 0.1);">
                                    Subtotal: <span class="text-primary">Rp <?= number_format($feeTotal, 0, ',', '.') ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="text-center text-white-50 py-5" style="background: var(--bg-card); border-radius: 16px; border: 1px solid var(--border-color);">
                <span class="material-symbols-outlined fs-1 d-block mb-2">folder_off</span>
                <p style="font-size: 16px;">Tidak ada data project untuk periode yang dipilih.</p>
                <button class="btn-modern btn-primary-modern mt-3" onclick="resetFilters()">
                    <span class="material-symbols-outlined">refresh</span>
                    Reset Filter
                </button>
            </div>
        <?php endif; ?>
    </div>

</div>

<script>
function toggleProject(id) {
    const el = document.getElementById(id);
    const icon = document.getElementById(id + '-icon');
    
    if (el.style.display === 'none') {
        el.style.display = 'block';
        el.classList.add('animate-fade-in-up');
        icon.textContent = 'expand_less';
    } else {
        el.style.display = 'none';
        icon.textContent = 'expand_more';
    }
}

function resetFilters() {
    window.location.href = '?page=laporan&user=<?= $active_user ?>';
}

function exportToExcel() {
    const urlParams = new URLSearchParams(window.location.search);
    const user = urlParams.get('user') || <?= $active_user ?>;
    const project = urlParams.get('project') || '';
    window.location.href = `ajax/export_project_excel_download.php?user=${user}&project=${encodeURIComponent(project)}`;
}

function exportToPDF() {
    const urlParams = new URLSearchParams(window.location.search);
    const user = urlParams.get('user') || <?= $active_user ?>;
    const project = urlParams.get('project') || '';
    window.location.href = `ajax/export_project_pdf.php?user=${user}&project=${encodeURIComponent(project)}`;
}

// Expand all projects by default
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('[id^="proj"]').forEach(el => {
        el.style.display = 'block';
    });
    document.querySelectorAll('[id$="-icon"]').forEach(icon => {
        icon.textContent = 'expand_less';
    });
});

// Member tab active state
document.querySelectorAll('.member-tab-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.member-tab-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
    });
});
</script>

</body>
</html>
