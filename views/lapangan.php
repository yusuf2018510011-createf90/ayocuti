<?php
require_once 'config/database.php';
require_once 'config/WhatsAppBot.php';

// Session sudah di-start di laman.php, tidak perlu start lagi
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user = $_SESSION['user'];
$role = $user['role'] ?? 'member';
$user_id = $user['id'] ?? null;

if (!$user_id) {
    header("Location: login.php");
    exit;
}

// Check WhatsApp redirect (using static method from WhatsAppBot)
$waData = [];
if (isset($_SESSION['wa_redirect_url'])) {
    $waData = [
        'url' => $_SESSION['wa_redirect_url'],
        'name' => $_SESSION['wa_user_name'] ?? ''
    ];
    unset($_SESSION['wa_redirect_url']);
    unset($_SESSION['wa_user_name']);
}

// Check if user has signature
$userData = $conn->query("SELECT user_signature FROM users WHERE id = $user_id")->fetch_assoc();
$hasSignature = !empty($userData['user_signature']);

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

// Approve Lapangan - ADMIN & ATASAN (via POST with WhatsApp option)
if (isset($_POST['approve']) && ($role == 'admin' || $role == 'atasan')) {
    $id = intval($_POST['approve']);
    $send_whatsapp = isset($_POST['send_whatsapp']) && $_POST['send_whatsapp'] == '1';
    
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
        
        // Send WhatsApp notification using Bot (OPTIONAL)
        if ($send_whatsapp) {
            $memberStmt = $conn->prepare("SELECT name, phone FROM users WHERE id = ?");
            $memberStmt->bind_param("i", $data['user_id']);
            $memberStmt->execute();
            $member = $memberStmt->get_result()->fetch_assoc();
            $memberStmt->close();
            
            if ($member && !empty($member['phone'])) {
                try {
                    $bot = new WhatsAppBot();
                    $bot->sendApprovalNotification(
                        $member['phone'],
                        'lapangan',
                        'approved',
                        $user['name'] ?? 'Admin/Atasan'
                    );
                    error_log("WA Bot: Approval notification sent to {$member['name']}");
                } catch (Exception $e) {
                    error_log("WA Bot Error: " . $e->getMessage());
                }
            }
        }

        $message = "Pengajuan lapangan berhasil disetujui!";
        $messageType = "success";
    }
    header("Location: index.php?page=lapangan&msg=" . urlencode($message) . "&type=" . $messageType);
    exit;
}

