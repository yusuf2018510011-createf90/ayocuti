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

// Disable error output for AJAX calls
ini_set('display_errors', 0);

// Get fresh user data from database to ensure signature is up-to-date
$userDataQuery = $conn->prepare("SELECT user_signature FROM users WHERE id = ?");
$userDataQuery->bind_param("i", $user_id);
$userDataQuery->execute();
$userData = $userDataQuery->get_result()->fetch_assoc();
$userDataQuery->close();
$hasSignature = !empty($userData['user_signature']);

/* ================= FUNCTION: RECALCULATE SALDO ================= */
function recalculateSaldo($conn, $user_id) {
    error_log("RECALCULATE SALDO START: user_id=$user_id");
    
    $reset = $conn->prepare("UPDATE cuti SET saldo = 0 WHERE user_id = ?");
    $reset->bind_param("i", $user_id);
    $reset->execute();
    $reset->close();

    $stmt = $conn->prepare("
        SELECT id, debit, kredit, jenis, tanggal
        FROM cuti
        WHERE user_id = ? AND status = 'approved'
        ORDER BY tanggal ASC, id ASC
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $rows = $stmt->get_result();

    error_log("RECALCULATE: found " . $rows->num_rows . " approved records");
    
    $runningSaldo = 0;
    while ($r = $rows->fetch_assoc()) {
        $runningSaldo = $runningSaldo - $r['debit'] + $r['kredit'];
        $roundedSaldo = round($runningSaldo, 0);
        error_log("RECALCULATE: id=" . $r['id'] . ", debit=" . $r['debit'] . ", kredit=" . $r['kredit'] . ", running_saldo=$roundedSaldo");
        
        $update = $conn->prepare("UPDATE cuti SET saldo = ? WHERE id = ?");
        $update->bind_param("ii", $roundedSaldo, $r['id']);
        $update->execute();
        $update->close();
    }
    $stmt->close();

    error_log("RECALCULATE SALDO END: final_saldo=$roundedSaldo");
    return (int)$roundedSaldo;
}

/* ================= HANDLE FORM SUBMISSIONS ================= */

// Approve Cuti - ADMIN & ATASAN
if (isset($_GET['approve']) && ($role == 'admin' || $role == 'atasan')) {
    $id = intval($_GET['approve']);
    $get = $conn->prepare("SELECT user_id FROM cuti WHERE id = ? AND LOWER(jenis) = 'cuti'");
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
        
        // Send WhatsApp notification using Bot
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
                    'cuti',
                    'approved',
                    $user['name'] ?? 'Admin/Atasan'
                );
                error_log("WA Bot: Approval notification sent to {$member['name']}");
            } catch (Exception $e) {
                error_log("WA Bot Error: " . $e->getMessage());
            }
        }
        
        $message = "Pengajuan cuti berhasil disetujui!";
        $messageType = "success";
    }
    header("Location: index.php?page=cuti&msg=" . urlencode($message) . "&type=" . $messageType);
    exit;
}

// Reject Cuti - ADMIN & ATASAN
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
        $message_chat = "❌ Pengajuan cuti Anda ditolak oleh *{$rejector_name}*.\n\n📝 Alasan: {$reason}";
        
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
                        'cuti',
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
    header("Location: index.php?page=cuti&msg=" . urlencode($message) . "&type=" . $messageType);
    exit;
}

