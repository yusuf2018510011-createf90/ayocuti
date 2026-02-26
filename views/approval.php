<?php
require_once 'config/database.php';
require_once 'config/WhatsAppBot.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user = $_SESSION['user'];
$role = $user['role'];

// Debug log
error_log("APPROVAL PAGE: user_id=" . $user['id'] . ", role=$role, username=" . $user['username']);

// Only admin and atasan can access
if ($role != 'admin' && $role != 'atasan') {
    header("Location: index.php?page=dashboard");
    exit;
}

// Check if we need to redirect to WhatsApp
$waRedirect = '';
if (isset($_SESSION['wa_redirect_url'])) {
    $waMemberName = $_SESSION['wa_member_name'] ?? 'Member';
    $waRedirect = $_SESSION['wa_redirect_url'];
    unset($_SESSION['wa_redirect_url']);
    unset($_SESSION['wa_member_name']);
}

// Function: Recalculate Saldo
function recalculateSaldo($conn, $user_id) {
    $reset = $conn->prepare("UPDATE cuti SET saldo = 0 WHERE user_id = ?");
    $reset->bind_param("i", $user_id);
    $reset->execute();
    $reset->close();

    $stmt = $conn->prepare("
        SELECT id, debit, kredit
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

$message = '';
$messageType = '';

// Handle approve - ADMIN & ATASAN
if (isset($_GET['approve']) && ($role == 'admin' || $role == 'atasan')) {
    error_log("APPROVE ACTION: role=$role, user_id=" . $user['id']);
    $id = intval($_GET['approve']);
    $send_whatsapp = isset($_GET['send_whatsapp']) && $_GET['send_whatsapp'] == '1';
    
    $get = $conn->prepare("SELECT user_id, jenis FROM cuti WHERE id = ?");
    $get->bind_param("i", $id);
    $get->execute();
    $data = $get->get_result()->fetch_assoc();
    $get->close();

    if ($data) {
        $member_id = $data['user_id'];
        $jenis = strtolower($data['jenis']) == 'lapangan' ? 'lapangan' : 'cuti';
        
        $stmt = $conn->prepare("UPDATE cuti SET status = 'approved', approved_by = ? WHERE id = ? AND status = 'pending'");
        $stmt->bind_param("ii", $user['id'], $id);
        $stmt->execute();
        $stmt->close();

        // Recalculate saldo
        $reset = $conn->prepare("UPDATE cuti SET saldo = 0 WHERE user_id = ?");
        $reset->bind_param("i", $data['user_id']);
        $reset->execute();
        $reset->close();

        recalculateSaldo($conn, $data['user_id']);
        
        // Send WhatsApp notification using Bot (OPTIONAL)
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
                        $jenis,
                        'approved',
                        $user['name'] ?? 'Admin/Atasan'
                    );
                    error_log("WA Bot: Approval notification sent to {$member['name']}");
                } catch (Exception $e) {
                    error_log("WA Bot Error: " . $e->getMessage());
                }
            }
        }

        $message = "Pengajuan berhasil disetujui!";
        $messageType = "success";
    }
    header("Location: index.php?page=approval&msg=" . urlencode($message) . "&type=" . $messageType);
    exit;
}

