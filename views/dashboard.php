<?php
require_once 'config/database.php';

if(session_status() === PHP_SESSION_NONE){
    session_start();
}

$user = $_SESSION['user'];
$user_id = $user['id'];
$nama = $user['name'];
$role = $user['role'];

// ADMIN/ATASAN: Get all members for tabs
$members = [];
$selectedMember = $user_id;
$memberLapangan = [];
$memberCuti = [];
$selectedMemberName = '';

if ($role === 'admin' || $role === 'atasan') {
    // Get all members with profile photo
    $membersQuery = $conn->query("SELECT id, name, profile_photo FROM users WHERE role='member' ORDER BY name ASC");
    while($m = $membersQuery->fetch_assoc()){
        $members[] = $m;
    }
    
    // Get selected member for chart
    if(isset($_GET['member']) && !empty($_GET['member'])){
        $selectedMember = intval($_GET['member']);
    } elseif(count($members) > 0){
        $selectedMember = $members[0]['id'];
    }
    
    // Get selected member name and photo
    $selectedMemberQuery = $conn->prepare("SELECT name, profile_photo FROM users WHERE id=?");
    $selectedMemberQuery->bind_param("i", $selectedMember);
    $selectedMemberQuery->execute();
    $selectedMemberData = $selectedMemberQuery->get_result()->fetch_assoc();
    $selectedMemberName = $selectedMemberData['name'] ?? 'Member';
    $selectedMemberPhoto = $selectedMemberData['profile_photo'] ?? 'uploads/profile/default.png';
    $selectedMemberQuery->close();
    
    // Get chart data for selected member
    $currentYear = date('Y');
    $memberChartQuery = $conn->prepare("SELECT tanggal, tanggal_selesai, jenis FROM cuti WHERE user_id=? AND YEAR(tanggal)=? AND status='approved' ORDER BY tanggal");
    $memberChartQuery->bind_param("ii", $selectedMember, $currentYear);
    $memberChartQuery->execute();
    $memberChartRes = $memberChartQuery->get_result();
    while($row = $memberChartRes->fetch_assoc()){
        $month = date('n', strtotime($row['tanggal']));
        $days = (strtotime($row['tanggal_selesai']) - strtotime($row['tanggal'])) / 86400 + 1;
        
        if (strtolower($row['jenis']) == 'lapangan') {
            if(!isset($memberLapangan[$month])) $memberLapangan[$month] = 0;
            $memberLapangan[$month] += $days;
        } else {
            if(!isset($memberCuti[$month])) $memberCuti[$month] = 0;
            $memberCuti[$month] += $days;
        }
    }
    $memberChartQuery->close();
    
    // Get team stats
    $teamStats = $conn->query("
        SELECT
            COUNT(DISTINCT u.id) as total_members,
            COUNT(DISTINCT c.id) as total_requests,
            SUM(CASE WHEN c.status='pending' THEN 1 ELSE 0 END) as pending_count,
            SUM(CASE WHEN c.status='approved' THEN 1 ELSE 0 END) as approved_count
        FROM users u
        LEFT JOIN cuti c ON u.id = c.user_id
        WHERE u.role = 'member'
    ")->fetch_assoc();

    $pendingCount = $teamStats['pending_count'] ?? 0;
    $membersCount = $teamStats['total_members'] ?? 0;

    // Get leave monitoring data per member
    $leaveMonitoring = [];
    $leaveQuery = $conn->query("
        SELECT
            u.id,
            u.name,
            u.profile_photo,
            COALESCE(SUM(CASE WHEN c.status = 'approved' AND LOWER(c.jenis) = 'lapangan' THEN c.kredit ELSE 0 END), 0) as cuti_didapat,
            COALESCE(SUM(CASE WHEN c.status = 'approved' THEN c.kredit ELSE 0 END), 0) as total_kredit,
            COALESCE(SUM(CASE WHEN c.status = 'approved' AND LOWER(c.jenis) = 'cuti' THEN c.debit ELSE 0 END), 0) as cuti_terpakai,
            COALESCE(ROUND(SUM(CASE WHEN c.status = 'approved' THEN c.kredit - c.debit ELSE 0 END), 0), 0) as sisa_cuti
        FROM users u
        LEFT JOIN cuti c ON u.id = c.user_id
        WHERE u.role = 'member'
        GROUP BY u.id, u.name, u.profile_photo
        ORDER BY u.name ASC
    ");
    while($l = $leaveQuery->fetch_assoc()){
        $leaveMonitoring[] = $l;
    }

    // Get recent requests from all members
    $allRecent = $conn->query("
        SELECT c.*, u.name as member_name
        FROM cuti c
        JOIN users u ON c.user_id = u.id
        ORDER BY c.tanggal DESC
        LIMIT 10
    ");
}

// MEMBER: Get personal data (SYNCHRONIZED with cuti.php)
if ($role === 'member') {
    $currentYear = date('Y');
    $user_id = $user['id'];

    // Get SALDO CUTI - Include ALL types (cuti + lapangan), rounded to integer
    $saldoTotalQuery = $conn->prepare("
        SELECT ROUND(SUM(kredit - debit), 0) as total_sisa
        FROM cuti
        WHERE user_id = ? AND status = 'approved'
    ");
    $saldoTotalQuery->bind_param("i", $user_id);
    $saldoTotalQuery->execute();
    $saldoTotalResult = $saldoTotalQuery->get_result()->fetch_assoc();
    $saldoTotalQuery->close();

    $saldo = (int)($saldoTotalResult['total_sisa'] ?? 0);
    if ($saldo === null) $saldo = 0;

    // Get total project count
    $totalProjectQuery = $conn->prepare("SELECT COUNT(DISTINCT keterangan) as total FROM cuti WHERE user_id=? AND LOWER(jenis) NOT LIKE '%cuti%' AND status='approved'");
    $totalProjectQuery->bind_param("i", $user_id);
    $totalProjectQuery->execute();
    $totalProject = $totalProjectQuery->get_result()->fetch_assoc()['total'] ?? 0;
    $totalProjectQuery->close();
    
    // Get total uang lapangan
    $totalUang = 0;
    $uangQuery = $conn->prepare("SELECT tanggal, tanggal_selesai FROM cuti WHERE user_id=? AND LOWER(jenis) NOT LIKE '%cuti%'");
    $uangQuery->bind_param("i", $user_id);
    $uangQuery->execute();
    $uangRes = $uangQuery->get_result();
    while($row = $uangRes->fetch_assoc()){
        $days = (strtotime($row['tanggal_selesai']) - strtotime($row['tanggal'])) / 86400 + 1;
        $totalUang += $days * 100000;
    }
    $uangQuery->close();
    
    // Get current month earnings
    $currentMonth = date('n');
    $monthEarnings = 0;
    $monthQuery = $conn->prepare("SELECT tanggal, tanggal_selesai FROM cuti WHERE user_id=? AND MONTH(tanggal)=? AND YEAR(tanggal)=? AND LOWER(jenis) NOT LIKE '%cuti%'");
    $monthQuery->bind_param("iii", $user_id, $currentMonth, $currentYear);
    $monthQuery->execute();
    $monthRes = $monthQuery->get_result();
    while($row = $monthRes->fetch_assoc()){
        $days = (strtotime($row['tanggal_selesai']) - strtotime($row['tanggal'])) / 86400 + 1;
        $monthEarnings += $days * 100000;
    }
    $monthQuery->close();
    
    // Get yearly data for chart
    $yearlyLapangan = [];
    $yearlyCuti = [];
    $chartQuery = $conn->prepare("SELECT tanggal, tanggal_selesai, jenis FROM cuti WHERE user_id=? AND YEAR(tanggal)=? AND status='approved' ORDER BY tanggal");
    $chartQuery->bind_param("ii", $user_id, $currentYear);
    $chartQuery->execute();
    $chartRes = $chartQuery->get_result();
    while($row = $chartRes->fetch_assoc()){
        $month = date('n', strtotime($row['tanggal']));
        $days = (strtotime($row['tanggal_selesai']) - strtotime($row['tanggal'])) / 86400 + 1;
        
        if (strtolower($row['jenis']) == 'lapangan') {
            if(!isset($yearlyLapangan[$month])) $yearlyLapangan[$month] = 0;
            $yearlyLapangan[$month] += $days;
        } else {
            if(!isset($yearlyCuti[$month])) $yearlyCuti[$month] = 0;
            $yearlyCuti[$month] += $days;
        }
    }
    $chartQuery->close();
    
    // Get recent activity
    $recent = $conn->prepare("SELECT keterangan, tanggal, jenis, status FROM cuti WHERE user_id=? ORDER BY tanggal DESC LIMIT 5");
    $recent->bind_param("i", $user_id);
    $recent->execute();
    $recentRes = $recent->get_result();
}
?>

<div class="animate-fade-in-up">
    <!-- Welcome Banner -->
    <div class="glass-panel rounded-4 p-4 mb-4" style="background: linear-gradient(135deg, rgba(89,92,243,0.2) 0%, rgba(89,92,243,0.05) 100%);">
        <div class="d-flex align-items-center justify-content-between">
            <div>
                <h2 class="text-white fw-bold mb-1">
                    👋 Selamat Datang, <?php echo htmlspecialchars(explode(' ', $nama)[0]); ?>!
                </h2>
                <p class="text-white-50 small mb-0">
                    <?php echo date('l, d F Y'); ?> • <?php echo ucfirst($role); ?>
                </p>
            </div>
            <div class="d-none d-md-block">
                <span class="badge badge-primary badge-glow px-3 py-2">
                    <span class="material-symbols-outlined align-middle fs-6">verified</span>
                    <?php echo ucfirst($role); ?>
                </span>
            </div>
        </div>
    </div>

    <?php if ($role === 'admin' || $role === 'atasan'): ?>
    <!-- ADMIN/ATASAN: Team Stats -->
    <div class="row g-3 mb-4">
        <div class="col-lg-3 col-md-6">
            <div class="glass-panel p-3 h-100" style="border-left: 4px solid #595cf3;">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-white-50 mb-1 small text-uppercase">Total Members</p>
                        <h3 class="text-primary fw-bold mb-0"><?php echo $membersCount; ?></h3>
                    </div>
                    <div class="bg-primary/20 p-2 rounded-3">
                        <span class="material-symbols-outlined text-primary fs-3">groups</span>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6">
            <div class="glass-panel p-3 h-100" style="border-left: 4px solid #f59e0b;">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-white-50 mb-1 small text-uppercase">Pending</p>
                        <h3 class="text-warning fw-bold mb-0"><?php echo $pendingCount; ?></h3>
                    </div>
                    <div class="bg-warning/20 p-2 rounded-3">
                        <span class="material-symbols-outlined text-warning fs-3">pending_actions</span>
                    </div>
                </div>
                <a href="?page=approval" class="text-white-50 small text-decoration-none" style="font-size: 11px;">
                    <span class="material-symbols-outlined fs-6 align-middle">arrow_forward</span>
                    Lihat semua
                </a>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6">
            <div class="glass-panel p-3 h-100" style="border-left: 4px solid #10b981;">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-white-50 mb-1 small text-uppercase">Approved</p>
                        <h3 class="text-success fw-bold mb-0"><?php echo $teamStats['approved_count'] ?? 0; ?></h3>
                    </div>
                    <div class="bg-success/20 p-2 rounded-3">
                        <span class="material-symbols-outlined text-success fs-3">check_circle</span>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6">
            <div class="glass-panel p-3 h-100" style="border-left: 4px solid #06b6d4;">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-white-50 mb-1 small text-uppercase">Total Requests</p>
                        <h3 class="text-info fw-bold mb-0"><?php echo $teamStats['total_requests'] ?? 0; ?></h3>
                    </div>
                    <div class="bg-info/20 p-2 rounded-3">
                        <span class="material-symbols-outlined text-info fs-3">assignment</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Leave Monitoring Per Member -->
    <div class="row g-3 mb-4">
        <div class="col-12">
            <div class="glass-panel rounded-4 p-4">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h5 class="text-white fw-bold mb-0 d-flex align-items-center gap-2">
                        <span class="material-symbols-outlined text-success">monitoring</span>
                        Monitoring Cuti Per Member
                    </h5>
                </div>
                
                <!-- Tabs with Circle Avatar -->
                <div class="member-tabs-wrapper mb-3">
                    <ul class="nav member-tabs" role="tablist" style="gap: 8px;">
                        <?php foreach($leaveMonitoring as $index => $member): ?>
                        <li class="nav-item" role="presentation" style="flex: 0 0 auto;">
                            <button class="member-tab-btn <?php echo $index === 0 ? 'active' : ''; ?>"
                                    data-bs-toggle="pill"
                                    data-bs-target="#member-<?php echo $member['id']; ?>"
                                    type="button"
                                    role="tab"
                                    title="<?php echo htmlspecialchars($member['name']); ?>">
                                <img src="<?php echo htmlspecialchars(!empty($member['profile_photo']) ? $member['profile_photo'] : 'uploads/profile/default.png'); ?>" 
                                     alt="<?php echo htmlspecialchars($member['name']); ?>"
                                     class="member-avatar"
                                     loading="lazy">
                                <span class="member-name"><?php echo htmlspecialchars(explode(' ', $member['name'])[0]); ?></span>
                            </button>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                
                <!-- Tab Content -->
                <div class="tab-content">
                    <?php foreach($leaveMonitoring as $index => $member): ?>
                    <div class="tab-pane fade <?php echo $index === 0 ? 'show active' : ''; ?>" 
                         id="member-<?php echo $member['id']; ?>" 
                         role="tabpanel">
                        <div class="row g-3">
                            <!-- Total Cuti -->
                            <div class="col-lg-3 col-md-6">
                                <div class="glass-panel p-3 h-100" style="border-left: 4px solid #595cf3;">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <div>
                                            <p class="text-white-50 mb-1 small text-uppercase">Total Cuti</p>
                                            <h3 class="text-primary fw-bold mb-0"><?php echo number_format($member['total_kredit'], 0); ?></h3>
                                            <small class="text-white-50" style="font-size: 11px;">Lapangan + Jatah</small>
                                        </div>
                                        <div class="bg-primary/20 p-3 rounded-3">
                                            <span class="material-symbols-outlined text-primary fs-3">calendar_month</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Cuti Didapat -->
                            <div class="col-lg-3 col-md-6">
                                <div class="glass-panel p-3 h-100" style="border-left: 4px solid #10b981;">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <div>
                                            <p class="text-white-50 mb-1 small text-uppercase">Cuti Didapat</p>
                                            <h3 class="text-success fw-bold mb-0">+<?php echo number_format($member['cuti_didapat'], 0); ?></h3>
                                            <small class="text-white-50" style="font-size: 11px;">Dari lapangan</small>
                                        </div>
                                        <div class="bg-success/20 p-3 rounded-3">
                                            <span class="material-symbols-outlined text-success fs-3">event_available</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Cuti Terpakai -->
                            <div class="col-lg-3 col-md-6">
                                <div class="glass-panel p-3 h-100" style="border-left: 4px solid #ef4444;">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <div>
                                            <p class="text-white-50 mb-1 small text-uppercase">Cuti Terpakai</p>
                                            <h3 class="text-danger fw-bold mb-0"><?php echo number_format($member['cuti_terpakai'], 0); ?></h3>
                                            <small class="text-white-50" style="font-size: 11px;">Cuti tahunan</small>
                                        </div>
                                        <div class="bg-danger/20 p-3 rounded-3">
                                            <span class="material-symbols-outlined text-danger fs-3">cancel</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Sisa Cuti -->
                            <div class="col-lg-3 col-md-6">
                                <div class="glass-panel p-3 h-100" style="border-left: 4px solid #595cf3;">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <div>
                                            <p class="text-white-50 mb-1 small text-uppercase">Sisa Cuti</p>
                                            <h3 class="text-primary fw-bold mb-0"><?php echo number_format($member['sisa_cuti'], 0); ?></h3>
                                            <small class="text-white-50" style="font-size: 11px;">
                                                <?php if($member['sisa_cuti'] > 0): ?>
                                                    Tersedia
                                                <?php else: ?>
                                                    Habis
                                                <?php endif; ?>
                                            </small>
                                        </div>
                                        <div class="bg-primary/20 p-3 rounded-3">
                                            <span class="material-symbols-outlined text-primary fs-3">savings</span>
                                        </div>
                                    </div>

                                    <!-- Progress Bar -->
                                    <?php
                                    $totalEarned = $member['cuti_didapat'];
                                    $remaining = $member['sisa_cuti'];
                                    $percentage = $totalEarned > 0 ? ($remaining / $totalEarned) * 100 : 0;
                                    $percentage = max(0, min(100, $percentage));
                                    ?>
                                    <div class="mt-2" style="background: rgba(255,255,255,0.1); border-radius: 4px; height: 6px;">
                                        <div style="background: linear-gradient(90deg, #595cf3 0%, #7b7ef8 100%); height: 6px; border-radius: 4px; width: <?php echo $percentage; ?>%;"></div>
                                    </div>
                                    <small class="text-white-50" style="font-size: 10px; margin-top: 4px; display: block;">
                                        <?php echo number_format($percentage, 0); ?>% dari cuti didapat
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Member Tabs & Chart -->
    <div class="row g-3">
        <div class="col-12">
            <div class="glass-panel rounded-4 p-4 mb-3">
                <h5 class="text-white fw-bold mb-3 d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">bar_chart</span>
                    Grafik Member: <strong class="text-primary"><?php echo htmlspecialchars($selectedMemberName); ?></strong>
                </h5>
                
                <!-- Member Tabs with Circle Avatar -->
                <div class="member-tabs-wrapper mb-3">
                    <ul class="nav member-tabs" role="tablist" style="gap: 8px;">
                        <?php foreach($members as $m): ?>
                        <li class="nav-item" role="presentation" style="flex: 0 0 auto;">
                            <a class="member-tab-btn <?php echo ($selectedMember == $m['id']) ? 'active' : ''; ?>"
                               href="?page=dashboard&member=<?php echo $m['id']; ?>"
                               title="<?php echo htmlspecialchars($m['name']); ?>">
                                <img src="<?php echo htmlspecialchars(!empty($m['profile_photo']) ? $m['profile_photo'] : 'uploads/profile/default.png'); ?>" 
                                     alt="<?php echo htmlspecialchars($m['name']); ?>"
                                     class="member-avatar"
                                     loading="lazy">
                                <span class="member-name"><?php echo htmlspecialchars(explode(' ', $m['name'])[0]); ?></span>
                            </a>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                
                <!-- Chart -->
                <div style="height: 300px; position: relative;">
                    <canvas id="memberChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Activity (All Members) -->
    <div class="row g-3">
        <div class="col-12">
            <div class="glass-panel rounded-4 p-4">
                <h5 class="text-white fw-bold mb-3 d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">history</span>
                    Aktivitas Semua Member
                </h5>
                
                <?php if ($allRecent && $allRecent->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table-custom">
                        <thead>
                            <tr>
                                <th class="text-white-50">Member</th>
                                <th class="text-white-50">Project</th>
                                <th class="text-white-50">Tanggal</th>
                                <th class="text-white-50">Jenis</th>
                                <th class="text-white-50">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($r = $allRecent->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="material-symbols-outlined text-primary fs-6">person</span>
                                        <?php echo htmlspecialchars($r['member_name']); ?>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($r['keterangan']); ?></td>
                                <td class="text-white-50"><?php echo date('d M Y', strtotime($r['tanggal'])); ?></td>
                                <td>
                                    <span class="badge <?php echo strtolower($r['jenis']) == 'lapangan' ? 'badge-success' : 'badge-warning'; ?> badge-glow">
                                        <?php echo ucfirst($r['jenis']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($r['status'] == 'pending'): ?>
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
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="text-center text-white-50 py-4">
                    <span class="material-symbols-outlined fs-1 d-block mb-2">inbox</span>
                    Belum ada aktivitas
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <?php else: ?>
    <!-- MEMBER: Personal Stats (SYNCHRONIZED with cuti.php) -->
    <div class="row g-3 mb-4">
        <div class="col-lg-4 col-md-6">
            <div class="glass-panel p-3 h-100" style="border-left: 4px solid #595cf3;">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-white-50 mb-1 small text-uppercase">Saldo Cuti</p>
                        <h3 class="text-primary fw-bold mb-0"><?php echo $saldo; ?> Hari</h3>
                    </div>
                    <div class="bg-primary/20 p-2 rounded-3">
                        <span class="material-symbols-outlined text-primary fs-3">event_available</span>
                    </div>
                </div>
                <div class="mt-2">
                    <div class="progress" style="height: 4px; background: rgba(255,255,255,0.1);">
                        <div class="progress-bar bg-primary" role="progressbar" style="width: <?php echo min($saldo * 10, 100); ?>%"></div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4 col-md-6">
            <div class="glass-panel p-3 h-100" style="border-left: 4px solid #10b981;">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-white-50 mb-1 small text-uppercase">Total Project</p>
                        <h3 class="text-success fw-bold mb-0"><?php echo $totalProject; ?></h3>
                    </div>
                    <div class="bg-success/20 p-2 rounded-3">
                        <span class="material-symbols-outlined text-success fs-3">folder</span>
                    </div>
                </div>
                <small class="text-white-50" style="font-size: 11px;">Dinas Lapangan</small>
            </div>
        </div>
        
        <div class="col-lg-4 col-md-6">
            <div class="glass-panel p-3 h-100" style="border-left: 4px solid #f59e0b;">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-white-50 mb-1 small text-uppercase">Bulan Ini</p>
                        <h4 class="text-warning fw-bold mb-0">Rp <?php echo number_format($monthEarnings, 0, ',', '.'); ?></h4>
                    </div>
                    <div class="bg-warning/20 p-2 rounded-3">
                        <span class="material-symbols-outlined text-warning fs-3">calendar_month</span>
                    </div>
                </div>
                <small class="text-white-50" style="font-size: 11px;"><?php echo date('F Y'); ?></small>
            </div>
        </div>
    </div>
    
    <!-- Member Chart -->
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="glass-panel rounded-4 p-4 mb-3">
                <h5 class="text-white fw-bold mb-3 d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">bar_chart</span>
                    Grafik Project & Cuti <?php echo $currentYear; ?>
                </h5>
                <div style="height: 250px; position: relative;">
                    <canvas id="memberChart"></canvas>
                </div>
            </div>
            
            <!-- Recent Activity -->
            <div class="glass-panel rounded-4 p-4">
                <h5 class="text-white fw-bold mb-3 d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">history</span>
                    Aktivitas Terbaru
                </h5>
                
                <?php if ($recentRes->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table-custom">
                        <thead>
                            <tr>
                                <th class="text-white-50">Project</th>
                                <th class="text-white-50">Tanggal</th>
                                <th class="text-white-50">Jenis</th>
                                <th class="text-white-50">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($r = $recentRes->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="material-symbols-outlined text-primary fs-6">folder</span>
                                        <?php echo htmlspecialchars($r['keterangan']); ?>
                                    </div>
                                </td>
                                <td class="text-white-50"><?php echo date('d M Y', strtotime($r['tanggal'])); ?></td>
                                <td>
                                    <span class="badge <?php echo strtolower($r['jenis']) == 'lapangan' ? 'badge-success' : 'badge-warning'; ?> badge-glow">
                                        <?php echo ucfirst($r['jenis']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($r['status'] == 'pending'): ?>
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
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="text-center text-white-50 py-4">
                    <span class="material-symbols-outlined fs-1 d-block mb-2">inbox</span>
                    Belum ada aktivitas
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="col-lg-4">
            <!-- Upcoming Holidays -->
            <div class="glass-panel rounded-4 p-4 mb-3">
                <h5 class="text-white fw-bold mb-3 d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">celebration</span>
                    Libur Mendatang
                </h5>
                
                <?php
                $holidayFile = __DIR__ . '/../ajax/holiday_cache.json';
                $upcomingHolidays = [];
                if (file_exists($holidayFile)) {
                    $holidays = json_decode(file_get_contents($holidayFile), true);
                    $today = date('Y-m-d');
                    foreach ($holidays as $date => $name) {
                        if ($date >= $today) {
                            $upcomingHolidays[] = ['date' => $date, 'name' => $name];
                            if (count($upcomingHolidays) >= 3) break;
                        }
                    }
                }
                ?>
                
                <?php if (count($upcomingHolidays) > 0): ?>
                <div class="space-y-2">
                    <?php foreach($upcomingHolidays as $holiday): ?>
                    <div class="d-flex align-items-center gap-3 p-2 rounded-3" style="background: rgba(239,68,68,0.1); border-left: 3px solid #ef4444;">
                        <span class="material-symbols-outlined text-danger fs-5">festival</span>
                        <div class="flex-grow-1">
                            <p class="text-white fw-medium mb-0" style="font-size: 13px;"><?php echo htmlspecialchars($holiday['name']); ?></p>
                            <small class="text-white-50" style="font-size: 11px;">
                                <?php echo date('d M Y', strtotime($holiday['date'])); ?>
                            </small>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <p class="text-white-50 text-center py-3">Tidak ada libur mendatang</p>
                <?php endif; ?>
            </div>
            
            <!-- Quick Stats -->
            <div class="glass-panel rounded-4 p-4 mb-3">
                <h5 class="text-white fw-bold mb-3 d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">insights</span>
                    Statistik Cepat
                </h5>
                <div class="space-y-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-white-50" style="font-size: 13px;">Total Lapangan</span>
                        <span class="text-white fw-bold" style="font-size: 14px;">Rp <?php echo number_format($totalUang, 0, ',', '.'); ?></span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-white-50" style="font-size: 13px;">Rata-rata/Bulan</span>
                        <span class="text-white fw-bold" style="font-size: 14px;">Rp <?php echo number_format($totalUang / max(date('n'), 1), 0, ',', '.'); ?></span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-white-50" style="font-size: 13px;">Total Project</span>
                        <span class="text-white fw-bold" style="font-size: 14px;"><?php echo $totalProject; ?></span>
                    </div>
                </div>
            </div>
            
            <!-- Announcements -->
            <div class="glass-panel rounded-4 p-4">
                <h5 class="text-white fw-bold mb-3 d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">campaign</span>
                    Pengumuman
                </h5>
                <div class="p-3 rounded-3" style="background: rgba(89,92,243,0.1); border-left: 3px solid #595cf3;">
                    <p class="text-white mb-1" style="font-size: 13px; font-weight: 600;">📢 Sistem AyoCuti</p>
                    <p class="text-white-50 mb-0" style="font-size: 12px;">
                        Aplikasi manajemen cuti dan laporan dinas untuk meningkatkan produktivitas tim.
                    </p>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
// Member Chart (2 Lines - Lapangan & Cuti)
const ctx = document.getElementById('memberChart').getContext('2d');
const lapanganData = <?php echo json_encode(array_values($role === 'member' ? $yearlyLapangan : $memberLapangan)); ?>;
const cutiData = <?php echo json_encode(array_values($role === 'member' ? $yearlyCuti : $memberCuti)); ?>;
const monthLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

new Chart(ctx, {
    type: 'line',
    data: {
        labels: monthLabels,
        datasets: [
            {
                label: 'Dinas Lapangan',
                data: lapanganData,
                borderColor: '#10b981',
                backgroundColor: 'rgba(16,185,129,0.2)',
                borderWidth: 3,
                fill: true,
                tension: 0.5,
                pointBackgroundColor: '#10b981',
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 5,
                pointHoverRadius: 7
            },
            {
                label: 'Cuti',
                data: cutiData,
                borderColor: '#595cf3',
                backgroundColor: 'rgba(89,92,243,0.2)',
                borderWidth: 3,
                fill: true,
                tension: 0.5,
                pointBackgroundColor: '#595cf3',
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 5,
                pointHoverRadius: 7
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: true,
                position: 'top',
                labels: {
                    color: 'rgba(255,255,255,0.8)',
                    font: { size: 12 },
                    usePointStyle: true,
                    pointStyle: 'circle'
                }
            },
            tooltip: {
                backgroundColor: 'rgba(26,27,58,0.95)',
                titleColor: '#fff',
                bodyColor: '#fff',
                borderColor: 'rgba(255,255,255,0.1)',
                borderWidth: 1,
                padding: 12,
                displayColors: true,
                callbacks: {
                    label: function(context) {
                        let label = context.dataset.label || '';
                        let value = Math.round(context.parsed.y || 0);
                        return label + ': ' + value + ' hari';
                    }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                grid: {
                    color: 'rgba(255,255,255,0.05)'
                },
                ticks: {
                    color: 'rgba(255,255,255,0.6)',
                    callback: function(value) {
                        return Math.round(value) + ' hari';
                    }
                }
            },
            x: {
                grid: {
                    display: false
                },
                ticks: {
                    color: 'rgba(255,255,255,0.6)'
                }
            }
        }
    }
});
</script>

<style>
.space-y-2 > * + * { margin-top: 0.5rem; }
.space-y-3 > * + * { margin-top: 0.75rem; }

/* ============================================
   MEMBER TABS - CIRCLE AVATAR STYLE
   ============================================ */
.member-tabs-wrapper {
    width: 100%;
    overflow: hidden;
}

.member-tabs {
    display: flex;
    flex-wrap: nowrap;
    overflow-x: auto;
    overflow-y: hidden;
    gap: 8px;
    padding: 8px 4px;
    -webkit-overflow-scrolling: touch;
    scrollbar-width: thin;
}

.member-tabs::-webkit-scrollbar {
    height: 4px;
}

.member-tabs::-webkit-scrollbar-track {
    background: rgba(255, 255, 255, 0.05);
    border-radius: 2px;
}

.member-tabs::-webkit-scrollbar-thumb {
    background: rgba(89, 92, 243, 0.5);
    border-radius: 2px;
}

.member-tabs::-webkit-scrollbar-thumb:hover {
    background: rgba(89, 92, 243, 0.8);
}

.member-tab-btn {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 6px;
    padding: 8px;
    background: transparent;
    border: none;
    border-radius: 12px;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    cursor: pointer;
    min-width: 70px;
    text-decoration: none !important;
}

.member-tab-btn:hover {
    background: rgba(255, 255, 255, 0.05);
    transform: translateY(-2px);
}

.member-tab-btn.active {
    background: rgba(89, 92, 243, 0.15);
}

.member-avatar {
    width: 56px;
    height: 56px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid rgba(255, 255, 255, 0.1);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    opacity: 0.7;
    flex-shrink: 0;
}

.member-tab-btn:hover .member-avatar {
    opacity: 1;
    transform: scale(1.08);
    border-color: rgba(89, 92, 243, 0.5);
}

.member-tab-btn.active .member-avatar {
    border-color: #595cf3;
    opacity: 1;
    box-shadow: 0 0 20px rgba(89, 92, 243, 0.6),
                inset 0 0 0 2px rgba(89, 92, 243, 0.3);
    transform: scale(1.1);
}

.member-name {
    font-size: 11px;
    color: rgba(255, 255, 255, 0.6);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 64px;
    text-align: center;
    font-weight: 500;
    transition: all 0.3s ease;
}

.member-tab-btn:hover .member-name {
    color: rgba(255, 255, 255, 0.9);
}

.member-tab-btn.active .member-name {
    color: white;
    font-weight: 600;
}

/* Mobile Responsive */
@media (max-width: 576px) {
    .member-avatar {
        width: 48px;
        height: 48px;
    }
    
    .member-tab-btn {
        min-width: 64px;
        padding: 6px;
        gap: 4px;
    }
    
    .member-name {
        font-size: 10px;
        max-width: 56px;
    }
}

@media (max-width: 991.98px) {
    .member-avatar {
        width: 52px;
        height: 52px;
    }
    
    .member-tab-btn {
        min-width: 68px;
    }
    
    .member-name {
        font-size: 10px;
        max-width: 60px;
    }
}

/* Nav Pills Custom Style */
.nav-pills .nav-link {
    background: rgba(255,255,255,0.05);
    color: rgba(255,255,255,0.7);
    border: 1px solid rgba(255,255,255,0.1);
    border-radius: 8px;
}

.nav-pills .nav-link.active {
    background: linear-gradient(135deg, #595cf3 0%, #4a4dcf 100%);
    color: white;
    border-color: #595cf3;
}

.nav-pills .nav-link:hover {
    background: rgba(255,255,255,0.1);
    color: white;
}
</style>
