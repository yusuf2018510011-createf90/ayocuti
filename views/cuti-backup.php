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

/* ================= FUNCTION RECALCULATE SALDO ================= */
function recalculateSaldo($conn, $user_id) {
    $reset = $conn->prepare("UPDATE cuti SET saldo = 0 WHERE user_id = ?");
    $reset->bind_param("i", $user_id);
    $reset->execute();
    $reset->close();

    $stmt = $conn->prepare("
        SELECT id, debit, kredit FROM cuti 
        WHERE user_id = ? AND status = 'approved'
        ORDER BY tanggal ASC, id ASC
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $rows = $stmt->get_result();

    $runningSaldo = 0;
    while ($r = $rows->fetch_assoc()) {
        $runningSaldo = $runningSaldo - $r['debit'] + $r['kredit'];
        $update = $conn->prepare("UPDATE cuti SET saldo = ? WHERE id = ?");
        $update->bind_param("ii", $runningSaldo, $r['id']);
        $update->execute();
        $update->close();
    }
    $stmt->close();
}

/* ================= HANDLE FORM SUBMISSIONS ================= */
$message = '';
$messageType = '';

// Approve
if (isset($_GET['approve']) && ($role == 'admin' || $role == 'atasan')) {
    $id = intval($_GET['approve']);
    $get = $conn->prepare("SELECT user_id FROM cuti WHERE id = ?");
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
        $message = "Pengajuan berhasil disetujui!";
        $messageType = "success";
    }
    header("Location: index.php?page=cuti&msg=" . urlencode($message) . "&type=" . $messageType);
    exit;
}