// Reject Lapangan - ADMIN & ATASAN
if (isset($_POST['submit_reject']) && ($role == 'admin' || $role == 'atasan')) {
    $id = intval($_POST['reject_id']);
    $reason = trim($_POST['reject_reason']);
    $send_whatsapp = isset($_POST['send_whatsapp']) && $_POST['send_whatsapp'] == '1';
    
    $get = $conn->prepare("SELECT user_id FROM cuti WHERE id = ?");
    $get->bind_param("i", $id);
    $get->execute();
    $data = $get->get_result()->fetch_assoc();
    $get->close();

    if ($data) {
        $member_id = $data['user_id'];
        
        // Get rejector name
        $rejector_name = $user['name'] ?? 'Admin/Atasan';
        
        // Format message with rejector name
        $message_chat = "❌ Pengajuan lapangan Anda ditolak oleh *{$rejector_name}*.\n\n📝 Alasan: {$reason}";
        
        $stmtChat = $conn->prepare("INSERT INTO chat_messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
        $stmtChat->bind_param("iis", $user['id'], $member_id, $message_chat);
        $stmtChat->execute();
        $stmtChat->close();
        
        // Send WhatsApp if requested using Bot
        if ($send_whatsapp) {
            $memberStmt = $conn->prepare("SELECT name, phone FROM users WHERE id = ?");
            $memberStmt->bind_param("i", $member_id);
            $memberStmt->execute();
            $member = $memberStmt->get_result()->fetch_assoc();
            $memberStmt->close();
            
            if ($member && !empty($member['phone'])) {
                try {
                    $bot = new WhatsAppBot();
                    $bot->sendApprovalNotification(
                        $member['phone'],
                        'lapangan',
                        'rejected',
                        $rejector_name,
                        $reason
                    );
                    error_log("WA Bot: Rejection notification sent to {$member['name']}");
                } catch (Exception $e) {
                    error_log("WA Bot Error: " . $e->getMessage());
                }
            }
        }
        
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

// Save Lapangan - MEMBER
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
        if (!$stmt) {
            $_SESSION['error'] = "Database prepare error: " . $conn->error;
            header("Location: index.php?page=lapangan");
            exit;
        }
        $stmt->bind_param("issssiiisis", $user['id'], $tanggal_mulai, $tanggal_selesai, $jenis, $keterangan, $debit, $kredit, $totalDays, $totalDays, $notes, $jenis);
        if (!$stmt->execute()) {
            $_SESSION['error'] = "Gagal menyimpan data lapangan: " . $stmt->error;
        } else {
            $_SESSION['success'] = "Data lapangan berhasil disimpan!";
        }
        $stmt->close();
        recalculateSaldo($conn, $user['id']);
    }

    $_SESSION['success'] = "Data lapangan berhasil disimpan!";
    header("Location: index.php?page=lapangan");
    exit;
}

// Save Lapangan - ADMIN adding for member
if (isset($_POST['save']) && $role == 'admin' && isset($_POST['is_admin_add'])) {
    error_log("🔍 ADMIN LAPANGAN SUBMIT DETECTED");
    error_log("POST data: " . print_r($_POST, true));

    $member_id = intval($_POST['member_id'] ?? 0);
    $edit_id = intval($_POST['edit_id'] ?? 0);
    $tanggal_mulai = trim($_POST['tanggal_mulai']);
    $tanggal_selesai = trim($_POST['tanggal_selesai']);
    $jenis = 'Lapangan';
    $keterangan = trim($_POST['keterangan']);
    $notes = trim($_POST['notes'] ?? '');

    if (empty($member_id)) {
        $_SESSION['error'] = "Member harus dipilih!";
        error_log("❌ ERROR: Member kosong");
        header("Location: index.php?page=lapangan");
        exit;
    }

    if (empty($tanggal_mulai) || empty($tanggal_selesai)) {
        $_SESSION['error'] = "Tanggal mulai dan selesai harus diisi!";
        error_log("❌ ERROR: Tanggal kosong");
        header("Location: index.php?page=lapangan");
        exit;
    }

    $start = strtotime($tanggal_mulai);
    $end = strtotime($tanggal_selesai);
    $totalDays = (int)(floor(($end - $start) / 86400) + 1);
    $kredit = (int)floor($totalDays / 10);
    $debit = 0;

    if ($edit_id > 0) {
        // Update existing - Admin approved directly
        $stmt = $conn->prepare("UPDATE cuti SET tanggal = ?, tanggal_selesai = ?, jenis = ?, keterangan = ?, debit = ?, kredit = ?, total_calendar_days = ?, total_working_days = ?, notes = ?, leave_category = ?, status = 'approved', approved_by = ? WHERE id = ?");
        $stmt->bind_param("ssssiiississi", $tanggal_mulai, $tanggal_selesai, $jenis, $keterangan, $debit, $kredit, $totalDays, $totalDays, $notes, $jenis, $user['id'], $edit_id);
        $stmt->execute();
        $stmt->close();
        recalculateSaldo($conn, $member_id);
        error_log("✅ UPDATE SUCCESS");
    } else {
        // Insert new - Auto approved for admin
        error_log("🔍 LAPANGAN INSERT: member_id=$member_id, tanggal_mulai=$tanggal_mulai, tanggal_selesai=$tanggal_selesai, kredit=$kredit");
        
        $stmt = $conn->prepare("INSERT INTO cuti (user_id, tanggal, tanggal_selesai, jenis, keterangan, debit, kredit, status, approved_by, total_calendar_days, total_working_days, notes, leave_category) VALUES (?, ?, ?, ?, ?, ?, ?, 'approved', ?, ?, ?, ?, ?)");
        if (!$stmt) {
            $_SESSION['error'] = "Database prepare error: " . $conn->error;
            error_log("❌ PREPARE ERROR: " . $conn->error);
            header("Location: index.php?page=lapangan");
            exit;
        }
        $stmt->bind_param("issssiisiiis", $member_id, $tanggal_mulai, $tanggal_selesai, $jenis, $keterangan, $debit, $kredit, $user['id'], $totalDays, $totalDays, $notes, $jenis);
        if (!$stmt->execute()) {
            $_SESSION['error'] = "Gagal menyimpan data lapangan: " . $stmt->error;
            error_log("❌ EXECUTE ERROR: " . $stmt->error . " - SQL State: " . $stmt->sqlstate);
        } else {
            $insert_id = $stmt->insert_id;
            $_SESSION['success'] = "Data lapangan berhasil disimpan untuk member (Auto Approved)!";
            error_log("✅ INSERT SUCCESS - ID: " . $insert_id . " - AUTO APPROVED");
            
            // Send WhatsApp notification if requested
            if (isset($_POST['admin_send_whatsapp']) && $_POST['admin_send_whatsapp'] == '1') {
                // Get member phone
                $memberStmt = $conn->prepare("SELECT name, phone FROM users WHERE id = ?");
                $memberStmt->bind_param("i", $member_id);
                $memberStmt->execute();
                $member = $memberStmt->get_result()->fetch_assoc();
                $memberStmt->close();
                
                if ($member && !empty($member['phone'])) {
                    try {
                        $bot = new WhatsAppBot();
                        
                        // Format message for lapangan
                        $wa_message = "Halo *{$member['name']}*! 👋\n\n";
                        $wa_message .= "🎉 *DINAS LAPANGAN DITAMBAHKAN*\n\n";
                        $wa_message .= "Laporan dinas lapangan kamu telah disetujui!\n\n";
                        $wa_message .= "📊 *Detail:*\n";
                        $wa_message .= "- Periode: " . date('d M Y', strtotime($tanggal_mulai)) . " s/d " . date('d M Y', strtotime($tanggal_selesai)) . "\n";
                        $wa_message .= "- Total Hari: {$totalDays} hari\n";
                        $wa_message .= "- Kredit Cuti: +{$kredit} hari\n\n";
                        $wa_message .= "📝 *Keterangan:*\n{$keterangan}\n\n";
                        $wa_message .= "Untuk detail lebih lanjut, silakan login ke sistem AyoCuti.\n\n";
                        $wa_message .= "*Pengirim: {$user['name']}*\n";
                        $wa_message .= "_(Pesan otomatis dari sistem AyoCuti)_";
                        
                        $result = $bot->sendMessage($member['phone'], $wa_message);
                        if ($result['success']) {
                            error_log("WA Bot: Lapangan notification sent to {$member['name']} (Kredit: $kredit, Total Days: $totalDays)");
                        } else {
                            error_log("WA Bot Error: " . $result['message']);
                        }
                    } catch (Exception $e) {
                        error_log("WA Bot Exception: " . $e->getMessage());
                    }
                }
            }
        }
        $stmt->close();
        recalculateSaldo($conn, $member_id);
    }

    $_SESSION['success'] = "Data lapangan berhasil disimpan!";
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
// For Admin/Atasan, use selected member; for Member, use own ID
$stats_user_id = ($role == 'admin' || $role == 'atasan') ? $selectedMember : $user_id;

// SALDO: Calculate from ALL jenis (cuti + lapangan) like Dashboard
$saldoQuery = $conn->prepare("
    SELECT ROUND(SUM(kredit - debit), 0) as total_sisa
    FROM cuti
    WHERE user_id = ? AND status = 'approved'
");
$saldoQuery->bind_param("i", $stats_user_id);
$saldoQuery->execute();
$saldoResult = $saldoQuery->get_result()->fetch_assoc();
$saldoQuery->close();

$sisaCuti = (int)($saldoResult['total_sisa'] ?? 0);

// Statistics: Only for lapangan jenis
$statsQuery = $conn->prepare("
    SELECT
        SUM(CASE WHEN LOWER(jenis) = 'lapangan' AND status = 'approved' THEN kredit ELSE 0 END) as total_earned,
        COUNT(*) as total_records,
        SUM(CASE WHEN status='pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status='approved' THEN 1 ELSE 0 END) as approved
    FROM cuti
    WHERE user_id = ?
");
$statsQuery->bind_param("i", $stats_user_id);
$statsQuery->execute();
$statsResult = $statsQuery->get_result()->fetch_assoc();
$statsQuery->close();

$totalEarned = (int)($statsResult['total_earned'] ?? 0);
$totalRecords = (int)($statsResult['total_records'] ?? 0);
$pendingCount = (int)($statsResult['pending'] ?? 0);
$approvedCount = (int)($statsResult['approved'] ?? 0);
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
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --info: #3b82f6;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #0a0b1e 0%, #1a1b3a 100%);
            min-height: 100vh;
            overflow-x: hidden;
        }
        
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
        
        @media (max-width: 768px) {
            .lapangan-hero { padding: 1.5rem; }
            .stat-card-modern { padding: 1rem; }
            .timeline { padding-left: 1.5rem; }
            .timeline-item { padding-left: 1rem; }
            .timeline-item::before { left: -1.5rem; width: 10px; height: 10px; }
        }
        
        @media (max-width: 576px) {
            .lapangan-hero { padding: 1rem; }
            .stat-card-modern { padding: 0.75rem; }
            .timeline { padding-left: 1rem; }
            .timeline-item::before { left: -1rem; width: 8px; height: 8px; }
        }
    </style>
    
    <!-- Holiday cache for JavaScript -->
    <?php
    $holidayFile = __DIR__ . '/../ajax/holiday_cache.json';
    $holidayData = [];
    if (file_exists($holidayFile)) {
        $jsonContent = file_get_contents($holidayFile);
        $holidayData = json_decode($jsonContent, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log('Holiday JSON Error: ' . json_last_error_msg());
            $holidayData = [];
        }
    }
    ?>
    <script>
        window.holidayCache = <?php echo json_encode($holidayData ?: []); ?>;
        console.log('📅 Holiday cache loaded:', Object.keys(window.holidayCache || {}).length, 'holidays');
    </script>
</head>
<body>
    <div class="container-fluid px-3 px-md-4 py-4">
        <!-- Hidden input with fresh signature from database -->
        <input type="hidden" name="user_signature_hidden" value="<?= htmlspecialchars($userData['user_signature'] ?? '') ?>">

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
                                <?php if ($role == 'admin'): ?>
                                    Lapangan Member
                                <?php elseif ($role == 'atasan'): ?>
                                    Monitoring Lapangan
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
                            <p class="text-white-50 small mb-0">Semakin banyak dinas lapangan, semakin banyak cuti!</p>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!$hasSignature): ?>
                    <div class="alert alert-warning d-flex align-items-center gap-3" style="background: rgba(245,158,11,0.1); border: 1px solid rgba(245,158,11,0.3); border-radius: 12px;">
                        <span class="material-symbols-outlined text-warning" style="font-size: 24px;">warning</span>
                        <div class="flex-grow-1">
                            <p class="text-white fw-bold mb-1">⚠️ Signature Belum Diatur</p>
                            <p class="text-white-50 small mb-0">Atur tanda tangan digital sebelum menambah laporan lapangan</p>
                        </div>
                        <a href="?page=settings" class="btn btn-warning btn-sm">Atur</a>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="col-lg-4">
                    <div class="text-end">
                        <?php if ($role == 'member'): ?>
                        <button type="button" class="btn-modern btn-success-modern btn-lg" onclick="openLapanganModal()" id="btnTambahLapangan">
                            <span class="material-symbols-outlined">add</span>
                            Tambah Lapangan
                        </button>
                        <script>
                        // Check if signature is required for member
                        const hasSignatureMember = <?= $hasSignature ? 'true' : 'false' ?>;
                        const btnMember = document.getElementById('btnTambahLapangan');
                        if (!hasSignatureMember && btnMember) {
                            btnMember.disabled = true;
                            btnMember.title = 'Atur signature terlebih dahulu di Settings';
                            btnMember.style.opacity = '0.5';
                            btnMember.style.cursor = 'not-allowed';
                        }
                        </script>
                        <?php elseif ($role == 'admin'): ?>
                        <button type="button" class="btn-modern btn-success-modern btn-lg" onclick="openAddLapanganModal()" id="btnTambahLapanganAdmin">
                            <span class="material-symbols-outlined">person_add</span>
                            Tambah Lapangan Member
                        </button>
                        <script>
                        // Check if signature is required for admin
                        const hasSignatureAdminLapangan = <?= $hasSignature ? 'true' : 'false' ?>;
                        const btnAdminLapangan = document.getElementById('btnTambahLapanganAdmin');
                        if (!hasSignatureAdminLapangan && btnAdminLapangan) {
                            btnAdminLapangan.disabled = true;
                            btnAdminLapangan.title = 'Atur signature terlebih dahulu di Settings';
                            btnAdminLapangan.style.opacity = '0.5';
                            btnAdminLapangan.style.cursor = 'not-allowed';
                        }
                        </script>
                        <?php endif; ?>
                        <p class="text-white-50 small mt-2 mb-0">
                            <span class="material-symbols-outlined align-middle" style="font-size: 16px;">update</span>
                            Update: <?= date('d M Y H:i') ?>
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
                            <p class="text-white-50 mb-1 small text-uppercase" style="font-size: 10px;">Total Earned</p>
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
                            <p class="text-white-50 mb-1 small text-uppercase" style="font-size: 10px;">Sisa Cuti</p>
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
                            <p class="text-white-50 mb-1 small text-uppercase" style="font-size: 10px;">Total Record</p>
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
                            <p class="text-white-50 mb-1 small text-uppercase" style="font-size: 10px;">Approved</p>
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
        
        <!-- User Tabs with Circle Avatar (Admin/Atasan only) -->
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
                       style="display: flex; flex-direction: column; align-items: center; gap: 6px; padding: 8px; background: transparent; border: none; border-radius: 12px; transition: all 0.3s; cursor: pointer; min-width: 70px;">
                        <img src="<?= htmlspecialchars(!empty($m['profile_photo']) ? $m['profile_photo'] : 'uploads/profile/default.png') ?>"
                             alt="<?= htmlspecialchars($m['name']) ?>"
                             class="member-avatar"
                             loading="lazy"
                             style="width: 56px; height: 56px; border-radius: 50%; object-fit: cover; border: 2px solid rgba(255, 255, 255, 0.1); transition: all 0.3s;">
                        <span class="member-name" style="font-size: 11px; color: rgba(255, 255, 255, 0.6); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 64px; text-align: center; font-weight: 500;"><?= htmlspecialchars(explode(' ', $m['name'])[0]) ?></span>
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
                            <div class="d-flex gap-3 align-items-center">
                                <div>
                                    <p class="text-white-50 mb-0" style="font-size: 10px;">Total Hari</p>
                                    <p class="text-white fw-bold mb-0" style="font-size: 14px;"><?= $row['total_calendar_days'] ?? $row['debit'] ?></p>
                                </div>
                                <div>
                                    <p class="text-white-50 mb-0" style="font-size: 10px;">Cuti Didapat</p>
                                    <p class="text-success fw-bold mb-0" style="font-size: 14px;">+<?= $row['kredit'] ?></p>
                                </div>
                                <?php if ($row['status'] == 'approved'): ?>
                                <div class="ms-auto d-flex gap-2">
                                    <a href="ajax/export_lapangan_pdf.php?id=<?= $row['id'] ?>" target="_blank" class="btn-modern btn-primary-modern btn-sm" title="Export PDF">
                                        <span class="material-symbols-outlined" style="font-size: 14px;">picture_as_pdf</span>
                                    </a>
                                    <?php if ($role == 'admin'): ?>
                                    <a href="?page=lapangan&delete=<?= $row['id'] ?>" class="btn-modern btn-danger-modern btn-sm" title="Delete" onclick="return confirm('Hapus data lapangan ini?')">
                                        <span class="material-symbols-outlined" style="font-size: 14px;">delete</span>
                                    </a>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                                <?php if ($role == 'member' && $row['status'] == 'pending'): ?>
                                <div class="ms-auto">
                                    <a href="?page=lapangan&delete=<?= $row['id'] ?>" class="btn-modern btn-danger-modern btn-sm" onclick="return confirm('Hapus?')">
                                        <span class="material-symbols-outlined" style="font-size: 14px;">delete</span>
                                    </a>
                                </div>
                                <?php elseif ($role == 'admin' && $row['status'] == 'pending'): ?>
                                <div class="ms-auto d-flex gap-2">
                                    <button type="button" class="btn-modern btn-success-modern btn-sm" onclick="openApproveModal(<?= $row['id'] ?>)">
                                        <span class="material-symbols-outlined" style="font-size: 14px;">check</span>
                                    </button>
                                    <button type="button" class="btn-modern btn-danger-modern btn-sm" onclick="openRejectModal(<?= $row['id'] ?>)">
                                        <span class="material-symbols-outlined" style="font-size: 14px;">cancel</span>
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
    
    <!-- Include Modal -->
    <?php include 'components/lapangan_modal_wizard.php'; ?>

    <!-- Reject Modal -->
    <div id="rejectModal" class="modal-modern-backdrop" style="display: none; opacity: 0; z-index: -1;">
        <div class="modal-modern" style="max-width: 500px;">
            <div class="modal-modern-header">
                <div class="modal-modern-title">
                    <div class="modal-modern-icon" style="background: rgba(239,68,68,0.2);">
                        <span class="material-symbols-outlined" style="color: var(--danger);">cancel</span>
                    </div>
                    <div class="modal-modern-text">
                        <h5>Tolak Lapangan</h5>
                        <p>Alasan penolakan</p>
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
                        <textarea name="reject_reason" id="reject_reason" class="modal-form-input" rows="4" required placeholder="Tulis alasan penolakan..."></textarea>
                    </div>
                    
                    <!-- WhatsApp Notification Option -->
                    <div class="modal-form-group">
                        <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; padding: 10px; background: rgba(37,211,102,0.1); border: 1px solid rgba(37,211,102,0.3); border-radius: 8px;">
                            <input type="checkbox" name="send_whatsapp" id="reject_send_whatsapp" value="1" style="width: 18px; height: 18px; cursor: pointer;">
                            <span style="color: rgba(255,255,255,0.9); font-size: 0.875rem; display: flex; align-items: center; gap: 8px;">
                                <span style="color: #25D366;">📱</span>
                                Kirim notifikasi WhatsApp ke member
                            </span>
                        </label>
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

    <!-- APPROVE MODAL -->
    <div id="approveModal" class="modal-modern-backdrop" style="display: none; opacity: 0; z-index: -1;">
        <div class="modal-modern" style="max-width: 500px;">
            <div class="modal-modern-header">
                <div class="modal-modern-title">
                    <div class="modal-modern-icon" style="background: rgba(16,185,129,0.2);">
                        <span class="material-symbols-outlined" style="color: #10b981;">check_circle</span>
                    </div>
                    <div class="modal-modern-text">
                        <h5>Setujui Lapangan?</h5>
                        <p>Konfirmasi persetujuan Anda</p>
                    </div>
                </div>
                <button type="button" class="modal-modern-close" onclick="closeApproveModal()">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>
            <div class="modal-modern-body">
                <form method="POST">
                    <input type="hidden" name="approve" id="approve_id">
                    
                    <div class="alert alert-info d-flex align-items-center gap-2" style="background: rgba(59,130,246,0.1); border: 1px solid rgba(59,130,246,0.3); border-radius: 8px; padding: 12px;">
                        <span class="material-symbols-outlined" style="color: #3b82f6;">info</span>
                        <p class="text-white small mb-0">Pengajuan ini akan disetujui dan saldo member akan diperbarui.</p>
                    </div>
                    
                    <!-- WhatsApp Notification Option -->
                    <div class="modal-form-group" style="margin-top: 15px;">
                        <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; padding: 12px; background: rgba(37,211,102,0.1); border: 1px solid rgba(37,211,102,0.3); border-radius: 8px;">
                            <input type="checkbox" name="send_whatsapp" id="approve_send_whatsapp" value="1" style="width: 18px; height: 18px; cursor: pointer;">
                            <span style="color: rgba(255,255,255,0.9); font-size: 0.875rem; display: flex; align-items: center; gap: 8px;">
                                <span style="color: #25D366;">📱</span>
                                Kirim notifikasi WhatsApp ke member
                            </span>
                        </label>
                        <small class="text-white-50" style="font-size: 10px; display: block; margin-top: 5px;">Member akan menerima pesan WhatsApp tentang persetujuan ini</small>
                    </div>
                    
                    <div class="modal-modern-footer" style="padding: 0; border: none; margin-top: 20px;">
                        <button type="button" class="modal-btn modal-btn-secondary" onclick="closeApproveModal()">Batal</button>
                        <button type="submit" class="modal-btn modal-btn-success">
                            <span class="material-symbols-outlined">check_circle</span>
                            Setujui
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
    // Reject Modal Functions (Same pattern as users.php)
    function openRejectModal(id) {
        const modal = document.getElementById('rejectModal');
        if (modal) {
            document.getElementById('reject_id').value = id;
            modal.style.display = 'flex';
            modal.style.zIndex = '1000000';
            setTimeout(() => { modal.style.opacity = '1'; }, 10);
            document.body.style.overflow = 'hidden';
        }
    }

    function closeRejectModal() {
        const modal = document.getElementById('rejectModal');
        if (modal) {
            modal.style.opacity = '0';
            setTimeout(() => {
                modal.style.display = 'none';
                modal.style.zIndex = '-1';
                document.body.style.overflow = '';
            }, 300);
        }
    }

    // Approve Modal Functions
    function openApproveModal(id) {
        const modal = document.getElementById('approveModal');
        if (modal) {
            document.getElementById('approve_id').value = id;
            document.getElementById('approve_send_whatsapp').checked = false; // Reset checkbox
            modal.style.display = 'flex';
            modal.style.zIndex = '1000000';
            setTimeout(() => { modal.style.opacity = '1'; }, 10);
            document.body.style.overflow = 'hidden';
        }
    }

    function closeApproveModal() {
        const modal = document.getElementById('approveModal');
        if (modal) {
            modal.style.opacity = '0';
            setTimeout(() => {
                modal.style.display = 'none';
                modal.style.zIndex = '-1';
                document.body.style.overflow = '';
            }, 300);
        }
    }

    // Close modal when clicking outside
    document.getElementById('rejectModal')?.addEventListener('click', function(e) {
        if (e.target === this) closeRejectModal();
    });

    document.getElementById('approveModal')?.addEventListener('click', function(e) {
        if (e.target === this) closeApproveModal();
    });

    // Close modal on ESC key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeRejectModal();
            closeApproveModal();
        }
    });
    
    // Auto-open WhatsApp if redirect URL exists
    <?php if (!empty($waData['url'])): ?>
    setTimeout(function() {
        const waUrl = '<?php echo $waData['url']; ?>';
        const userName = '<?php echo $waData['name']; ?>';
        
        if (confirm('✅ Penolakan berhasil!\n\n📱 Buka WhatsApp untuk mengirim notifikasi ke ' + userName + '?')) {
            window.open(waUrl, '_blank');
        }
    }, 500);
    <?php endif; ?>

    // AJAX Switch Member (Same as Dashboard)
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
                activeAvatar.style.boxShadow = '0 0 20px rgba(16,185,129,0.4)';
            }
            if (activeName) activeName.style.color = 'white';
        }
        
        // Show loading state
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
        
        // Update statistics loading
        document.querySelectorAll('.stat-value').forEach(el => {
            el.textContent = '...';
        });
        
        // Fetch new data via AJAX
        fetch(`ajax/get_member_data.php?page=lapangan&member=${memberId}`)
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
        // Update statistics
        if (data.stats) {
            document.querySelector('.stat-card-modern:nth-child(1) .stat-value').textContent = '+' + data.stats.total_earned;
            document.querySelector('.stat-card-modern:nth-child(2) .stat-value').textContent = data.stats.sisa_cuti + ' Hari';
            document.querySelector('.stat-card-modern:nth-child(3) .stat-value').textContent = data.stats.total_records;
            document.querySelector('.stat-card-modern:nth-child(4) .stat-value').textContent = data.stats.approved;
        }
        
        // Update timeline
        const timeline = document.getElementById('lapanganTimeline');
        if (timeline && data.timeline) {
            timeline.innerHTML = data.timeline;
        }
        
        // Re-run animations
        document.querySelectorAll('.animate-fade-in-up').forEach(el => {
            el.style.animation = 'none';
            el.offsetHeight; // Trigger reflow
            el.style.animation = 'fadeInUp 0.6s ease forwards';
        });
    }
    </script>
</body>
</html>