// Save Cuti (Insert/Update) - For Member OR Admin adding for member
if (isset($_POST['save'])) {
    $edit_id = intval($_POST['edit_id'] ?? 0);
    $jenis = 'Cuti';
    $keterangan = trim($_POST['keterangan'] ?? trim($_POST['admin_keterangan'] ?? ''));
    $notes = trim($_POST['notes'] ?? trim($_POST['admin_notes'] ?? ''));
    $user_signature = trim($_POST['user_signature'] ?? '');

    // Check if admin is adding for member with debit/kredit
    $is_admin_add = isset($_POST['is_admin_add']) && $_POST['is_admin_add'] == '1';
    $actual_user_id = $user_id;

    if ($is_admin_add && ($role == 'admin' || $role == 'atasan')) {
        $actual_user_id = intval($_POST['member_id'] ?? 0);
        if (!$actual_user_id) {
            $_SESSION['error'] = "Member harus dipilih!";
            header("Location: index.php?page=cuti");
            exit;
        }

        // Admin/Atasan mode: Check transaction type (NEW - separate Debit/Kredit flow)
        $admin_transaksi_jenis = $_POST['admin_transaksi_jenis'] ?? 'debit';
        
        if ($admin_transaksi_jenis === 'debit') {
            // Debit mode: calculate from date range (skip weekend)
            $tanggal_mulai = trim($_POST['admin_tanggal_mulai'] ?? '');
            $tanggal_selesai = trim($_POST['admin_tanggal_selesai'] ?? '');
            
            if (empty($tanggal_mulai) || empty($tanggal_selesai)) {
                $_SESSION['error'] = "Tanggal mulai dan selesai harus diisi untuk Debit!";
                header("Location: index.php?page=cuti");
                exit;
            }
            
            $start = strtotime($tanggal_mulai);
            $end = strtotime($tanggal_selesai);
            $debit = 0;
            
            // Calculate working days (skip weekend)
            for ($d = $start; $d <= $end; $d += 86400) {
                $day = date('w', $d);
                if ($day == 0 || $day == 6) continue; // Skip weekend
                $debit++;
            }
            $kredit = 0;
            
            $totalCalendarDays = (int)(floor(($end - $start) / 86400) + 1);
            $totalWorkingDays = (int)$debit;
        } else {
            // Kredit mode: manual input
            // Check both admin_kredit_manual and admin_kredit for backwards compatibility
            $kredit = intval($_POST['admin_kredit_manual'] ?? $_POST['admin_kredit'] ?? 0);
            $debit = 0;
            $tanggal_mulai = date('Y-m-d');
            $tanggal_selesai = date('Y-m-d');
            $totalCalendarDays = (int)$kredit;
            $totalWorkingDays = (int)$kredit;
            
            error_log("KREDIT MODE: admin_kredit_manual=" . ($_POST['admin_kredit_manual'] ?? 'NOT_SET') . ", admin_kredit=" . ($_POST['admin_kredit'] ?? 'NOT_SET') . ", final_kredit=$kredit");
        }
        
        $status = 'approved';
        $approved_by = $user['id'];
        
        error_log("ADMIN/ATASAN MODE: role=$role, user_id=" . $user['id'] . ", approved_by=$approved_by");
    } else {
        // Member mode: calculate from dates
        $tanggal_mulai = trim($_POST['tanggal_mulai']);
        $tanggal_selesai = trim($_POST['tanggal_selesai']);

        if (empty($tanggal_mulai) || empty($tanggal_selesai)) {
            $_SESSION['error'] = "Tanggal mulai dan selesai harus diisi!";
            header("Location: index.php?page=cuti");
            exit;
        }

        // Calculate debit (working days only)
        $start = strtotime($tanggal_mulai);
        $end = strtotime($tanggal_selesai);
        $debit = 0;

        $holidayFile = __DIR__ . '/../ajax/holiday_cache.json';
        $holidayData = [];
        if (file_exists($holidayFile)) {
            $holidayData = json_decode(file_get_contents($holidayFile), true);
        }

        for ($d = $start; $d <= $end; $d += 86400) {
            $day = date('w', $d);
            $iso = date('Y-m-d', $d);
            if ($day == 0 || $day == 6) continue;
            if (isset($holidayData[$iso])) continue;
            $debit++;
        }
        $kredit = 0;

        $totalCalendarDays = (int)(floor(($end - $start) / 86400) + 1);
        $totalWorkingDays = (int)$debit;
        $debit = (int)$debit;
        $kredit = (int)$kredit;
        
        $status = 'pending';
        $approved_by = NULL;
    }

    if ($edit_id > 0) {
        // Edit existing
        $checkStmt = $conn->prepare("SELECT status FROM cuti WHERE id = ? AND user_id = ?");
        $checkStmt->bind_param("ii", $edit_id, $actual_user_id);
        $checkStmt->execute();
        $currentStatus = $checkStmt->get_result()->fetch_assoc()['status'] ?? '';
        $checkStmt->close();

        if ($currentStatus === 'approved') {
            $_SESSION['error'] = "Cuti yang sudah disetujui tidak dapat diedit!";
            header("Location: index.php?page=cuti");
            exit;
        }

        // For edit: keep existing status if admin, otherwise pending
        $new_status = ($is_admin_add && $role == 'admin') ? 'approved' : 'pending';
        $new_approved_by = ($is_admin_add && $role == 'admin') ? $user['id'] : NULL;

        $stmt = $conn->prepare("UPDATE cuti SET tanggal = ?, tanggal_selesai = ?, jenis = ?, keterangan = ?, debit = ?, kredit = ?, total_calendar_days = ?, total_working_days = ?, notes = ?, leave_category = ?, user_signature = ?, status = ?, approved_by = ? WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ssssiiississisi", $tanggal_mulai, $tanggal_selesai, $jenis, $keterangan, $debit, $kredit, $totalCalendarDays, $totalWorkingDays, $notes, $jenis, $user_signature, $new_status, $new_approved_by, $edit_id, $actual_user_id);
        $stmt->execute();
        $stmt->close();
        recalculateSaldo($conn, $actual_user_id);
    } else {
        // Insert new - Admin/Atasan adding for member or member submitting
        // For admin/atasan adding, status should be 'approved', for member 'pending'
        $status = ($is_admin_add && ($role == 'admin' || $role == 'atasan')) ? 'approved' : 'pending';
        $approved_by = ($is_admin_add && ($role == 'admin' || $role == 'atasan')) ? $user['id'] : NULL;

        // Debug log
        error_log("CUTI SAVE: is_admin_add=" . ($is_admin_add ? '1' : '0') . ", role=$role, status=$status, approved_by=" . ($approved_by ?? 'NULL'));
        error_log("CUTI SAVE: debit=$debit, kredit=$kredit, totalCalendarDays=$totalCalendarDays, totalWorkingDays=$totalWorkingDays");

        $stmt = $conn->prepare("INSERT INTO cuti (user_id, tanggal, tanggal_selesai, jenis, keterangan, debit, kredit, saldo, status, approved_by, total_calendar_days, total_working_days, notes, leave_category, user_signature) VALUES (?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?, ?, ?, ?)");
        // 14 parameters: i=user_id, s=tanggal, s=tanggal_selesai, s=jenis, s=keterangan, i=debit, i=kredit, s=status, i=approved_by, i=total_calendar_days, i=total_working_days, s=notes, s=leave_category, s=user_signature
        $stmt->bind_param("issssiisiiisss", $actual_user_id, $tanggal_mulai, $tanggal_selesai, $jenis, $keterangan, $debit, $kredit, $status, $approved_by, $totalCalendarDays, $totalWorkingDays, $notes, $jenis, $user_signature);
        if (!$stmt->execute()) {
            $_SESSION['error'] = "Gagal menyimpan: " . $stmt->error;
            error_log("CUTI INSERT ERROR: " . $stmt->error);
        } else {
            $insert_id = $stmt->insert_id;
            $is_admin_or_atasan = ($is_admin_add && ($role == 'admin' || $role == 'atasan'));
            $_SESSION['success'] = $is_admin_or_atasan ? "Cuti berhasil ditambahkan untuk member (Auto Approved)!" : "Pengajuan cuti berhasil disimpan!";
            error_log("CUTI INSERT SUCCESS: ID=$insert_id, status=$status, debit=$debit, kredit=$kredit");
            
            // Verify insert
            $verify = $conn->query("SELECT debit, kredit, saldo FROM cuti WHERE id = $insert_id")->fetch_assoc();
            error_log("CUTI VERIFY: debit=" . $verify['debit'] . ", kredit=" . $verify['kredit'] . ", saldo=" . $verify['saldo']);
            
            // Send WhatsApp notification if requested (Admin/Atasan only)
            if ($is_admin_or_atasan && isset($_POST['admin_send_whatsapp']) && $_POST['admin_send_whatsapp'] == '1') {
                // Get member phone and calculate remaining cuti (from ALL jenis: cuti + lapangan)
                $memberStmt = $conn->prepare("SELECT name, phone FROM users WHERE id = ?");
                $memberStmt->bind_param("i", $actual_user_id);
                $memberStmt->execute();
                $member = $memberStmt->get_result()->fetch_assoc();
                $memberStmt->close();
                
                if ($member && !empty($member['phone'])) {
                    // Calculate total remaining cuti from ALL approved records (cuti + lapangan)
                    $saldoStmt = $conn->prepare("
                        SELECT ROUND(SUM(kredit - debit), 0) as total_sisa
                        FROM cuti
                        WHERE user_id = ? AND status = 'approved'
                    ");
                    $saldoStmt->bind_param("i", $actual_user_id);
                    $saldoStmt->execute();
                    $saldoResult = $saldoStmt->get_result()->fetch_assoc();
                    $saldoStmt->close();
                    
                    $remainingCuti = (int)($saldoResult['total_sisa'] ?? 0);
                    
                    // Also get total earned from lapangan only
                    $earnedStmt = $conn->prepare("
                        SELECT ROUND(SUM(kredit), 0) as total_earned
                        FROM cuti
                        WHERE user_id = ? AND status = 'approved' AND LOWER(jenis) = 'lapangan'
                    ");
                    $earnedStmt->bind_param("i", $actual_user_id);
                    $earnedStmt->execute();
                    $earnedResult = $earnedStmt->get_result()->fetch_assoc();
                    $earnedStmt->close();
                    
                    $totalEarned = (int)($earnedResult['total_earned'] ?? 0);
                    
                    try {
                        $bot = new WhatsAppBot();
                        
                        if ($debit > 0) {
                            // Debit - reduction message
                            $wa_message = "Halo *{$member['name']}*! 👋\n\n";
                            $wa_message .= "⚠️ *JATAH CUTI DIKURANGI*\n\n";
                            $wa_message .= "Jatah cuti kamu telah dikurangi sebanyak *{$debit} hari*.\n\n";
                            $wa_message .= "📊 *Sisa cuti kamu: {$remainingCuti} hari*\n";
                            $wa_message .= "💼 *Total Earned dari Lapangan: {$totalEarned} hari*\n\n";
                            $wa_message .= "Untuk detail lebih lanjut, silakan login ke sistem AyoCuti.\n\n";
                            $wa_message .= "*Pengirim: {$user['name']}*\n";
                            $wa_message .= "_(Pesan otomatis dari sistem AyoCuti)_";
                        } else if ($kredit > 0) {
                            // Kredit - addition message
                            $wa_message = "Halo *{$member['name']}*! 👋\n\n";
                            $wa_message .= "🎉 *ASYIK! CUTI DITAMBAHKAN*\n\n";
                            $wa_message .= "Cuti kamu baru saja ditambahkan sebanyak *{$kredit} hari*.\n\n";
                            $wa_message .= "📊 *Sisa cuti kamu: {$remainingCuti} hari*\n";
                            $wa_message .= "💼 *Total Earned dari Lapangan: {$totalEarned} hari*\n\n";
                            $wa_message .= "Untuk detail lebih lanjut, silakan login ke sistem AyoCuti.\n\n";
                            $wa_message .= "*Pengirim: {$user['name']}*\n";
                            $wa_message .= "_(Pesan otomatis dari sistem AyoCuti)_";
                        }
                        
                        if (isset($wa_message)) {
                            $result = $bot->sendMessage($member['phone'], $wa_message);
                            if ($result['success']) {
                                error_log("WA Bot: Cuti notification sent to {$member['name']} (Debit: $debit, Kredit: $kredit, Remaining: $remainingCuti, Total Earned: $totalEarned)");
                            } else {
                                error_log("WA Bot Error: " . $result['message']);
                            }
                        }
                    } catch (Exception $e) {
                        error_log("WA Bot Exception: " . $e->getMessage());
                    }
                }
            }
        }
        $stmt->close();
        
        // Recalculate saldo and log result
        $is_admin_or_atasan = ($is_admin_add && ($role == 'admin' || $role == 'atasan'));
        error_log("CUTI BEFORE RECALCULATE: user_id=$actual_user_id, is_admin_add=" . ($is_admin_add ? '1' : '0') . ", role=$role");
        $new_saldo = recalculateSaldo($conn, $actual_user_id);
        error_log("CUTI AFTER RECALCULATE: user_id=$actual_user_id, new_saldo=$new_saldo, is_admin_or_atasan=" . ($is_admin_or_atasan ? '1' : '0'));
        
        // Verify saldo update
        $check_saldo = $conn->query("SELECT id, debit, kredit, saldo FROM cuti WHERE user_id = $actual_user_id AND status = 'approved' ORDER BY id DESC LIMIT 5");
        while ($row = $check_saldo->fetch_assoc()) {
            error_log("CUTI SALDO CHECK: id=" . $row['id'] . ", debit=" . $row['debit'] . ", kredit=" . $row['kredit'] . ", saldo=" . $row['saldo']);
        }
    }
    header("Location: index.php?page=cuti");
    exit;
}

// Delete Cuti
if (isset($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    if ($role == 'member') {
        $stmt = $conn->prepare("DELETE FROM cuti WHERE id = ? AND user_id = ? AND status = 'pending'");
        $stmt->bind_param("ii", $delete_id, $user['id']);
        if ($stmt->execute()) {
            recalculateSaldo($conn, $user['id']);
            $_SESSION['success'] = "Data cuti berhasil dihapus!";
        }
        $stmt->close();
    } elseif ($role == 'admin' || $role == 'atasan') {
        $stmt = $conn->prepare("DELETE FROM cuti WHERE id = ?");
        $stmt->bind_param("i", $delete_id);
        if ($stmt->execute()) {
            $_SESSION['success'] = "Data cuti berhasil dihapus!";
        }
        $stmt->close();
    }
    header("Location: index.php?page=cuti");
    exit;
}

// Admin: Add Cuti for Member
if (isset($_POST['add_cuti_member']) && $role == 'admin') {
    $member_id = intval($_POST['member_id']);
    $jenis = 'Cuti';
    $keterangan = trim($_POST['keterangan']);
    $debit = intval($_POST['debit'] ?? 0);
    $kredit = intval($_POST['kredit'] ?? 0);

    $stmt = $conn->prepare("
        INSERT INTO cuti (user_id, tanggal, tanggal_selesai, jenis, keterangan, debit, kredit, saldo, status, approved_by, leave_category)
        VALUES (?, NOW(), NOW(), ?, ?, ?, ?, 0, 'approved', ?, ?)
    ");
    $stmt->bind_param("issiiis", $member_id, $jenis, $keterangan, $debit, $kredit, $user['id'], $jenis);

    if ($stmt->execute()) {
        recalculateSaldo($conn, $member_id);
        $_SESSION['success'] = "Kredit cuti berhasil ditambahkan!";
    }
    $stmt->close();

    header("Location: index.php?page=cuti");
    exit;
}

/* ================= GET DATA FOR DISPLAY ================= */

// Admin & Atasan can view all with tabs
if ($role == 'admin' || $role == 'atasan') {
    $members = $conn->query("SELECT id, name, profile_photo FROM users WHERE role = 'member' ORDER BY name ASC");
    $membersArray = [];
    while($m = $members->fetch_assoc()) {
        $membersArray[] = $m;
    }
    $selectedMember = $_GET['member'] ?? ($membersArray[0]['id'] ?? 0);

    $stmt = $conn->prepare("SELECT cuti.*, users.name AS member_name, users.profile_photo, au.name AS approved_by_name, au.jabatan AS approved_by_jabatan FROM cuti JOIN users ON cuti.user_id = users.id LEFT JOIN users au ON cuti.approved_by = au.id WHERE cuti.user_id = ? AND LOWER(cuti.jenis) = 'cuti' ORDER BY cuti.tanggal DESC");
    $stmt->bind_param("i", $selectedMember);
} else {
    $stmt = $conn->prepare("SELECT cuti.*, users.name AS member_name, users.profile_photo, au.name AS approved_by_name, au.jabatan AS approved_by_jabatan FROM cuti JOIN users ON cuti.user_id = users.id LEFT JOIN users au ON cuti.approved_by = au.id WHERE cuti.user_id = ? AND LOWER(cuti.jenis) = 'cuti' ORDER BY cuti.tanggal DESC");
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

// Statistics: Only for cuti jenis
$statsQuery = $conn->prepare("
    SELECT
        COUNT(*) as total,
        SUM(CASE WHEN status='pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status='approved' THEN 1 ELSE 0 END) as approved
    FROM cuti
    WHERE user_id = ? AND LOWER(jenis) = 'cuti'
");
$statsQuery->bind_param("i", $stats_user_id);
$statsQuery->execute();
$statsResult = $statsQuery->get_result()->fetch_assoc();
$statsQuery->close();

$totalCuti = (int)($statsResult['total'] ?? 0);
$pendingCuti = (int)($statsResult['pending'] ?? 0);
$approvedCuti = (int)($statsResult['approved'] ?? 0);
?>
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f59e0b">
    <title>Manajemen Cuti - AyoCuti</title>
    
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
            --primary: #f59e0b;
            --primary-dark: #d97706;
            --success: #10b981;
            --danger: #ef4444;
            --info: #3b82f6;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #0a0b1e 0%, #1a1b3a 100%);
            min-height: 100vh;
            overflow-x: hidden;
        }
        
        /* Hero Section */
        .cuti-hero {
            background: linear-gradient(135deg, rgba(245,158,11,0.15) 0%, rgba(26,27,58,0.6) 100%);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(245,158,11,0.2);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
        }
        
        .cuti-hero::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle, rgba(245,158,11,0.1) 0%, transparent 70%);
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
            background: linear-gradient(180deg, var(--primary), rgba(245,158,11,0.1));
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
            border: 3px solid var(--timeline-bg, rgba(245,158,11,0.2));
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .cuti-hero {
                padding: 1.5rem;
            }
            
            .stat-card-modern {
                padding: 1rem;
            }
            
            .timeline {
                padding-left: 1.5rem;
            }
            
            .timeline-item {
                padding-left: 1rem;
            }
            
            .timeline-item::before {
                left: -1.5rem;
                width: 10px;
                height: 10px;
            }
        }
        
        @media (max-width: 576px) {
            .cuti-hero {
                padding: 1rem;
            }
            
            .stat-card-modern {
                padding: 0.75rem;
            }
            
            .timeline {
                padding-left: 1rem;
            }
            
            .timeline-item::before {
                left: -1rem;
                width: 8px;
                height: 8px;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid px-3 px-md-4 py-4">
        <!-- Hidden input with fresh signature from database -->
        <input type="hidden" name="user_signature_hidden" value="<?= htmlspecialchars($userData['user_signature'] ?? '') ?>">
        
        <!-- Holiday cache for JavaScript -->
        <?php
        $holidayFile = __DIR__ . '/../ajax/holiday_cache.json';
        $holidayData = [];
        if (file_exists($holidayFile)) {
            $holidayData = json_decode(file_get_contents($holidayFile), true);
        }
        ?>
        <script>window.holidayCache = <?php echo json_encode($holidayData ?: []); ?>;</script>
        
        <!-- Hero Section -->
        <div class="cuti-hero animate-fade-in-up">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="stat-icon" style="background: rgba(245,158,11,0.2);">
                            <span class="material-symbols-outlined" style="color: var(--primary); font-size: 32px;">event_available</span>
                        </div>
                        <div>
                            <h1 class="text-white fw-bold mb-0" style="font-size: 28px;">
                                <?php if ($role == 'admin'): ?>
                                    Cuti Member
                                <?php elseif ($role == 'atasan'): ?>
                                    Monitoring Cuti
                                <?php else: ?>
                                    Cuti Saya
                                <?php endif; ?>
                            </h1>
                            <p class="text-white-50 mb-0">Kelola cuti dengan mudah dan transparan</p>
                        </div>
                    </div>
                    
                    <?php if (!$hasSignature): ?>
                    <div class="alert alert-warning d-flex align-items-center gap-3" style="background: rgba(245,158,11,0.1); border: 1px solid rgba(245,158,11,0.3); border-radius: 12px;">
                        <span class="material-symbols-outlined text-warning" style="font-size: 24px;">warning</span>
                        <div class="flex-grow-1">
                            <p class="text-white fw-bold mb-1">⚠️ Signature Belum Diatur</p>
                            <p class="text-white-50 small mb-0">Atur tanda tangan digital sebelum mengajukan cuti</p>
                        </div>
                        <a href="?page=settings" class="btn btn-warning btn-sm">Atur</a>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="col-lg-4">
                    <div class="text-end">
                        <?php if ($role == 'member'): ?>
                        <button type="button" class="btn-modern btn-warning-modern btn-lg" onclick="openModal()" id="btnAjukanCuti">
                            <span class="material-symbols-outlined">add</span>
                            Ajukan Cuti
                        </button>
                        <script>
                        // Check if signature is required
                        const hasSignature = <?= $hasSignature ? 'true' : 'false' ?>;
                        const btn = document.getElementById('btnAjukanCuti');
                        if (!hasSignature && btn) {
                            btn.disabled = true;
                            btn.title = 'Atur signature terlebih dahulu di Settings';
                            btn.style.opacity = '0.5';
                            btn.style.cursor = 'not-allowed';
                        }
                        </script>
                        <?php elseif ($role == 'admin' || $role == 'atasan'): ?>
                        <button type="button" class="btn-modern btn-warning-modern btn-lg" onclick="openAddCutiModal()" id="btnTambahCuti">
                            <span class="material-symbols-outlined">person_add</span>
                            Tambah Cuti Member
                        </button>
                        <script>
                        // Check if signature is required for admin/atasan
                        const hasSignatureAdmin = <?= $hasSignature ? 'true' : 'false' ?>;
                        const btnAdmin = document.getElementById('btnTambahCuti');
                        if (!hasSignatureAdmin && btnAdmin) {
                            btnAdmin.disabled = true;
                            btnAdmin.title = 'Atur signature terlebih dahulu di Settings';
                            btnAdmin.style.opacity = '0.5';
                            btnAdmin.style.cursor = 'not-allowed';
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
                <div class="stat-card-modern" style="--card-color: #f59e0b; --card-color-secondary: #fbbf24;">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-white-50 mb-1 small text-uppercase" style="font-size: 10px;">Sisa Cuti</p>
                            <h3 class="text-warning fw-bold mb-0" style="font-size: 32px;"><?= $sisaCuti ?></h3>
                            <small class="text-white-50" style="font-size: 11px;">Hari tersedia</small>
                        </div>
                        <div class="stat-icon" style="background: rgba(245,158,11,0.2);">
                            <span class="material-symbols-outlined" style="color: var(--primary);">calendar_month</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 col-sm-6">
                <div class="stat-card-modern" style="--card-color: #3b82f6; --card-color-secondary: #60a5fa;">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-white-50 mb-1 small text-uppercase" style="font-size: 10px;">Total Cuti</p>
                            <h3 class="text-info fw-bold mb-0" style="font-size: 32px;"><?= $totalCuti ?></h3>
                            <small class="text-white-50" style="font-size: 11px;">Pengajuan</small>
                        </div>
                        <div class="stat-icon" style="background: rgba(59,130,246,0.2);">
                            <span class="material-symbols-outlined" style="color: var(--info);">assignment</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 col-sm-6">
                <div class="stat-card-modern" style="--card-color: #f59e0b; --card-color-secondary: #fbbf24;">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-white-50 mb-1 small text-uppercase" style="font-size: 10px;">Pending</p>
                            <h3 class="text-warning fw-bold mb-0" style="font-size: 32px;"><?= $pendingCuti ?></h3>
                            <small class="text-white-50" style="font-size: 11px;">Menunggu approval</small>
                        </div>
                        <div class="stat-icon" style="background: rgba(245,158,11,0.2);">
                            <span class="material-symbols-outlined" style="color: var(--primary);">pending_actions</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 col-sm-6">
                <div class="stat-card-modern" style="--card-color: #10b981; --card-color-secondary: #34d399;">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-white-50 mb-1 small text-uppercase" style="font-size: 10px;">Approved</p>
                            <h3 class="text-success fw-bold mb-0" style="font-size: 32px;"><?= $approvedCuti ?></h3>
                            <small class="text-white-50" style="font-size: 11px;">Disetujui</small>
                        </div>
                        <div class="stat-icon" style="background: rgba(16,185,129,0.2);">
                            <span class="material-symbols-outlined" style="color: #10b981;">check_circle</span>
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
                       onclick="switchMemberCuti(<?= $m['id'] ?>, '<?= htmlspecialchars($m['name']) ?>')"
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
            <!-- Cuti History -->
            <div class="col-lg-8">
                <div class="modern-card h-100">
                    <div class="section-header">
                        <h5 class="section-title mb-0">
                            <span class="section-icon">
                                <span class="material-symbols-outlined">history</span>
                            </span>
                            Riwayat Cuti
                        </h5>
                    </div>
                    
                    <?php if ($result->num_rows > 0): ?>
                    <div class="timeline" id="cutiTimeline">
                        <?php 
                        $result->data_seek(0);
                        while($row = $result->fetch_assoc()): 
                        ?>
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
                                    <p class="text-white-50 mb-0" style="font-size: 10px;">Debit</p>
                                    <p class="text-danger fw-bold mb-0" style="font-size: 14px;">-<?= $row['debit'] ?></p>
                                </div>
                                <div>
                                    <p class="text-white-50 mb-0" style="font-size: 10px;">Kredit</p>
                                    <p class="text-success fw-bold mb-0" style="font-size: 14px;">+<?= $row['kredit'] ?></p>
                                </div>
                                <?php if ($row['status'] == 'approved'): ?>
                                <div class="ms-auto d-flex gap-2">
                                    <a href="ajax/export_cuti_pdf.php?id=<?= $row['id'] ?>" target="_blank" class="btn-modern btn-danger-modern btn-sm" title="Export PDF">
                                        <span class="material-symbols-outlined" style="font-size: 14px;">picture_as_pdf</span>
                                    </a>
                                    <?php if ($role == 'admin'): ?>
                                    <a href="?page=cuti&delete=<?= $row['id'] ?>" class="btn-modern btn-danger-modern btn-sm" title="Delete" onclick="return confirm('Hapus data cuti ini?')">
                                        <span class="material-symbols-outlined" style="font-size: 14px;">delete</span>
                                    </a>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                                <?php if ($role == 'member' && $row['status'] == 'pending'): ?>
                                <div class="ms-auto d-flex gap-2">
                                    <button type="button" class="btn-modern btn-primary-modern btn-sm" onclick="openEditModal(<?= $row['id'] ?>, '<?= $row['tanggal'] ?>', '<?= $row['tanggal_selesai'] ?>', '<?= addslashes($row['keterangan']) ?>', <?= $row['debit'] ?>, <?= $row['kredit'] ?>)">
                                        <span class="material-symbols-outlined" style="font-size: 14px;">edit</span>
                                    </button>
                                    <a href="?page=cuti&delete=<?= $row['id'] ?>" class="btn-modern btn-danger-modern btn-sm" onclick="return confirm('Hapus?')">
                                        <span class="material-symbols-outlined" style="font-size: 14px;">delete</span>
                                    </a>
                                </div>
                                <?php elseif ($role == 'admin' && $row['status'] == 'pending'): ?>
                                <div class="ms-auto d-flex gap-2">
                                    <a href="?page=cuti&approve=<?= $row['id'] ?>" class="btn-modern btn-success-modern btn-sm" onclick="return confirm('Setujui pengajuan cuti ini?')">
                                        <span class="material-symbols-outlined" style="font-size: 14px;">check</span>
                                    </a>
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
                        <span class="material-symbols-outlined fs-1 d-block mb-3">event_busy</span>
                        <p>Belum ada pengajuan cuti</p>
                        <?php if ($role == 'member'): ?>
                        <button type="button" class="btn-modern btn-warning-modern mt-3" onclick="openModal()">
                            <span class="material-symbols-outlined">add</span>
                            Ajukan Cuti Pertama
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
                        <span class="material-symbols-outlined align-middle text-warning">info</span>
                        Informasi Cuti
                    </h6>
                    <div class="space-y-3">
                        <div class="d-flex gap-3">
                            <div class="stat-icon flex-shrink-0" style="background: rgba(245,158,11,0.2); width: 40px; height: 40px;">
                                <span class="material-symbols-outlined" style="color: var(--primary); font-size: 20px;">calculate</span>
                            </div>
                            <div>
                                <p class="text-white fw-bold mb-1 small">Perhitungan Cuti</p>
                                <p class="text-white-50 small mb-0">Debit = hari kerja (skip weekend & libur)</p>
                            </div>
                        </div>
                        
                        <div class="d-flex gap-3">
                            <div class="stat-icon flex-shrink-0" style="background: rgba(59,130,246,0.2); width: 40px; height: 40px;">
                                <span class="material-symbols-outlined" style="color: var(--info); font-size: 20px;">event</span>
                            </div>
                            <div>
                                <p class="text-white fw-bold mb-1 small">Hari Kerja</p>
                                <p class="text-white-50 small mb-0">Senin-Jumat (exclude weekend & libur nasional)</p>
                            </div>
                        </div>
                        
                        <div class="d-flex gap-3">
                            <div class="stat-icon flex-shrink-0" style="background: rgba(16,185,129,0.2); width: 40px; height: 40px;">
                                <span class="material-symbols-outlined" style="color: #10b981; font-size: 20px;">check_circle</span>
                            </div>
                            <div>
                                <p class="text-white fw-bold mb-1 small">Approval</p>
                                <p class="text-white-50 small mb-0">Cuti perlu disetujui admin/atasan</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="modern-card">
                    <h6 class="text-white fw-bold mb-3">
                        <span class="material-symbols-outlined align-middle text-success">tips_and_updates</span>
                        Tips Pengajuan
                    </h6>
                    <ul class="text-white-50 small mb-0" style="padding-left: 1.25rem;">
                        <li class="mb-2">Ajukan cuti minimal H-7</li>
                        <li class="mb-2">Pastikan tanggal sudah benar</li>
                        <li class="mb-2">Isi keterangan dengan jelas</li>
                        <li class="mb-2">Cuti approved tidak bisa diedit</li>
                        <li>Atur signature di halaman Settings</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Include Modal Wizard -->
    <?php include 'components/cuti_modal_wizard.php'; ?>

    <!-- Reject Modal -->
    <div id="rejectModal" class="modal-modern-backdrop" style="display: none; opacity: 0; z-index: -1;">
        <div class="modal-modern" style="max-width: 500px;">
            <div class="modal-modern-header">
                <div class="modal-modern-title">
                    <div class="modal-modern-icon" style="background: rgba(239,68,68,0.2);">
                        <span class="material-symbols-outlined" style="color: var(--danger);">cancel</span>
                    </div>
                    <div class="modal-modern-text">
                        <h5>Tolak Cuti</h5>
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

    // Close modal when clicking outside
    document.getElementById('rejectModal')?.addEventListener('click', function(e) {
        if (e.target === this) closeRejectModal();
    });

    // Close modal on ESC key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeRejectModal();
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
    function switchMemberCuti(memberId, memberName) {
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
                activeAvatar.style.borderColor = '#f59e0b';
                activeAvatar.style.transform = 'scale(1.1)';
                activeAvatar.style.boxShadow = '0 0 20px rgba(245,158,11,0.4)';
            }
            if (activeName) activeName.style.color = 'white';
        }
        
        // Show loading state
        const timeline = document.getElementById('cutiTimeline');
        if (timeline) {
            timeline.innerHTML = `
                <div class="text-center text-white-50 py-5">
                    <div class="spinner-border text-warning mb-3" role="status" style="width: 3rem; height: 3rem;">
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
        fetch(`ajax/get_member_data.php?page=cuti&member=${memberId}`)
            .then(res => res.json())
            .then(data => {
                console.log('✅ Data loaded:', data);
                updateCutiData(data);
            })
            .catch(err => {
                console.error('❌ Error loading data:', err);
                // Fallback: reload page
                window.location.href = `?page=cuti&member=${memberId}`;
            });
    }
    
    // Update Cuti Data after AJAX fetch
    function updateCutiData(data) {
        // Update statistics
        if (data.stats) {
            document.querySelector('.stat-card-modern:nth-child(1) .stat-value').textContent = data.stats.sisa_cuti + ' Hari';
            document.querySelector('.stat-card-modern:nth-child(2) .stat-value').textContent = data.stats.total;
            document.querySelector('.stat-card-modern:nth-child(3) .stat-value').textContent = data.stats.pending;
            document.querySelector('.stat-card-modern:nth-child(4) .stat-value').textContent = data.stats.approved;
        }
        
        // Update timeline
        const timeline = document.getElementById('cutiTimeline');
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
    
    // Add animation keyframes
    const style = document.createElement('style');
    style.textContent = `
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
    `;
    document.head.appendChild(style);
    </script>
</body>
</html>