// Reject
if (isset($_POST['submit_reject']) && ($role == 'admin' || $role == 'atasan')) {
    $id = intval($_POST['reject_id']);
    $reason = trim($_POST['reject_reason']);
    
    $get = $conn->prepare("SELECT user_id FROM cuti WHERE id = ?");
    $get->bind_param("i", $id);
    $get->execute();
    $data = $get->get_result()->fetch_assoc();
    $get->close();
    
    if ($data) {
        $member_id = $data['user_id'];
        $message_chat = "Pengajuan cuti Anda ditolak.\nAlasan: " . $reason;
        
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
    header("Location: index.php?page=cuti&msg=" . urlencode($message) . "&type=" . $messageType);
    exit;
}

// Save (Insert/Update)
if (isset($_POST['save']) && $role == 'member') {
    $edit_id = intval($_POST['edit_id'] ?? 0);
    $tanggal_mulai = trim($_POST['tanggal_mulai']);
    $tanggal_selesai = trim($_POST['tanggal_selesai']);
    $jenis = trim($_POST['jenis']);
    $keterangan = trim($_POST['keterangan']);
    $debit = intval($_POST['debit'] ?? 0);
    $kredit = intval($_POST['kredit'] ?? 0);

    if (empty($tanggal_mulai) || empty($tanggal_selesai)) {
        $_SESSION['error'] = "Tanggal harus diisi!";
        header("Location: index.php?page=cuti");
        exit;
    }

    if ($jenis == 'Lapangan') {
        $totalDays = (strtotime($tanggal_selesai) - strtotime($tanggal_mulai)) / 86400 + 1;
        $kredit = floor($totalDays / 10);
        $debit = 0;
    }
    
    if ($jenis == 'Cuti') {
        $start = strtotime($tanggal_mulai);
        $end = strtotime($tanggal_selesai);
        $debit = 0;

        // Get holiday data
        $holidayData = [];
        $holidayFile = __DIR__ . '/../ajax/holiday_cache.json';
        if (file_exists($holidayFile)) {
            $holidayData = json_decode(file_get_contents($holidayFile), true);
        }

        for ($d = $start; $d <= $end; $d += 86400) {
            $day = date('w', $d);
            $iso = date('Y-m-d', $d);

            // Skip weekends (Sunday = 0, Saturday = 6)
            if ($day == 0 || $day == 6) {
                continue;
            }

            // Skip national holidays
            if (isset($holidayData[$iso])) {
                continue;
            }

            $debit++;
        }
        $kredit = 0;
    }

    if ($edit_id > 0) {
        $stmt = $conn->prepare("
            UPDATE cuti SET tanggal = ?, tanggal_selesai = ?, jenis = ?, 
            keterangan = ?, debit = ?, kredit = ?, status = 'pending', approved_by = NULL
            WHERE id = ? AND user_id = ?
        ");
        $stmt->bind_param("ssssiiii", $tanggal_mulai, $tanggal_selesai, $jenis, $keterangan, $debit, $kredit, $edit_id, $user['id']);
        $stmt->execute();
        $stmt->close();
        recalculateSaldo($conn, $user['id']);
        $message = "Data berhasil diupdate!";
        $messageType = "success";
    } else {
        $stmt = $conn->prepare("
            INSERT INTO cuti (user_id, tanggal, tanggal_selesai, jenis, keterangan, debit, kredit, saldo, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 0, 'pending')
        ");
        $stmt->bind_param("issssii", $user['id'], $tanggal_mulai, $tanggal_selesai, $jenis, $keterangan, $debit, $kredit);
        $stmt->execute();
        $stmt->close();
        $message = "Pengajuan berhasil disimpan!";
        $messageType = "success";
    }
    header("Location: index.php?page=cuti&msg=" . urlencode($message) . "&type=" . $messageType);
    exit;
}

// Delete
if (isset($_GET['delete']) && $role == 'member') {
    $delete_id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM cuti WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $delete_id, $user['id']);
    $stmt->execute();
    $stmt->close();
    recalculateSaldo($conn, $user['id']);
    $message = "Data berhasil dihapus!";
    $messageType = "info";
    header("Location: index.php?page=cuti&msg=" . urlencode($message) . "&type=" . $messageType);
    exit;
}

/* ================= GET DATA ================= */
$searchMember = $_GET['search'] ?? '';

if ($role == 'admin' || $role == 'atasan') {
    if (!empty($searchMember)) {
        $like = "%" . $searchMember . "%";
        $stmt = $conn->prepare("
            SELECT cuti.*, users.name AS member_name FROM cuti 
            JOIN users ON cuti.user_id = users.id 
            WHERE users.name LIKE ? 
            ORDER BY cuti.tanggal DESC
        ");
        $stmt->bind_param("s", $like);
    } else {
        $stmt = $conn->prepare("
            SELECT cuti.*, users.name AS member_name FROM cuti 
            JOIN users ON cuti.user_id = users.id 
            ORDER BY cuti.tanggal DESC
        ");
    }
} else {
    $stmt = $conn->prepare("
        SELECT cuti.*, users.name AS member_name FROM cuti 
        JOIN users ON cuti.user_id = users.id 
        WHERE cuti.user_id = ? 
        ORDER BY cuti.tanggal DESC
    ");
    $stmt->bind_param("i", $user['id']);
}

$stmt->execute();
$result = $stmt->get_result();

// Get current user saldo
$active_user = $user['id'];
$saldoLastQuery = $conn->prepare("SELECT saldo FROM cuti WHERE user_id = ? ORDER BY tanggal DESC, id DESC LIMIT 1");
$saldoLastQuery->bind_param("i", $active_user);
$saldoLastQuery->execute();
$saldoLast = $saldoLastQuery->get_result()->fetch_assoc()['saldo'] ?? 0;
$saldoLastQuery->close();
?>

<!-- FullCalendar CDN -->
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>

<!-- Message Alert -->
<?php if (isset($_GET['msg'])): ?>
<div class="position-fixed top-0 end-0 p-3" style="z-index: 9999;">
    <div class="toast-custom toast-<?php echo htmlspecialchars($_GET['type'] ?? 'info'); ?> d-flex align-items-center gap-3 animate-fade-in-down">
        <span class="material-symbols-outlined">
            <?php echo ($_GET['type'] ?? '') == 'success' ? 'check_circle' : (($_GET['type'] ?? '') == 'warning' ? 'warning' : 'info'); ?>
        </span>
        <span class="text-white"><?php echo htmlspecialchars($_GET['msg']); ?></span>
        <button type="button" class="btn-close btn-close-white" onclick="this.parentElement.remove()"></button>
    </div>
</div>
<?php endif; ?>

<div class="glass-panel rounded-4 p-4 animate-fade-in-up">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h2 class="text-white fw-bold mb-0 d-flex align-items-center gap-2">
            <span class="material-symbols-outlined text-primary">event_available</span>
            <?php echo ($role == 'admin' || $role == 'atasan') ? "Data Cuti Member" : "Data Cuti Saya"; ?>
        </h2>
        
        <?php if ($role == 'member'): ?>
        <button onclick="openModal()" class="btn btn-primary">
            <span class="material-symbols-outlined align-middle fs-6">add</span>
            Ajukan Cuti
        </button>
        <?php endif; ?>
    </div>

    <!-- Search Form -->
    <?php if ($role == 'admin' || $role == 'atasan'): ?>
    <form method="GET" action="index.php" class="row g-3 mb-4">
        <input type="hidden" name="page" value="cuti">
        <div class="col-auto">
            <input type="text" name="search" value="<?php echo htmlspecialchars($searchMember ?? ''); ?>" 
                   placeholder="Cari nama member..." class="form-control-custom" style="min-width: 250px;">
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-primary">
                <span class="material-symbols-outlined align-middle fs-6">search</span>
                Search
            </button>
        </div>
    </form>
    <?php endif; ?>

    <!-- Table -->
    <div class="table-responsive">
        <table class="table-custom">
            <thead>
                <tr>
                    <?php if ($role == 'admin' || $role == 'atasan'): ?>
                    <th class="text-white-50">Nama Member</th>
                    <?php endif; ?>
                    <th class="text-white-50">Periode</th>
                    <th class="text-white-50">Jenis</th>
                    <th class="text-white-50">Keterangan</th>
                    <th class="text-white-50 text-center">Debit</th>
                    <th class="text-white-50 text-center">Kredit</th>
                    <th class="text-white-50 text-center">Saldo</th>
                    <th class="text-white-50 text-center">Status</th>
                    <th class="text-white-50 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                <tr class="animate-fade-in">
                    <?php if ($role == 'admin' || $role == 'atasan'): ?>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <img src="<?php echo htmlspecialchars($user['profile_photo'] ?? 'uploads/profile/default.png'); ?>" 
                                 class="rounded-circle" width="32" height="32" style="object-fit: cover;">
                            <span class="text-white fw-medium"><?php echo htmlspecialchars($row['member_name']); ?></span>
                        </div>
                    </td>
                    <?php endif; ?>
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
                    <td class="text-center fw-bold text-info"><?php echo $row['saldo']; ?></td>
                    <td class="text-center">
                        <?php if ($row['status'] == 'pending'): ?>
                        <span class="badge badge-warning badge-glow">
                            <span class="material-symbols-outlined fs-6 align-middle">pending</span>
                            Pending
                        </span>
                        <?php else: ?>
                        <span class="badge badge-success badge-glow">
                            <span class="material-symbols-outlined fs-6 align-middle">check_circle</span>
                            Approved
                        </span>
                        <?php endif; ?>
                    </td>
                    <td class="text-center">
                        <?php if ($role == 'member'): ?>
                        <button onclick="editDataModal(
                            '<?php echo $row['id']; ?>',
                            '<?php echo htmlspecialchars($row['tanggal'], ENT_QUOTES); ?>',
                            '<?php echo htmlspecialchars($row['tanggal_selesai'], ENT_QUOTES); ?>',
                            '<?php echo htmlspecialchars($row['jenis'], ENT_QUOTES); ?>',
                            '<?php echo htmlspecialchars($row['keterangan'], ENT_QUOTES); ?>',
                            '<?php echo $row['debit']; ?>',
                            '<?php echo $row['kredit']; ?>'
                        )" class="btn btn-sm btn-link text-primary">
                            <span class="material-symbols-outlined fs-6">edit</span>
                        </button>
                        <a href="index.php?page=cuti&delete=<?php echo $row['id']; ?>"
                           class="btn btn-sm btn-link text-danger"
                           onclick="return confirm('Hapus data ini?')">
                            <span class="material-symbols-outlined fs-6">delete</span>
                        </a>
                        <?php endif; ?>
                        <?php if (($role == 'admin' || $role == 'atasan') && $row['status'] == 'pending'): ?>
                        <a href="index.php?page=cuti&approve=<?php echo $row['id']; ?>" class="btn btn-sm btn-link text-success">
                            <span class="material-symbols-outlined fs-6">check_circle</span>
                        </a>
                        <button onclick="openRejectModal(<?php echo $row['id']; ?>)" class="btn btn-sm btn-link text-danger">
                            <span class="material-symbols-outlined fs-6">cancel</span>
                        </button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <?php if ($role == 'member'): ?>
    <div class="mt-4 text-end">
        <div class="glass-panel d-inline-block px-4 py-2">
            <span class="text-white-50 me-2">Sisa Cuti:</span>
            <span class="text-primary fw-bold fs-5"><?php echo $saldoLast; ?> Hari</span>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php if ($role == 'member'): ?>
<!-- MODAL CUTI - Tailwind CSS -->
<div id="cutiModal" class="hidden fixed inset-0 bg-black/70 backdrop-blur-sm flex items-center justify-center z-50">
    <div class="bg-[#1a1b3a] border border-white/10 rounded-2xl w-full max-w-5xl max-h-[90vh] overflow-hidden shadow-2xl mx-4">
        <!-- Header -->
        <div class="flex items-center justify-between p-6 border-b border-white/10">
            <h5 class="text-white font-bold text-lg flex items-center gap-2">
                <span class="material-symbols-outlined text-primary">event_available</span>
                <span id="modalTitle">Tambah Data Cuti</span>
            </h5>
            <button onclick="closeModal()" class="text-white/60 hover:text-white transition-colors">
                <span class="material-symbols-outlined text-2xl">close</span>
            </button>
        </div>
        
        <!-- Body -->
        <div class="p-6 overflow-y-auto" style="max-height: calc(90vh - 140px);">
            <!-- Kalender Holiday -->
            <div class="mb-6 text-center">
                <h6 class="text-white font-semibold mb-3">📅 Kalender Libur Nasional</h6>
                <div id="holidayCalendar" class="inline-block"></div>
                <div class="flex justify-center gap-2 mt-3">
                    <span class="px-3 py-1 bg-red-500 text-white text-xs rounded-full">Libur Nasional</span>
                    <span class="px-3 py-1 bg-amber-500 text-white text-xs rounded-full">Weekend</span>
                </div>
            </div>

            <form method="POST" action="index.php?page=cuti" class="space-y-4">
                <input type="hidden" name="edit_id" id="edit_id">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="tanggal_mulai" class="block text-white/70 text-sm mb-2">Tanggal Mulai</label>
                        <input type="date" name="tanggal_mulai" id="tanggal_mulai" 
                               class="w-full px-4 py-3 rounded-xl bg-white/5 border border-white/10 text-white focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition-all" required>
                    </div>
                    <div>
                        <label for="tanggal_selesai" class="block text-white/70 text-sm mb-2">Tanggal Selesai</label>
                        <input type="date" name="tanggal_selesai" id="tanggal_selesai" 
                               class="w-full px-4 py-3 rounded-xl bg-white/5 border border-white/10 text-white focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition-all" required>
                    </div>
                </div>

                <div>
                    <label for="jenis" class="block text-white/70 text-sm mb-2">Jenis Cuti</label>
                    <select name="jenis" id="jenis" 
                            class="w-full px-4 py-3 rounded-xl bg-white/5 border border-white/10 text-white focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition-all" required>
                        <option value="">-- Pilih Jenis --</option>
                        <option value="Cuti">Cuti</option>
                        <option value="Lapangan">Lapangan</option>
                    </select>
                </div>

                <div>
                    <label for="keterangan" class="block text-white/70 text-sm mb-2">Keterangan</label>
                    <textarea name="keterangan" id="keterangan" placeholder="Keterangan" rows="3"
                              class="w-full px-4 py-3 rounded-xl bg-white/5 border border-white/10 text-white focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition-all"></textarea>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="debit" class="block text-white/70 text-sm mb-2">Debit (-)</label>
                        <input type="number" name="debit" id="debit" readonly 
                               class="w-full px-4 py-3 rounded-xl bg-white/10 border border-white/10 text-danger font-bold cursor-not-allowed">
                    </div>
                    <div>
                        <label for="kredit" class="block text-white/70 text-sm mb-2">Kredit (+)</label>
                        <input type="number" name="kredit" id="kredit" readonly 
                               class="w-full px-4 py-3 rounded-xl bg-white/10 border border-white/10 text-success font-bold cursor-not-allowed">
                    </div>
                </div>

                <div id="calculationInfo" class="text-white/60 text-sm"></div>

                <button type="submit" name="save" 
                        class="w-full bg-gradient-to-r from-primary to-primary-dark py-3 rounded-xl text-white font-semibold hover:shadow-lg hover:shadow-primary/30 transition-all transform hover:-translate-y-0.5">
                    <span class="material-symbols-outlined align-middle mr-2">save</span>
                    Simpan
                </button>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- MODAL REJECT - Tailwind CSS -->
<div id="rejectModal" class="hidden fixed inset-0 bg-black/70 backdrop-blur-sm flex items-center justify-center z-50">
    <div class="bg-[#1a1b3a] border border-white/10 rounded-2xl w-full max-w-md shadow-2xl mx-4">
        <div class="flex items-center justify-between p-6 border-b border-white/10">
            <h5 class="text-white font-bold text-lg flex items-center gap-2">
                <span class="material-symbols-outlined text-danger">cancel</span>
                Alasan Penolakan
            </h5>
            <button onclick="closeRejectModal()" class="text-white/60 hover:text-white transition-colors">
                <span class="material-symbols-outlined text-2xl">close</span>
            </button>
        </div>
        <div class="p-6">
            <form method="POST" action="index.php?page=cuti">
                <input type="hidden" name="reject_id" id="reject_id">
                <label class="block text-white/70 text-sm mb-2">Alasan Penolakan</label>
                <textarea name="reject_reason" placeholder="Tulis alasan penolakan..." required 
                          class="w-full px-4 py-3 rounded-xl bg-white/5 border border-white/10 text-white focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition-all mb-4" rows="4"></textarea>
                <button type="submit" name="submit_reject" 
                        class="w-full bg-gradient-to-r from-red-500 to-red-600 py-3 rounded-xl text-white font-semibold hover:shadow-lg hover:shadow-red-500/30 transition-all transform hover:-translate-y-0.5">
                    <span class="material-symbols-outlined align-middle mr-2">cancel</span>
                    Kirim Penolakan
                </button>
            </form>
        </div>
    </div>
</div>

<script>
let holidayData = {};
let calendarInstance = null;

// Modal functions - Tailwind CSS
function openModal() {
    document.getElementById('modalTitle').innerText = "Tambah Data Cuti";
    document.getElementById('edit_id').value = "";
    document.getElementById('tanggal_mulai').value = "";
    document.getElementById('tanggal_selesai').value = "";
    document.getElementById('jenis').value = "";
    document.getElementById('keterangan').value = "";
    document.getElementById('debit').value = "";
    document.getElementById('kredit').value = "";
    document.getElementById('calculationInfo').innerHTML = "";
    document.getElementById('cutiModal').classList.remove('hidden');

    setTimeout(() => {
        initHolidayCalendar();
    }, 100);
}

function closeModal() {
    document.getElementById('cutiModal').classList.add('hidden');
}

function editDataModal(id, tglMulai, tglSelesai, jenis, keterangan, debit, kredit) {
    document.getElementById('modalTitle').innerText = "Edit Data Cuti";
    document.getElementById('edit_id').value = id;
    document.getElementById('tanggal_mulai').value = tglMulai;
    document.getElementById('tanggal_selesai').value = tglSelesai;
    document.getElementById('jenis').value = jenis;
    document.getElementById('keterangan').value = keterangan;
    document.getElementById('debit').value = debit;
    document.getElementById('kredit').value = kredit;
    document.getElementById('cutiModal').classList.remove('hidden');

    setTimeout(() => {
        initHolidayCalendar();
        autoCalculate();
    }, 100);
}

function openRejectModal(id) {
    document.getElementById('reject_id').value = id;
    document.getElementById('rejectModal').classList.remove('hidden');
}

function closeRejectModal() {
    document.getElementById('rejectModal').classList.add('hidden');
}

// Auto calculate debit/kredit
async function autoCalculate() {
    const jenis = document.getElementById("jenis").value;
    const start = document.getElementById("tanggal_mulai").value;
    const end = document.getElementById("tanggal_selesai").value;
    const infoDiv = document.getElementById("calculationInfo");

    if (!start || !end || !jenis) {
        document.getElementById("debit").value = "";
        document.getElementById("kredit").value = "";
        infoDiv.innerHTML = "";
        return;
    }

    const startDate = new Date(start);
    const endDate = new Date(end);

    if (startDate > endDate) {
        infoDiv.innerHTML = "<span class='text-danger'>⚠️ Tanggal mulai tidak boleh lebih besar dari tanggal selesai</span>";
        document.getElementById("debit").value = "";
        document.getElementById("kredit").value = "";
        return;
    }

    if (Object.keys(holidayData).length === 0) {
        try {
            const response = await fetch("ajax/holiday.php");
            holidayData = await response.json();
        } catch (e) {
            console.error('Failed to load holidays', e);
        }
    }

    if (jenis === "Cuti") {
        let count = 0;
        let weekendCount = 0;
        let holidayCount = 0;

        for (let d = new Date(startDate); d <= endDate; d.setDate(d.getDate() + 1)) {
            let day = d.getDay();
            let iso = d.toISOString().split("T")[0];

            if (day === 0 || day === 6) {
                weekendCount++;
                continue;
            }

            if (holidayData[iso]) {
                holidayCount++;
                continue;
            }

            count++;
        }

        document.getElementById("debit").value = count;
        document.getElementById("kredit").value = 0;

        let totalDays = Math.floor((endDate - startDate) / (1000 * 60 * 60 * 24)) + 1;
        infoDiv.innerHTML = `
            <span class='text-white/60'>
                Total hari: ${totalDays} | Weekend: ${weekendCount} | Libur Nasional: ${holidayCount} |
                <span class='text-danger'>Cuti terpakai: ${count} hari</span>
            </span>
        `;
    }

    if (jenis === "Lapangan") {
        let total = Math.floor((endDate - startDate) / (1000 * 60 * 60 * 24)) + 1;
        let kredit = Math.floor(total / 10);

        document.getElementById("kredit").value = kredit;
        document.getElementById("debit").value = 0;

        infoDiv.innerHTML = `
            <span class='text-white/60'>
                Total hari lapangan: ${total} |
                <span class='text-success'>Kredit didapat: ${kredit} hari (setiap 10 hari)</span>
            </span>
        `;
    }
}

// Init holiday calendar
async function initHolidayCalendar() {
    const calendarEl = document.getElementById('holidayCalendar');
    if (!calendarEl) return;

    try {
        const response = await fetch("ajax/holiday.php");
        if (!response.ok) throw new Error('Failed to fetch holidays');

        holidayData = await response.json();

        let holidayEvents = [];
        for (const date in holidayData) {
            holidayEvents.push({
                title: holidayData[date],
                start: date,
                color: '#ef4444',
                textColor: '#ffffff'
            });
        }

        if (calendarInstance) {
            calendarInstance.destroy();
        }

        calendarInstance = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            headerToolbar: {
                left: 'prev,next',
                center: 'title',
                right: ''
            },
            events: holidayEvents,
            height: 250,
            fixedWeekCount: true,
            dayMaxEvents: 2,
            locale: 'id',
            firstDay: 1
        });

        calendarInstance.render();
    } catch (error) {
        console.error('Error loading holidays:', error);
        holidayData = {};
    }
}

// Event listeners
document.getElementById("jenis")?.addEventListener("change", autoCalculate);
document.getElementById("tanggal_mulai")?.addEventListener("change", autoCalculate);
document.getElementById("tanggal_selesai")?.addEventListener("change", autoCalculate);

// Close modal on click outside
document.getElementById('cutiModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closeModal();
    }
});