// Handle reject - ADMIN & ATASAN
if (isset($_POST['submit_reject']) && ($role == 'admin' || $role == 'atasan')) {
    error_log("REJECT ACTION: role=$role, user_id=" . $user['id'] . ", POST=" . print_r($_POST, true));
    $id = intval($_POST['reject_id']);
    $reason = trim($_POST['reject_reason']);
    $send_whatsapp = isset($_POST['send_whatsapp']) && $_POST['send_whatsapp'] == '1';

    $get = $conn->prepare("SELECT user_id, jenis FROM cuti WHERE id = ?");
    $get->bind_param("i", $id);
    $get->execute();
    $data = $get->get_result()->fetch_assoc();
    $get->close();

    if ($data) {
        $member_id = $data['user_id'];
        $jenis = strtolower($data['jenis']) == 'lapangan' ? 'lapangan' : 'cuti';
        
        // Get rejector name
        $rejector_name = $user['name'] ?? 'Admin/Atasan';
        
        // Format message with rejector name
        $message_chat = "❌ Pengajuan {$jenis} Anda ditolak oleh *{$rejector_name}*.\n\n📝 Alasan: {$reason}";
        
        $stmtChat = $conn->prepare("INSERT INTO chat_messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
        $stmtChat->bind_param("iis", $user['id'], $member_id, $message_chat);
        $stmtChat->execute();
        $stmtChat->close();
        
        // Send WhatsApp if requested using WhatsApp Bot
        if ($send_whatsapp) {
            // Get member phone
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
                        $jenis,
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
    header("Location: index.php?page=approval&msg=" . urlencode($message) . "&type=" . $messageType);
    exit;
}

// Function: Send WhatsApp Notification
function sendWhatsAppNotification($conn, $member_id, $message, $type = 'reject') {
    // Get member phone
    $stmt = $conn->prepare("SELECT name, phone FROM users WHERE id = ?");
    $stmt->bind_param("i", $member_id);
    $stmt->execute();
    $member = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if (!$member || empty($member['phone'])) {
        error_log("WA: No phone number for member ID $member_id");
        return;
    }
    
    // Format phone number (remove +, spaces, dashes)
    $phone = preg_replace('/[^0-9]/', '', $member['phone']);
    
    // If phone starts with 0, replace with 62
    if (substr($phone, 0, 1) === '0') {
        $phone = '62' . substr($phone, 1);
    }
    
    // Format message for WhatsApp URL
    $wa_message = urlencode($message);
    $wa_url = "https://wa.me/{$phone}?text={$wa_message}";
    
    // Store WhatsApp URL in session for redirect
    if (!isset($_SESSION)) session_start();
    $_SESSION['wa_redirect_url'] = $wa_url;
    $_SESSION['wa_member_name'] = $member['name'];
    
    error_log("WA: Prepared URL for {$member['name']} ({$phone})");
}

// Get pending requests
$stmt = $conn->prepare("
    SELECT cuti.*, users.name AS member_name, users.profile_photo 
    FROM cuti 
    JOIN users ON cuti.user_id = users.id 
    WHERE cuti.status = 'pending' 
    ORDER BY cuti.tanggal DESC
");
$stmt->execute();
$pendingRequests = $stmt->get_result();
$stmt->close();

// Get approved count for stats
$approvedCount = $conn->query("SELECT COUNT(*) as count FROM cuti WHERE status = 'approved' AND MONTH(tanggal) = MONTH(CURDATE())");
$approvedThisMonth = $approvedCount->fetch_assoc()['count'] ?? 0;
?>

<!-- Message Alert -->
<?php if (isset($_GET['msg'])): ?>
<div class="position-fixed top-0 end-0 p-3" style="z-index: 9999;">
    <div class="toast-custom toast-<?php echo htmlspecialchars($_GET['type'] ?? 'info'); ?> d-flex align-items-center gap-3 animate-fade-in-down">
        <span class="material-symbols-outlined">
            <?php echo ($_GET['type'] ?? '') == 'success' ? 'check_circle' : 'warning'; ?>
        </span>
        <span class="text-white"><?php echo htmlspecialchars($_GET['msg']); ?></span>
        <button type="button" class="btn-close btn-close-white" onclick="this.parentElement.remove()"></button>
    </div>
</div>
<?php endif; ?>

<div class="glass-panel rounded-4 p-4 animate-fade-in-up">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h2 class="text-white fw-bold mb-0 d-flex align-items-center gap-2">
            <span class="material-symbols-outlined text-primary">fact_check</span>
            <?php 
                if ($role == 'admin') {
                    echo "Approval Cuti";
                } else {
                    echo "Monitoring Approval";
                }
            ?>
        </h2>
        <span class="badge badge-warning badge-glow">
            <?php echo $pendingRequests->num_rows; ?> Pending
        </span>
    </div>

    <!-- Stats -->
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card-stat stat-card">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-white-50 mb-1 small text-uppercase">Pending Requests</p>
                        <h3 class="text-warning fw-bold mb-0"><?php echo $pendingRequests->num_rows; ?></h3>
                    </div>
                    <div class="bg-warning/20 p-3 rounded-3">
                        <span class="material-symbols-outlined text-warning fs-3">pending_actions</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card-stat stat-card">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-white-50 mb-1 small text-uppercase">Approved This Month</p>
                        <h3 class="text-success fw-bold mb-0"><?php echo $approvedThisMonth; ?></h3>
                    </div>
                    <div class="bg-success/20 p-3 rounded-3">
                        <span class="material-symbols-outlined text-success fs-3">check_circle</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Pending Requests Table -->
    <div class="table-responsive">
        <table class="table-custom">
            <thead>
                <tr>
                    <th class="text-white-50">Member</th>
                    <th class="text-white-50">Periode</th>
                    <th class="text-white-50">Jenis</th>
                    <th class="text-white-50">Keterangan</th>
                    <th class="text-white-50 text-center">Debit</th>
                    <th class="text-white-50 text-center">Kredit</th>
                    <th class="text-white-50 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($pendingRequests->num_rows > 0): ?>
                    <?php while ($row = $pendingRequests->fetch_assoc()): ?>
                    <tr class="animate-fade-in">
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <img src="<?php echo htmlspecialchars($row['profile_photo'] ?? 'uploads/profile/default.png'); ?>" 
                                     class="rounded-circle" width="40" height="40" style="object-fit: cover;">
                                <span class="text-white fw-medium"><?php echo htmlspecialchars($row['member_name']); ?></span>
                            </div>
                        </td>
                        <td class="text-white-50">
                            <?php echo date('d M Y', strtotime($row['tanggal'])); ?> - <?php echo date('d M Y', strtotime($row['tanggal_selesai'])); ?>
                        </td>
                        <td>
                            <span class="badge <?php echo strtolower($row['jenis']) == 'lapangan' ? 'badge-success' : 'badge-warning'; ?> badge-glow">
                                <?php echo htmlspecialchars($row['jenis']); ?>
                            </span>
                        </td>
                        <td class="text-white"><?php echo htmlspecialchars($row['keterangan']); ?></td>
                        <td class="text-center text-danger fw-bold">-<?php echo $row['debit']; ?></td>
                        <td class="text-center text-success fw-bold">+<?php echo $row['kredit']; ?></td>
                        <td class="text-center">
                            <?php 
                            // Debug: log role
                            error_log("APPROVAL UI: role=$role, can_approve=" . (($role == 'admin' || $role == 'atasan') ? 'YES' : 'NO'));
                            
                            if ($role == 'admin' || $role == 'atasan'):
                            ?>
                            <button type="button" class="btn btn-sm btn-success"
                               onclick="openApproveModal(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars($row['jenis']); ?>')">
                                <span class="material-symbols-outlined fs-6 align-middle">check_circle</span>
                                Approve
                            </button>
                            <button onclick="openRejectModal(<?php echo $row['id']; ?>)"
                                    class="btn btn-sm btn-danger">
                                <span class="material-symbols-outlined fs-6 align-middle">cancel</span>
                                Reject
                            </button>
                            <?php else: ?>
                            <span class="text-white-50 small">View Only</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center text-white-50 py-5">
                            <span class="material-symbols-outlined fs-1 d-block mb-2">check_circle</span>
                            <p class="mb-0">Tidak ada pengajuan pending. Semua sudah diproses!</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL REJECT -->
<div id="rejectModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.7); backdrop-filter:blur(5px); z-index:-1; align-items:center; justify-content:center; opacity:0; transition:opacity 0.3s ease; overflow-y: auto; padding: 1rem;">
    <div style="background:linear-gradient(145deg, #1a1b3a 0%, #0a0b1e 100%); border:1px solid rgba(255,255,255,0.1); border-radius:1rem; width:100%; max-width:min(450px, 95vw); max-height:min(90vh, calc(100vh - 2rem)); box-shadow:0 25px 50px rgba(0,0,0,0.5); margin: auto;">
        <!-- Header -->
        <div style="display:flex; align-items:center; justify-content:space-between; padding:1.25rem; border-bottom:1px solid rgba(255,255,255,0.1);">
            <h5 style="color:white; font-weight:bold; font-size:1.125rem; margin:0; display:flex; align-items:center; gap:0.5rem;">
                <span class="material-symbols-outlined" style="color:#ef4444;">cancel</span>
                <span>Alasan Penolakan</span>
            </h5>
            <button type="button" onclick="closeRejectModal()" style="background:none; border:none; color:rgba(255,255,255,0.6); cursor:pointer; font-size:1.5rem; padding:0; line-height:1;">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <!-- Body -->
        <div style="padding:1.5rem;">
            <form method="POST" action="">
                <input type="hidden" name="reject_id" id="reject_id">
                <label style="display:block; color:rgba(255,255,255,0.7); font-size:0.875rem; margin-bottom:0.5rem;">Alasan Penolakan</label>
                <textarea name="reject_reason" id="reject_reason" placeholder="Tulis alasan penolakan..." required style="width:100%; padding:0.75rem 1rem; background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.1); border-radius:0.75rem; color:white; outline:none; resize:vertical; margin-bottom:1rem;" rows="4"></textarea>
                
                <!-- WhatsApp Notification Option -->
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 1rem; padding: 10px; background: rgba(37,211,102,0.1); border: 1px solid rgba(37,211,102,0.3); border-radius: 8px;">
                    <input type="checkbox" name="send_whatsapp" id="send_whatsapp" value="1" style="width: 18px; height: 18px; cursor: pointer;">
                    <label for="send_whatsapp" style="color: rgba(255,255,255,0.9); font-size: 0.875rem; cursor: pointer; margin: 0; display: flex; align-items: center; gap: 8px;">
                        <span style="color: #25D366;">📱</span>
                        Kirim notifikasi WhatsApp ke member
                    </label>
                </div>
                
                <button type="submit" name="submit_reject" style="width:100%; padding:0.875rem; background:linear-gradient(135deg, #ef4444 0%, #dc2626 100%); border:none; border-radius:0.75rem; color:white; font-weight:600; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:0.5rem;">
                    <span class="material-symbols-outlined">cancel</span>
                    Kirim Penolakan
                </button>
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
                    <h5>Setujui Pengajuan?</h5>
                    <p>Konfirmasi persetujuan Anda</p>
                </div>
            </div>
            <button type="button" class="modal-modern-close" onclick="closeApproveModal()">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        <div class="modal-modern-body">
            <form method="GET" action="index.php">
                <input type="hidden" name="page" value="approval">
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
// ===== REJECT MODAL FUNCTIONS =====
function openRejectModal(id) {
    document.getElementById('reject_id').value = id;
    document.getElementById('reject_reason').value = '';
    const modal = document.getElementById('rejectModal');
    modal.style.display = 'flex';
    modal.style.zIndex = '9999';
    setTimeout(() => { modal.style.opacity = '1'; }, 10);
}

function closeRejectModal() {
    const modal = document.getElementById('rejectModal');
    modal.style.opacity = '0';
    setTimeout(() => {
        modal.style.display = 'none';
        modal.style.zIndex = '-1';
    }, 300);
}

// ===== APPROVE MODAL FUNCTIONS =====
function openApproveModal(id, jenis) {
    document.getElementById('approve_id').value = id;
    document.getElementById('approve_send_whatsapp').checked = false; // Reset checkbox
    const modal = document.getElementById('approveModal');
    modal.style.display = 'flex';
    modal.style.zIndex = '9999';
    setTimeout(() => { modal.style.opacity = '1'; }, 10);
    document.body.style.overflow = 'hidden';
}

function closeApproveModal() {
    const modal = document.getElementById('approveModal');
    modal.style.opacity = '0';
    setTimeout(() => {
        modal.style.display = 'none';
        modal.style.zIndex = '-1';
        document.body.style.overflow = '';
    }, 300);
}

// Close on click outside
document.getElementById('rejectModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeRejectModal();
});

document.getElementById('approveModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeApproveModal();
});

// Close on ESC
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeRejectModal();
        closeApproveModal();
    }
});

// Auto-open WhatsApp if redirect URL exists
<?php if (!empty($waRedirect)): ?>
setTimeout(function() {
    const waUrl = '<?php echo $waRedirect; ?>';
    const memberName = '<?php echo $waMemberName; ?>';
    
    if (confirm('✅ Penolakan berhasil!\n\n📱 Buka WhatsApp untuk mengirim notifikasi ke ' + memberName + '?')) {
        window.open(waUrl, '_blank');
    }
}, 500);
<?php endif; ?>
</script>
