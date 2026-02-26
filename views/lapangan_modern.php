<?php
require_once 'config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user = $_SESSION['user'];
$role = $user['role'];
$user_id = $user['id'];

/* ================= FUNCTION: RECALCULATE SALDO ================= */
function recalculateSaldo($conn, $user_id) {
    $reset = $conn->prepare("UPDATE cuti SET saldo = 0 WHERE user_id = ?");
    $reset->bind_param("i", $user_id);
    $reset->execute();
    $reset->close();

    $stmt = $conn->prepare("
        SELECT id, debit, kredit, jenis
        FROM cuti
        WHERE user_id = ? AND status = 'approved'
        ORDER BY tanggal ASC, id ASC
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $rows = $stmt->get_result();

    $runningSaldo = 0;
    while ($r = $rows->fetch_assoc()) {
        $runningSaldo = $runningSaldo - $r['debit'] + $r['kredit'];
        $roundedSaldo = round($runningSaldo, 0);
        $update = $conn->prepare("UPDATE cuti SET saldo = ? WHERE id = ?");
        $update->bind_param("ii", $roundedSaldo, $r['id']);
        $update->execute();
        $update->close();
    }
    $stmt->close();

    return (int)$roundedSaldo;
}

/* ================= HANDLE FORM SUBMISSIONS ================= */

// Approve Lapangan - ADMIN ONLY
if (isset($_GET['approve']) && $role == 'admin') {
    $id = intval($_GET['approve']);
    $get = $conn->prepare("SELECT user_id FROM cuti WHERE id = ? AND LOWER(jenis) = 'lapangan'");
    $get->bind_param("i", $id);
    $get->execute();
    $data = $get->get_result()->fetch_assoc();
    $get->close();

    if ($data) {
        $stmt = $conn->prepare("UPDATE cuti SET status = 'approved', approved_by = ? WHERE id = ? AND status = 'pending'");
        $stmt->bind_param("ii", $user['id'], $id);
        $stmt->execute();
        $stmt->close();
        recalculateSaldo($conn, $data['user_id']);
        $message = "Pengajuan lapangan berhasil disetujui!";
        $messageType = "success";
    }
    header("Location: index.php?page=lapangan&msg=" . urlencode($message) . "&type=" . $messageType);
    exit;
}

// Reject Lapangan - ADMIN ONLY
if (isset($_POST['submit_reject']) && $role == 'admin') {
    $id = intval($_POST['reject_id']);
    $reason = trim($_POST['reject_reason']);
    $get = $conn->prepare("SELECT user_id FROM cuti WHERE id = ?");
    $get->bind_param("i", $id);
    $get->execute();
    $data = $get->get_result()->fetch_assoc();
    $get->close();

    if ($data) {
        $member_id = $data['user_id'];
        $message_chat = "Pengajuan lapangan Anda ditolak.\nAlasan: " . $reason;
        $stmtChat = $conn->prepare("INSERT INTO chat_messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
        $stmtChat->bind_param("iis", $user['id'], $member_id, $message_chat);
        $stmtChat->execute();
        $stmtChat->close();
        $del = $conn->prepare("DELETE FROM cuti WHERE id = ?");
        $del->bind_param("i", $id);
        $del->execute();
        $del->close();
        $message = "Pengajuan ditolak!";
        $messageType = "warning";
    }
    header("Location: index.php?page=lapangan&msg=" . urlencode($message) . "&type=" . $messageType);
    exit;
}

// Save Lapangan (Insert/Update)
if (isset($_POST['save']) && $role == 'member') {
    $edit_id = intval($_POST['edit_id'] ?? 0);
    $tanggal_mulai = trim($_POST['tanggal_mulai']);
    $tanggal_selesai = trim($_POST['tanggal_selesai']);
    $jenis = 'Lapangan';
    $keterangan = trim($_POST['keterangan']);
    $notes = trim($_POST['notes'] ?? '');

    if (empty($tanggal_mulai) || empty($tanggal_selesai)) {
        $_SESSION['error'] = "Tanggal mulai dan selesai harus diisi!";
        header("Location: index.php?page=lapangan");
        exit;
    }

    // Calculate days
    $start = strtotime($tanggal_mulai);
    $end = strtotime($tanggal_selesai);
    $totalDays = (int)(floor(($end - $start) / 86400) + 1);
    $kredit = (int)floor($totalDays / 10);
    $debit = 0;

    if ($edit_id > 0) {
        $checkStmt = $conn->prepare("SELECT status FROM cuti WHERE id = ? AND user_id = ?");
        $checkStmt->bind_param("ii", $edit_id, $user['id']);
        $checkStmt->execute();
        $currentStatus = $checkStmt->get_result()->fetch_assoc()['status'] ?? '';
        $checkStmt->close();

        if ($currentStatus === 'approved') {
            $_SESSION['error'] = "Lapangan yang sudah disetujui tidak dapat diedit!";
            header("Location: index.php?page=lapangan");
            exit;
        }

        $stmt = $conn->prepare("UPDATE cuti SET tanggal = ?, tanggal_selesai = ?, jenis = ?, keterangan = ?, debit = ?, kredit = ?, total_calendar_days = ?, total_working_days = ?, notes = ?, leave_category = ?, status = 'pending', approved_by = NULL WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ssssiiississi", $tanggal_mulai, $tanggal_selesai, $jenis, $keterangan, $debit, $kredit, $totalDays, $totalDays, $notes, $jenis, $edit_id, $user['id']);
        $stmt->execute();
        $stmt->close();
        recalculateSaldo($conn, $user['id']);
    } else {
        $stmt = $conn->prepare("INSERT INTO cuti (user_id, tanggal, tanggal_selesai, jenis, keterangan, debit, kredit, saldo, status, total_calendar_days, total_working_days, notes, leave_category) VALUES (?, ?, ?, ?, ?, ?, ?, 0, 'pending', ?, ?, ?, ?)");
        $stmt->bind_param("issssiiisiss", $user['id'], $tanggal_mulai, $tanggal_selesai, $jenis, $keterangan, $debit, $kredit, $totalDays, $totalDays, $notes, $jenis);
        $stmt->execute();
        $stmt->close();
        recalculateSaldo($conn, $user['id']);
    }

    header("Location: index.php?page=lapangan");
    exit;
}

// Delete Lapangan
if (isset($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    if ($role == 'member') {
        $stmt = $conn->prepare("DELETE FROM cuti WHERE id = ? AND user_id = ? AND status = 'pending'");
        $stmt->bind_param("ii", $delete_id, $user['id']);
        if ($stmt->execute()) {
            recalculateSaldo($conn, $user['id']);
            $_SESSION['success'] = "Data lapangan berhasil dihapus!";
        }
        $stmt->close();
    } elseif ($role == 'admin' || $role == 'atasan') {
        $stmt = $conn->prepare("DELETE FROM cuti WHERE id = ?");
        $stmt->bind_param("i", $delete_id);
        if ($stmt->execute()) {
            $_SESSION['success'] = "Data lapangan berhasil dihapus!";
        }
        $stmt->close();
    }
    header("Location: index.php?page=lapangan");
    exit;
}

/* ================= GET DATA FOR DISPLAY ================= */

// Admin & Atasan can view all with tabs, Member only own
if ($role == 'admin' || $role == 'atasan') {
    $members = $conn->query("SELECT id, name, profile_photo FROM users WHERE role = 'member' ORDER BY name ASC");
    $membersArray = [];
    while($m = $members->fetch_assoc()) {
        $membersArray[] = $m;
    }
    $selectedMember = $_GET['member'] ?? ($membersArray[0]['id'] ?? 0);

    $stmt = $conn->prepare("SELECT cuti.*, users.name AS member_name, users.profile_photo, au.name AS approved_by_name FROM cuti JOIN users ON cuti.user_id = users.id LEFT JOIN users au ON cuti.approved_by = au.id WHERE cuti.user_id = ? AND LOWER(cuti.jenis) = 'lapangan' ORDER BY cuti.tanggal DESC");
    $stmt->bind_param("i", $selectedMember);
} else {
    $stmt = $conn->prepare("SELECT cuti.*, users.name AS member_name, users.profile_photo, au.name AS approved_by_name FROM cuti JOIN users ON cuti.user_id = users.id LEFT JOIN users au ON cuti.approved_by = au.id WHERE cuti.user_id = ? AND LOWER(cuti.jenis) = 'lapangan' ORDER BY cuti.tanggal DESC");
    $stmt->bind_param("i", $user_id);
}

$stmt->execute();
$result = $stmt->get_result();

/* ================= GET SALDO & STATISTICS ================= */
$saldoQuery = $conn->prepare("
    SELECT 
        ROUND(SUM(kredit - debit), 0) as total_sisa,
        SUM(CASE WHEN LOWER(jenis) = 'lapangan' AND status = 'approved' THEN kredit ELSE 0 END) as total_earned,
        COUNT(*) as total_records,
        SUM(CASE WHEN status='pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status='approved' THEN 1 ELSE 0 END) as approved
    FROM cuti
    WHERE user_id = ?
");
$saldoQuery->bind_param("i", $user_id);
$saldoQuery->execute();
$saldoStats = $saldoQuery->get_result()->fetch_assoc();
$saldoQuery->close();

$sisaCuti = (int)($saldoStats['total_sisa'] ?? 0);
$totalEarned = (int)($saldoStats['total_earned'] ?? 0);
$totalRecords = (int)($saldoStats['total_records'] ?? 0);
$pendingCount = (int)($saldoStats['pending'] ?? 0);
$approvedCount = (int)($saldoStats['approved'] ?? 0);
?>
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#10b981">
    <title>Lapangan Member - AyoCuti</title>
    
    <!-- Fonts & Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    
    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/bootstrap-custom.css">
    <link rel="stylesheet" href="assets/css/modern-components.css">
    <link rel="stylesheet" href="assets/css/modern-modals.css">
    
    <style>
        :root {
            --primary: #10b981;
            --primary-dark: #059669;
            --primary-light: #34d399;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --info: #3b82f6;
            --bg-dark: #0a0b1e;
            --bg-card: rgba(26, 27, 58, 0.6);
            --border-color: rgba(255, 255, 255, 0.1);
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #0a0b1e 0%, #1a1b3a 100%);
            min-height: 100vh;
            overflow-x: hidden;
        }
        
        /* Hero Section */
        .lapangan-hero {
            background: linear-gradient(135deg, rgba(16,185,129,0.15) 0%, rgba(26,27,58,0.6) 100%);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(16,185,129,0.2);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
        }
        
        .lapangan-hero::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle, rgba(16,185,129,0.1) 0%, transparent 70%);
            pointer-events: none;
        }
        
        /* Timeline */
        .timeline {
            position: relative;
            padding-left: 2rem;
        }
        
        .timeline::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 2px;
            background: linear-gradient(180deg, var(--primary), rgba(16,185,129,0.1));
        }
        
        .timeline-item {
            position: relative;
            padding-bottom: 1.5rem;
            padding-left: 1.5rem;
        }
        
        .timeline-item::before {
            content: '';
            position: absolute;
            left: -2rem;
            top: 0;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: var(--timeline-color, var(--primary));
            border: 3px solid var(--timeline-bg, rgba(16,185,129,0.2));
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .lapangan-hero {
                padding: 1.5rem;
            }
            
            .stat-card-modern {
                padding: 1rem;
            }
            
            /* Compact Member Tabs */
            .member-avatar {
                width: 42px !important;
                height: 42px !important;
            }
            
            .member-name {
                font-size: 9px !important;
                max-width: 48px !important;
            }
            
            .member-tab-btn {
                min-width: 56px !important;
                padding: 6px !important;
            }
        }
        
        /* Member Tabs Styling */
        .member-tab-btn.active .member-avatar {
            border-color: #10b981;
            box-shadow: 0 0 15px rgba(16,185,129,0.4);
            transform: scale(1.1);
        }
        
        .member-tab-btn.active .member-name {
            color: white;
            font-weight: 600;
        }
        
        .member-tab-btn:hover .member-avatar {
            border-color: rgba(16,185,129,0.5);
            transform: scale(1.05);
        }
        
        .member-tab-btn:hover .member-name {
            color: rgba(255,255,255,0.9);
        }
    </style>
</head>
<body>
    <div class="container-fluid px-3 px-md-4 py-4">
        <!-- Hero Section -->
        <div class="lapangan-hero animate-fade-in-up">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="stat-icon" style="background: rgba(16,185,129,0.2);">
                            <span class="material-symbols-outlined" style="color: var(--success); font-size: 32px;">work</span>
                        </div>
                        <div>
                            <h1 class="text-white fw-bold mb-0" style="font-size: 28px;">
                                <?php if ($role == 'admin' || $role == 'atasan'): ?>
                                    Lapangan Member
                                <?php else: ?>
                                    Lapangan Saya
                                <?php endif; ?>
                            </h1>
                            <p class="text-white-50 mb-0">Kelola dinas lapangan dan dapatkan cuti</p>
                        </div>
                    </div>
                    
                    <?php if ($role == 'member'): ?>
                    <div class="alert alert-success d-flex align-items-center gap-3" style="background: rgba(16,185,129,0.1); border: 1px solid rgba(16,185,129,0.3); border-radius: 12px;">
                        <span class="material-symbols-outlined text-success" style="font-size: 24px;">tips_and_updates</span>
                        <div class="flex-grow-1">
                            <p class="text-white fw-bold mb-1">💡 Info: Setiap 10 Hari = +1 Cuti</p>
                            <p class="text-white-50 small mb-0">Semakin banyak dinas lapangan, semakin banyak cuti yang Anda dapatkan!</p>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="col-lg-4">
                    <div class="text-end">
                        <?php if ($role == 'member'): ?>
                        <button type="button" class="btn-modern btn-success-modern btn-lg" onclick="openLapanganModal()">
                            <span class="material-symbols-outlined">add</span>
                            Tambah Lapangan
                        </button>
                        <?php endif; ?>
                        <p class="text-white-50 small mt-2 mb-0">
                            <span class="material-symbols-outlined align-middle" style="font-size: 16px;">update</span>
                            Terakhir update: <?= date('d M Y H:i') ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Statistics Grid -->
        <div class="row g-3 mb-4 animate-fade-in-up">
            <div class="col-md-3 col-sm-6">
                <div class="stat-card-modern" style="--card-color: #10b981; --card-color-secondary: #34d399;">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-white-50 mb-1 small text-uppercase" style="font-size: 10px; letter-spacing: 0.5px;">Total Earned</p>
                            <h3 class="text-success fw-bold mb-0" style="font-size: 32px;">+<?= $totalEarned ?></h3>
                            <small class="text-white-50" style="font-size: 11px;">Hari cuti didapat</small>
                        </div>
                        <div class="stat-icon" style="background: rgba(16,185,129,0.2);">
                            <span class="material-symbols-outlined" style="color: var(--success);">add_circle</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 col-sm-6">
                <div class="stat-card-modern" style="--card-color: #3b82f6; --card-color-secondary: #60a5fa;">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-white-50 mb-1 small text-uppercase" style="font-size: 10px; letter-spacing: 0.5px;">Sisa Cuti</p>
                            <h3 class="text-info fw-bold mb-0" style="font-size: 32px;"><?= $sisaCuti ?></h3>
                            <small class="text-white-50" style="font-size: 11px;">Hari tersedia</small>
                        </div>
                        <div class="stat-icon" style="background: rgba(59,130,246,0.2);">
                            <span class="material-symbols-outlined" style="color: var(--info);">calendar_month</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 col-sm-6">
                <div class="stat-card-modern" style="--card-color: #f59e0b; --card-color-secondary: #fbbf24;">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-white-50 mb-1 small text-uppercase" style="font-size: 10px; letter-spacing: 0.5px;">Total Record</p>
                            <h3 class="text-warning fw-bold mb-0" style="font-size: 32px;"><?= $totalRecords ?></h3>
                            <small class="text-white-50" style="font-size: 11px;">Dinas lapangan</small>
                        </div>
                        <div class="stat-icon" style="background: rgba(245,158,11,0.2);">
                            <span class="material-symbols-outlined" style="color: var(--warning);">assignment</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 col-sm-6">
                <div class="stat-card-modern" style="--card-color: #10b981; --card-color-secondary: #34d399;">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-white-50 mb-1 small text-uppercase" style="font-size: 10px; letter-spacing: 0.5px;">Approved</p>
                            <h3 class="text-success fw-bold mb-0" style="font-size: 32px;"><?= $approvedCount ?></h3>
                            <small class="text-white-50" style="font-size: 11px;">Disetujui</small>
                        </div>
                        <div class="stat-icon" style="background: rgba(16,185,129,0.2);">
                            <span class="material-symbols-outlined" style="color: var(--success);">check_circle</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- User Tabs (Admin/Atasan only) - AJAX Powered -->
        <?php if ($role == 'admin' || $role == 'atasan'): ?>
        <div class="member-tabs-wrapper mb-4 animate-fade-in-up">
            <ul class="nav member-tabs" role="tablist" style="gap: 8px; overflow-x: auto; display: flex; padding: 8px 4px;">
                <?php foreach($membersArray as $m): ?>
                <li class="nav-item" role="presentation" style="flex: 0 0 auto;">
                    <button type="button"
                       onclick="switchMemberLapangan(<?= $m['id'] ?>, '<?= htmlspecialchars($m['name']) ?>')"
                       class="member-tab-btn <?= ($selectedMember == $m['id']) ? 'active' : ''; ?>"
                       id="member-tab-<?= $m['id'] ?>"
                       title="<?= htmlspecialchars($m['name']) ?>"
                       style="display: flex; flex-direction: column; align-items: center; gap: 6px; padding: 8px; background: transparent; border: none; border-radius: 12px; transition: all 0.3s; cursor: pointer; min-width: 64px;">
                        <img src="<?= htmlspecialchars(!empty($m['profile_photo']) ? $m['profile_photo'] : 'uploads/profile/default.png') ?>"
                             alt="<?= htmlspecialchars($m['name']) ?>"
                             class="member-avatar"
                             loading="lazy"
                             style="width: 48px; height: 48px; border-radius: 50%; object-fit: cover; border: 2px solid rgba(255, 255, 255, 0.1); transition: all 0.3s;">
                        <span class="member-name" style="font-size: 10px; color: rgba(255, 255, 255, 0.6); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 56px; text-align: center; font-weight: 500;"><?= htmlspecialchars(explode(' ', $m['name'])[0]) ?></span>
                    </button>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>
        
        <!-- Main Content -->
        <div class="row g-4 animate-fade-in-up">
            <!-- Lapangan History -->
            <div class="col-lg-8">
                <div class="modern-card h-100">
                    <div class="section-header">
                        <h5 class="section-title mb-0">
                            <span class="section-icon">
                                <span class="material-symbols-outlined">history</span>
                            </span>
                            Riwayat Dinas Lapangan
                        </h5>
                        <div class="d-flex gap-2 flex-wrap">
                            <button class="btn-modern btn-primary-modern btn-sm" onclick="filterHistory('all')">
                                <span class="material-symbols-outlined">filter_list</span>
                                Semua
                            </button>
                            <button class="btn-modern btn-secondary btn-sm" onclick="filterHistory('pending')">
                                Pending
                            </button>
                            <button class="btn-modern btn-secondary btn-sm" onclick="filterHistory('approved')">
                                Approved
                            </button>
                            <?php if ($result->num_rows > 0): ?>
                            <div class="vr mx-2" style="border-color: rgba(255,255,255,0.2);"></div>
                            <a href="ajax/export_project_excel.php?user=<?= $user_id ?>" class="btn-modern btn-success-modern btn-sm" title="Export Excel">
                                <span class="material-symbols-outlined">table_chart</span>
                                Excel
                            </a>
                            <a href="ajax/export_project_pdf.php?user=<?= $user_id ?>" class="btn-modern btn-danger-modern btn-sm" title="Export PDF">
                                <span class="material-symbols-outlined">picture_as_pdf</span>
                                PDF
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <?php if ($result->num_rows > 0): ?>
                    <div class="timeline" id="lapanganTimeline">
                        <?php while($row = $result->fetch_assoc()): ?>
                        <div class="timeline-item" data-status="<?= $row['status'] ?>">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <h6 class="text-white fw-bold mb-1"><?= htmlspecialchars($row['keterangan']) ?></h6>
                                    <p class="text-white-50 small mb-0">
                                        <span class="material-symbols-outlined align-middle" style="font-size: 14px;">calendar_month</span>
                                        <?= date('d M Y', strtotime($row['tanggal'])) ?> - <?= date('d M Y', strtotime($row['tanggal_selesai'])) ?>
                                        <span class="mx-2">•</span>
                                        <span class="text-<?= $row['status'] == 'approved' ? 'success' : ($row['status'] == 'pending' ? 'warning' : 'danger') ?>">
                                            <?= ucfirst($row['status']) ?>
                                        </span>
                                    </p>
                                </div>
                                <div class="text-end">
                                    <span class="badge badge-modern badge-<?= $row['status'] == 'approved' ? 'success' : ($row['status'] == 'pending' ? 'warning' : 'danger') ?>">
                                        <?php if ($row['status'] == 'pending'): ?>
                                            <span class="material-symbols-outlined" style="font-size: 12px;">pending</span> Pending
                                        <?php elseif ($row['status'] == 'approved'): ?>
                                            <span class="material-symbols-outlined" style="font-size: 12px;">check_circle</span> Approved
                                        <?php else: ?>
                                            <span class="material-symbols-outlined" style="font-size: 12px;">cancel</span> Rejected
                                        <?php endif; ?>
                                    </span>
                                    <?php if (!empty($row['approved_by_name'])): ?>
                                    <p class="text-white-50 small mt-1 mb-0" style="font-size: 10px;">
                                        by: <?= htmlspecialchars($row['approved_by_name']) ?>
                                    </p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="d-flex gap-3">
                                <div>
                                    <p class="text-white-50 mb-0" style="font-size: 10px;">Total Hari</p>
                                    <p class="text-white fw-bold mb-0" style="font-size: 14px;"><?= $row['total_calendar_days'] ?? $row['debit'] ?></p>
                                </div>
                                <div>
                                    <p class="text-white-50 mb-0" style="font-size: 10px;">Cuti Didapat</p>
                                    <p class="text-success fw-bold mb-0" style="font-size: 14px;">+<?= $row['kredit'] ?></p>
                                </div>
                                <div>
                                    <p class="text-white-50 mb-0" style="font-size: 10px;">Saldo</p>
                                    <p class="text-info fw-bold mb-0" style="font-size: 14px;"><?= $row['saldo'] ?></p>
                                </div>
                                <?php if ($role == 'member' && $row['status'] == 'pending'): ?>
                                <div class="ms-auto">
                                    <a href="?page=lapangan&delete=<?= $row['id'] ?>" class="btn-modern btn-danger-modern btn-sm" onclick="return confirm('Hapus?')">
                                        <span class="material-symbols-outlined" style="font-size: 14px;">delete</span>
                                    </a>
                                </div>
                                <?php elseif ($role == 'admin' && $row['status'] == 'pending'): ?>
                                <div class="ms-auto d-flex gap-2">
                                    <a href="?page=lapangan&approve=<?= $row['id'] ?>" class="btn-modern btn-success-modern btn-sm" onclick="return confirm('Setujui?')">
                                        <span class="material-symbols-outlined" style="font-size: 14px;">check</span>
                                    </a>
                                    <button type="button" class="btn-modern btn-danger-modern btn-sm" onclick="openRejectModal(<?= $row['id'] ?>)">
                                        <span class="material-symbols-outlined" style="font-size: 14px;">close</span>
                                    </button>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <?php else: ?>
                    <div class="text-center text-white-50 py-5">
                        <span class="material-symbols-outlined fs-1 d-block mb-3">work_off</span>
                        <p>Belum ada dinas lapangan</p>
                        <?php if ($role == 'member'): ?>
                        <button type="button" class="btn-modern btn-success-modern mt-3" onclick="openLapanganModal()">
                            <span class="material-symbols-outlined">add</span>
                            Tambah Lapangan Pertama
                        </button>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Info Panel -->
            <div class="col-lg-4">
                <div class="modern-card mb-4">
                    <h6 class="text-white fw-bold mb-3">
                        <span class="material-symbols-outlined align-middle text-success">info</span>
                        Cara Kerja Lapangan
                    </h6>
                    <div class="space-y-3">
                        <div class="d-flex gap-3">
                            <div class="stat-icon flex-shrink-0" style="background: rgba(16,185,129,0.2); width: 40px; height: 40px;">
                                <span class="material-symbols-outlined" style="color: var(--success); font-size: 20px;">calculate</span>
                            </div>
                            <div>
                                <p class="text-white fw-bold mb-1 small">Perhitungan Cuti</p>
                                <p class="text-white-50 small mb-0">Setiap 10 hari kerja = +1 hari cuti</p>
                            </div>
                        </div>
                        
                        <div class="d-flex gap-3">
                            <div class="stat-icon flex-shrink-0" style="background: rgba(59,130,246,0.2); width: 40px; height: 40px;">
                                <span class="material-symbols-outlined" style="color: var(--info); font-size: 20px;">event</span>
                            </div>
                            <div>
                                <p class="text-white fw-bold mb-1 small">Semua Hari Dihitung</p>
                                <p class="text-white-50 small mb-0">Termasuk weekend & libur nasional</p>
                            </div>
                        </div>
                        
                        <div class="d-flex gap-3">
                            <div class="stat-icon flex-shrink-0" style="background: rgba(245,158,11,0.2); width: 40px; height: 40px;">
                                <span class="material-symbols-outlined" style="color: var(--warning); font-size: 20px;">approval</span>
                            </div>
                            <div>
                                <p class="text-white fw-bold mb-1 small">Otomatis Approved</p>
                                <p class="text-white-50 small mb-0">Lapangan langsung disetujui</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="modern-card">
                    <h6 class="text-white fw-bold mb-3">
                        <span class="material-symbols-outlined align-middle text-warning">tips_and_updates</span>
                        Tips Lapangan
                    </h6>
                    <ul class="text-white-50 small mb-0" style="padding-left: 1.25rem;">
                        <li class="mb-2">Catat semua hari kerja lapangan</li>
                        <li class="mb-2">Termasuk weekend dan libur</li>
                        <li class="mb-2">10 hari = +1 cuti</li>
                        <li class="mb-2">Lapangan otomatis approved</li>
                        <li>Cuti bisa digunakan setelah approved</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Include Lapangan Modal Wizard -->
    <?php include 'components/lapangan_modal_wizard.php'; ?>
    
    <!-- Reject Modal -->
    <div id="rejectModal" class="modal-modern-backdrop">
        <div class="modal-modern" style="max-width: 500px;">
            <div class="modal-modern-header">
                <div class="modal-modern-title">
                    <div class="modal-modern-icon" style="background: rgba(239,68,68,0.2);">
                        <span class="material-symbols-outlined" style="color: var(--danger);">cancel</span>
                    </div>
                    <div class="modal-modern-text">
                        <h5 id="rejectModalTitle">Tolak Lapangan</h5>
                        <p id="rejectModalSubtitle">Alasan penolakan</p>
                    </div>
                </div>
                <button type="button" class="modal-modern-close" onclick="closeRejectModal()">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>
            <div class="modal-modern-body">
                <form method="POST">
                    <input type="hidden" name="reject_id" id="reject_id">
                    <div class="modal-form-group">
                        <label class="modal-form-label">Alasan Penolakan <span class="required">*</span></label>
                        <textarea name="reject_reason" id="reject_reason" class="modal-form-input" rows="4" required placeholder="Jelaskan alasan penolakan..."></textarea>
                    </div>
                    <div class="modal-modern-footer" style="padding: 0; border: none;">
                        <button type="button" class="modal-btn modal-btn-secondary" onclick="closeRejectModal()">Batal</button>
                        <button type="submit" name="submit_reject" class="modal-btn modal-btn-danger">
                            <span class="material-symbols-outlined">cancel</span>
                            Tolak
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    // Switch Member with AJAX (No Page Reload)
    function switchMemberLapangan(memberId, memberName) {
        console.log('🔄 Switching to member:', memberId, memberName);
        
        // Update active tab UI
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
        
        const activeTab = document.getElementById('member-tab-' + memberId);
        if (activeTab) {
            activeTab.classList.add('active');
            const activeAvatar = activeTab.querySelector('.member-avatar');
            const activeName = activeTab.querySelector('.member-name');
            if (activeAvatar) {
                activeAvatar.style.opacity = '1';
                activeAvatar.style.borderColor = '#10b981';
                activeAvatar.style.transform = 'scale(1.1)';
                activeAvatar.style.boxShadow = '0 0 15px rgba(16,185,129,0.4)';
            }
            if (activeName) activeName.style.color = 'white';
        }
        
        // Show loading state on timeline
        const timeline = document.getElementById('lapanganTimeline');
        if (timeline) {
            timeline.innerHTML = `
                <div class="text-center text-white-50 py-5">
                    <div class="spinner-border text-success mb-3" role="status" style="width: 3rem; height: 3rem;">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p>Memuat data ${memberName}...</p>
                </div>
            `;
        }
        
        // Fetch new data via AJAX
        fetch(`ajax/get_lapangan_data.php?member=${memberId}`)
            .then(res => res.json())
            .then(data => {
                console.log('✅ Data loaded:', data);
                updateLapanganData(data);
            })
            .catch(err => {
                console.error('❌ Error loading data:', err);
                // Fallback: reload page
                window.location.href = `?page=lapangan&member=${memberId}`;
            });
    }
    
    // Update Lapangan Data after AJAX fetch
    function updateLapanganData(data) {
        // Reload page as fallback (full AJAX implementation requires backend endpoint)
        window.location.href = `?page=lapangan&member=${data.member_id}`;
    }
    
    // Filter History
    function filterHistory(status) {
        const items = document.querySelectorAll('.timeline-item');
        items.forEach(item => {
            if (status === 'all' || item.dataset.status === status) {
                item.style.display = 'block';
                item.style.animation = 'fadeInUp 0.3s ease';
            } else {
                item.style.display = 'none';
            }
        });
    }
    
    // Open Reject Modal
    function openRejectModal(id) {
        document.getElementById('reject_id').value = id;
        const modal = document.getElementById('rejectModal');
        modal.classList.add('active');
        modal.style.display = 'flex';
    }
    
    // Close Reject Modal
    function closeRejectModal() {
        const modal = document.getElementById('rejectModal');
        modal.classList.remove('active');
        setTimeout(() => {
            modal.style.display = 'none';
        }, 300);
    }
    
    // Add animation keyframes
    const style = document.createElement('style');
    style.textContent = `
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    `;
    document.head.appendChild(style);
    </script>
</body>
</html>