document.getElementById('rejectModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closeRejectModal();
    }
});

// Close on ESC
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeModal();
        closeRejectModal();
    }
});
</script>

<style>
/* FullCalendar Dark Theme */
#holidayCalendar {
    font-size: 12px;
}

#holidayCalendar .fc {
    background: transparent;
}

#holidayCalendar .fc-theme-standard td,
#holidayCalendar .fc-theme-standard th {
    border-color: rgba(255, 255, 255, 0.1);
}

#holidayCalendar .fc-col-header-cell {
    background: rgba(255, 255, 255, 0.05);
    padding: 8px 0;
    color: rgba(255, 255, 255, 0.7);
    font-weight: 600;
}

#holidayCalendar .fc-daygrid-day {
    background: rgba(255, 255, 255, 0.02);
}

#holidayCalendar .fc-daygrid-day-number {
    color: rgba(255, 255, 255, 0.7);
    padding: 4px 8px;
    font-size: 11px;
}

#holidayCalendar .fc-day-today {
    background: rgba(89, 92, 243, 0.15) !important;
}

#holidayCalendar .fc-button-primary {
    background: transparent !important;
    border-color: rgba(255, 255, 255, 0.2) !important;
    color: rgba(255, 255, 255, 0.7) !important;
}

#holidayCalendar .fc-button-primary:hover {
    background: rgba(255, 255, 255, 0.1) !important;
    border-color: rgba(255, 255, 255, 0.3) !important;
}

