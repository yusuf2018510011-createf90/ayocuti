<?php
require_once 'config/database.php';

if(session_status() === PHP_SESSION_NONE){
    session_start();
}

$user = $_SESSION['user'];
$user_id = $user['id'];
$nama = $user['name'];
$role = $user['role'];

// Get user stats
$userStats = $conn->prepare("
    SELECT 
        COUNT(*) as total_requests,
        SUM(CASE WHEN status='pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status='approved' THEN 1 ELSE 0 END) as approved,
        ROUND(SUM(CASE WHEN status='approved' AND LOWER(jenis)='lapangan' THEN kredit ELSE 0 END), 0) as cuti_didapat,
        ROUND(SUM(CASE WHEN status='approved' AND LOWER(jenis)='cuti' THEN debit ELSE 0 END), 0) as cuti_terpakai,
        ROUND(SUM(CASE WHEN status='approved' THEN kredit - debit ELSE 0 END), 0) as sisa_cuti
    FROM cuti
    WHERE user_id = ?
");
$userStats->bind_param("i", $user_id);
$userStats->execute();
$stats = $userStats->get_result()->fetch_assoc();
$userStats->close();

// Get recent requests
$recentQuery = $conn->prepare("SELECT * FROM cuti WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$recentQuery->bind_param("i", $user_id);
$recentQuery->execute();
$recentRequests = $recentQuery->get_result();
$recentQuery->close();

// Get monthly data for chart (current year)
$currentYear = date('Y');
$chartQuery = $conn->prepare("
    SELECT 
        MONTH(tanggal) as month,
        SUM(CASE WHEN LOWER(jenis)='lapangan' THEN 1 ELSE 0 END) as lapangan,
        SUM(CASE WHEN LOWER(jenis)='cuti' THEN 1 ELSE 0 END) as cuti
    FROM cuti
    WHERE user_id = ? AND YEAR(tanggal) = ? AND status='approved'
    GROUP BY MONTH(tanggal)
    ORDER BY MONTH(tanggal)
");
$chartQuery->bind_param("ii", $user_id, $currentYear);
$chartQuery->execute();
$chartData = $chartQuery->get_result();

$monthlyLabels = [];
$monthlyLapangan = [];
$monthlyCuti = [];
for ($m = 1; $m <= 12; $m++) {
    $monthlyLabels[] = date('M', mktime(0, 0, 0, $m, 1));
    $monthlyLapangan[$m] = 0;
    $monthlyCuti[$m] = 0;
}

while($row = $chartData->fetch_assoc()){
    $month = $row['month'];
    $monthlyLapangan[$month] = (int)$row['lapangan'];
    $monthlyCuti[$month] = (int)$row['cuti'];
}
$chartQuery->close();

$monthlyLapangan = array_values($monthlyLapangan);
$monthlyCuti = array_values($monthlyCuti);
?>

<div class="animate-fade-in-up">
    <!-- Welcome Section -->
    <div class="modern-card mb-4" style="background: linear-gradient(135deg, rgba(89,92,243,0.15) 0%, rgba(26,27,58,0.6) 100%);">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div>
                <h2 class="text-white fw-bold mb-1" style="font-size: 24px;">
                    👋 Selamat Datang, <?= htmlspecialchars(explode(' ', $nama)[0]) ?>!
                </h2>
                <p class="text-white-50 mb-0" style="font-size: 14px;">
                    Dashboard manajemen cuti dan lapangan
                </p>
            </div>
            <?php if ($role == 'member'): ?>
            <div class="d-flex gap-2">
                <a href="?page=cuti" class="btn-modern btn-primary-modern">
                    <span class="material-symbols-outlined">edit</span>
                    Ajukan Cuti
                </a>
                <a href="?page=laporan" class="btn-modern btn-success-modern">
                    <span class="material-symbols-outlined">description</span>
                    Laporan
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Statistics Grid -->
    <div class="responsive-grid">
        <div class="stat-card-modern">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <p class="stat-label">Total Request</p>
                    <h3 class="stat-value text-white mb-1"><?= $stats['total_requests'] ?? 0 ?></h3>
                    <small class="stat-sublabel">Semua pengajuan</small>
                </div>
                <div class="stat-icon">
                    <span class="material-symbols-outlined" style="color: var(--primary);">assignment</span>
                </div>
            </div>
        </div>

        <div class="stat-card-modern" style="--primary: var(--warning);">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <p class="stat-label">Pending</p>
                    <h3 class="stat-value text-warning mb-1"><?= $stats['pending'] ?? 0 ?></h3>
                    <small class="stat-sublabel">Menunggu approval</small>
                </div>
                <div class="stat-icon" style="background: rgba(245,158,11,0.15);">
                    <span class="material-symbols-outlined" style="color: var(--warning);">pending_actions</span>
                </div>
            </div>
        </div>

        <div class="stat-card-modern" style="--primary: var(--success);">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <p class="stat-label">Cuti Didapat</p>
                    <h3 class="stat-value text-success mb-1">+<?= $stats['cuti_didapat'] ?? 0 ?></h3>
                    <small class="stat-sublabel">Hari cuti earned</small>
                </div>
                <div class="stat-icon" style="background: rgba(16,185,129,0.15);">
                    <span class="material-symbols-outlined" style="color: var(--success);">event_available</span>
                </div>
            </div>
        </div>

        <div class="stat-card-modern" style="--primary: var(--danger);">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <p class="stat-label">Sisa Cuti</p>
                    <h3 class="stat-value text-danger mb-1"><?= $stats['sisa_cuti'] ?? 0 ?></h3>
                    <small class="stat-sublabel">Hari tersedia</small>
                </div>
                <div class="stat-icon" style="background: rgba(239,68,68,0.15);">
                    <span class="material-symbols-outlined" style="color: var(--danger);">calendar_month</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Section -->
    <div class="row g-4 mb-4">
        <div class="col-lg-8">
            <div class="modern-card h-100">
                <div class="section-header">
                    <h5 class="section-title mb-0">
                        <span class="section-icon">
                            <span class="material-symbols-outlined">trending_up</span>
                        </span>
                        Aktivitas <?= $currentYear ?>
                    </h5>
                </div>
                <div style="height: 280px; position: relative;">
                    <canvas id="activityChart"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="modern-card h-100">
                <div class="section-header">
                    <h5 class="section-title mb-0">
                        <span class="section-icon">
                            <span class="material-symbols-outlined">pie_chart</span>
                        </span>
                        Summary
                    </h5>
                </div>
                <div style="height: 200px; position: relative;">
                    <canvas id="summaryChart"></canvas>
                </div>
                <div class="mt-3">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-white-50 small">Lapangan</span>
                        <span class="text-white small fw-medium"><?= array_sum($monthlyLapangan) ?>x</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-white-50 small">Cuti</span>
                        <span class="text-white small fw-medium"><?= array_sum($monthlyCuti) ?>x</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Requests -->
    <div class="modern-card">
        <div class="section-header">
            <h5 class="section-title mb-0">
                <span class="section-icon">
                    <span class="material-symbols-outlined">history</span>
                </span>
                Request Terakhir
            </h5>
            <a href="?page=laporan" class="btn-modern btn-primary-modern" style="padding: 6px 16px; font-size: 13px;">
                Lihat Semua
            </a>
        </div>

        <?php if ($recentRequests->num_rows > 0): ?>
        <div class="table-responsive">
            <table class="table-modern">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Jenis</th>
                        <th>Keterangan</th>
                        <th>Debit</th>
                        <th>Kredit</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $recentRequests->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="material-symbols-outlined text-white-50" style="font-size: 16px;">calendar_today</span>
                                <span class="text-white"><?= date('d M Y', strtotime($row['tanggal'])) ?></span>
                            </div>
                        </td>
                        <td>
                            <span class="badge-modern badge-<?= strtolower($row['jenis']) == 'lapangan' ? 'primary' : 'warning' ?>">
                                <span class="material-symbols-outlined" style="font-size: 12px;">
                                    <?= strtolower($row['jenis']) == 'lapangan' ? 'work' : 'event' ?>
                                </span>
                                <?= ucfirst($row['jenis']) ?>
                            </span>
                        </td>
                        <td class="text-white-50" style="max-width: 200px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                            <?= htmlspecialchars($row['keterangan']) ?>
                        </td>
                        <td class="<?= $row['debit'] > 0 ? 'text-danger fw-bold' : 'text-white-50' ?>">
                            <?= $row['debit'] > 0 ? '-' . $row['debit'] : '-' ?>
                        </td>
                        <td class="<?= $row['kredit'] > 0 ? 'text-success fw-bold' : 'text-white-50' ?>">
                            <?= $row['kredit'] > 0 ? '+' . $row['kredit'] : '-' ?>
                        </td>
                        <td>
                            <?php if ($row['status'] == 'pending'): ?>
                            <span class="badge-modern badge-warning">
                                <span class="material-symbols-outlined" style="font-size: 12px;">pending</span>
                                Pending
                            </span>
                            <?php else: ?>
                            <span class="badge-modern badge-success">
                                <span class="material-symbols-outlined" style="font-size: 12px;">check_circle</span>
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
        <div class="text-center text-white-50 py-5">
            <span class="material-symbols-outlined fs-1 d-block mb-2">inbox</span>
            <p>Belum ada request</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Activity Chart (Line)
const activityCtx = document.getElementById('activityChart').getContext('2d');
new Chart(activityCtx, {
    type: 'line',
    data: {
        labels: <?= json_encode($monthlyLabels) ?>,
        datasets: [
            {
                label: 'Lapangan',
                data: <?= json_encode($monthlyLapangan) ?>,
                borderColor: '#595cf3',
                backgroundColor: 'rgba(89, 92, 243, 0.1)',
                fill: true,
                tension: 0.4,
                pointRadius: 4,
                pointHoverRadius: 6
            },
            {
                label: 'Cuti',
                data: <?= json_encode($monthlyCuti) ?>,
                borderColor: '#f59e0b',
                backgroundColor: 'rgba(245, 158, 11, 0.1)',
                fill: true,
                tension: 0.4,
                pointRadius: 4,
                pointHoverRadius: 6
            }
        ]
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
                position: 'top',
                labels: {
                    color: 'rgba(255,255,255,0.8)',
                    font: { size: 11 },
                    usePointStyle: true
                }
            },
            tooltip: {
                backgroundColor: 'rgba(26, 27, 58, 0.98)',
                titleColor: '#fff',
                bodyColor: '#fff',
                borderColor: 'rgba(255,255,255,0.1)',
                borderWidth: 1,
                padding: 12,
                titleFont: { size: 13 },
                bodyFont: { size: 12 }
            }
        },
        scales: {
            y: {
                grid: { color: 'rgba(255,255,255,0.05)' },
                ticks: {
                    color: 'rgba(255,255,255,0.6)',
                    font: { size: 10 },
                    stepSize: 1
                }
            },
            x: {
                grid: { color: 'rgba(255,255,255,0.05)' },
                ticks: {
                    color: 'rgba(255,255,255,0.6)',
                    font: { size: 10 }
                }
            }
        }
    }
});

// Summary Chart (Doughnut)
const summaryCtx = document.getElementById('summaryChart').getContext('2d');
new Chart(summaryCtx, {
    type: 'doughnut',
    data: {
        labels: ['Lapangan', 'Cuti'],
        datasets: [{
            data: [<?= array_sum($monthlyLapangan) ?>, <?= array_sum($monthlyCuti) ?>],
            backgroundColor: [
                'rgba(89, 92, 243, 0.8)',
                'rgba(245, 158, 11, 0.8)'
            ],
            borderColor: [
                'rgba(89, 92, 243, 1)',
                'rgba(245, 158, 11, 1)'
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
                    font: { size: 11 },
                    usePointStyle: true
                }
            },
            tooltip: {
                backgroundColor: 'rgba(26, 27, 58, 0.98)',
                titleColor: '#fff',
                bodyColor: '#fff',
                padding: 12,
                titleFont: { size: 13 },
                bodyFont: { size: 12 }
            }
        }
    }
});
</script>

<style>
/* Dashboard specific styles */
.badge-lapangan {
    background: rgba(89, 92, 243, 0.2);
    color: #a5b4fc;
    border-color: rgba(89, 92, 243, 0.3);
}

.badge-cuti {
    background: rgba(245, 158, 11, 0.2);
    color: #fcd34d;
    border-color: rgba(245, 158, 11, 0.3);
}

/* Mobile optimizations */
@media (max-width: 768px) {
    .responsive-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .stat-value {
        font-size: 20px !important;
    }
    
    .section-header {
        flex-direction: column;
        align-items: flex-start;
    }
}

@media (max-width: 576px) {
    .responsive-grid {
        grid-template-columns: 1fr;
    }
    
    .welcome-section h2 {
        font-size: 20px !important;
    }
}
</style>