#holidayCalendar .fc-button-primary:disabled {
    opacity: 0.3;
}

#holidayCalendar .fc-toolbar-title {
    font-size: 13px !important;
    color: white;
}

/* Holiday Event Styling */
.holiday-event {
    background: #dc3545 !important;
    border: none !important;
    border-radius: 4px !important;
    font-size: 10px !important;
    padding: 2px 4px !important;
}

/* Modal Scrollbar */
#cutiModal .overflow-y-auto::-webkit-scrollbar,
#rejectModal .overflow-y-auto::-webkit-scrollbar {
    width: 8px;
}

#cutiModal .overflow-y-auto::-webkit-scrollbar-track,
#rejectModal .overflow-y-auto::-webkit-scrollbar-track {
    background: rgba(255, 255, 255, 0.05);
    border-radius: 4px;
}

#cutiModal .overflow-y-auto::-webkit-scrollbar-thumb,
#rejectModal .overflow-y-auto::-webkit-scrollbar-thumb {
    background: rgba(255, 255, 255, 0.2);
    border-radius: 4px;
}

#cutiModal .overflow-y-auto::-webkit-scrollbar-thumb:hover,
#rejectModal .overflow-y-auto::-webkit-scrollbar-thumb:hover {
    background: rgba(255, 255, 255, 0.3);
}

/* Responsive */
@media (max-width: 768px) {
    #cutiModal > div {
        max-width: calc(100% - 2rem);
    }
    
    #holidayCalendar {
        max-width: 100%;
    }
}
</style>
