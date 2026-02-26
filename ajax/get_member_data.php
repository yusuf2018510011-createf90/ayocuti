<?php
/**
 * Get Member Data for AJAX Tab Switching
 * Returns statistics and timeline HTML
 */
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] == 'member') {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$page = $_GET['page'] ?? 'cuti';
$member_id = intval($_GET['member'] ?? 0);

if (!$member_id) {
    echo json_encode(['error' => 'Invalid member ID']);
    exit;
}

// Get member info
$memberQuery = $conn->prepare("SELECT name FROM users WHERE id = ?");
$memberQuery->bind_param("i", $member_id);
$memberQuery->execute();
$member = $memberQuery->get_result()->fetch_assoc();
$memberQuery->close();

if (!$member) {
    echo json_encode(['error' => 'Member not found']);
    exit;
}

// Get statistics based on page
if ($page === 'cuti') {
    $statsQuery = $conn->prepare("
        SELECT 
            ROUND(SUM(kredit - debit), 0) as sisa_cuti,
            COUNT(*) as total,
            SUM(CASE WHEN status='pending' THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN status='approved' THEN 1 ELSE 0 END) as approved
        FROM cuti
        WHERE user_id = ? AND LOWER(jenis) = 'cuti'
    ");
    $statsQuery->bind_param("i", $member_id);
    $statsQuery->execute();
    $stats = $statsQuery->get_result()->fetch_assoc();
    $statsQuery->close();
    
    $response = [
        'stats' => [
            'sisa_cuti' => (int)($stats['sisa_cuti'] ?? 0),
            'total' => (int)($stats['total'] ?? 0),
            'pending' => (int)($stats['pending'] ?? 0),
            'approved' => (int)($stats['approved'] ?? 0)
        ]
    ];
    
    // Get timeline HTML
    $timelineQuery = $conn->prepare("
        SELECT cuti.*, users.name AS member_name, users.profile_photo, au.name AS approved_by_name 
        FROM cuti 
        JOIN users ON cuti.user_id = users.id 
        LEFT JOIN users au ON cuti.approved_by = au.id 
        WHERE cuti.user_id = ? AND LOWER(cuti.jenis) = 'cuti' 
        ORDER BY cuti.tanggal DESC 
        LIMIT 10
    ");
    $timelineQuery->bind_param("i", $member_id);
    $timelineQuery->execute();
    $timeline = $timelineQuery->get_result();
    
    $timelineHTML = '';
    if ($timeline->num_rows > 0) {
        while($row = $timeline->fetch_assoc()) {
            $timelineHTML .= '<div class="timeline-item" data-status="' . $row['status'] . '">';
            $timelineHTML .= '<div class="d-flex justify-content-between align-items-start mb-2">';
            $timelineHTML .= '<div>';
            $timelineHTML .= '<h6 class="text-white fw-bold mb-1">' . htmlspecialchars($row['keterangan']) . '</h6>';
            $timelineHTML .= '<p class="text-white-50 small mb-0">';
            $timelineHTML .= '<span class="material-symbols-outlined align-middle" style="font-size: 14px;">calendar_month</span> ';
            $timelineHTML .= date('d M Y', strtotime($row['tanggal'])) . ' - ' . date('d M Y', strtotime($row['tanggal_selesai']));
            $timelineHTML .= '<span class="mx-2">•</span>';
            $statusClass = $row['status'] == 'approved' ? 'success' : ($row['status'] == 'pending' ? 'warning' : 'danger');
            $timelineHTML .= '<span class="text-' . $statusClass . '">' . ucfirst($row['status']) . '</span>';
            $timelineHTML .= '</p></div><div class="text-end">';
            $timelineHTML .= '<span class="badge badge-modern badge-' . $statusClass . '">';
            if ($row['status'] == 'pending') {
                $timelineHTML .= '<span class="material-symbols-outlined" style="font-size: 12px;">pending</span> Pending';
            } elseif ($row['status'] == 'approved') {
                $timelineHTML .= '<span class="material-symbols-outlined" style="font-size: 12px;">check_circle</span> Approved';
            } else {
                $timelineHTML .= '<span class="material-symbols-outlined" style="font-size: 12px;">cancel</span> Rejected';
            }
            $timelineHTML .= '</span>';
            if (!empty($row['approved_by_name'])) {
                $timelineHTML .= '<p class="text-white-50 small mt-1 mb-0" style="font-size: 10px;">by: ' . htmlspecialchars($row['approved_by_name']) . '</p>';
            }
            $timelineHTML .= '</div></div>';
            $timelineHTML .= '<div class="d-flex gap-3 align-items-center">';
            $timelineHTML .= '<div><p class="text-white-50 mb-0" style="font-size: 10px;">Debit</p>';
            $timelineHTML .= '<p class="text-danger fw-bold mb-0" style="font-size: 14px;">-' . $row['debit'] . '</p></div>';
            $timelineHTML .= '<div><p class="text-white-50 mb-0" style="font-size: 10px;">Kredit</p>';
            $timelineHTML .= '<p class="text-success fw-bold mb-0" style="font-size: 14px;">+' . $row['kredit'] . '</p></div>';
            if ($row['status'] == 'approved') {
                $timelineHTML .= '<div class="ms-auto">';
                $timelineHTML .= '<a href="ajax/export_cuti_pdf.php?id=' . $row['id'] . '" target="_blank" class="btn-modern btn-danger-modern btn-sm" title="Export PDF">';
                $timelineHTML .= '<span class="material-symbols-outlined" style="font-size: 14px;">picture_as_pdf</span></a></div>';
            }
            $timelineHTML .= '</div></div>';
        }
    } else {
        $timelineHTML = '<div class="text-center text-white-50 py-5">';
        $timelineHTML .= '<span class="material-symbols-outlined fs-1 d-block mb-3">event_busy</span>';
        $timelineHTML .= '<p>Belum ada pengajuan cuti</p></div>';
    }
    $timelineQuery->close();
    
    $response['timeline'] = $timelineHTML;
    
} elseif ($page === 'lapangan') {
    $statsQuery = $conn->prepare("
        SELECT 
            ROUND(SUM(kredit - debit), 0) as sisa_cuti,
            SUM(CASE WHEN LOWER(jenis) = 'lapangan' AND status = 'approved' THEN kredit ELSE 0 END) as total_earned,
            COUNT(*) as total_records,
            SUM(CASE WHEN status='pending' THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN status='approved' THEN 1 ELSE 0 END) as approved
        FROM cuti
        WHERE user_id = ?
    ");
    $statsQuery->bind_param("i", $member_id);
    $statsQuery->execute();
    $stats = $statsQuery->get_result()->fetch_assoc();
    $statsQuery->close();
    
    $response = [
        'stats' => [
            'sisa_cuti' => (int)($stats['sisa_cuti'] ?? 0),
            'total_earned' => (int)($stats['total_earned'] ?? 0),
            'total_records' => (int)($stats['total_records'] ?? 0),
            'pending' => (int)($stats['pending'] ?? 0),
            'approved' => (int)($stats['approved'] ?? 0)
        ]
    ];
    
    // Get timeline HTML
    $timelineQuery = $conn->prepare("
        SELECT cuti.*, users.name AS member_name, users.profile_photo, au.name AS approved_by_name 
        FROM cuti 
        JOIN users ON cuti.user_id = users.id 
        LEFT JOIN users au ON cuti.approved_by = au.id 
        WHERE cuti.user_id = ? AND LOWER(cuti.jenis) = 'lapangan' 
        ORDER BY cuti.tanggal DESC 
        LIMIT 10
    ");
    $timelineQuery->bind_param("i", $member_id);
    $timelineQuery->execute();
    $timeline = $timelineQuery->get_result();
    
    $timelineHTML = '';
    if ($timeline->num_rows > 0) {
        while($row = $timeline->fetch_assoc()) {
            $timelineHTML .= '<div class="timeline-item" data-status="' . $row['status'] . '">';
            $timelineHTML .= '<div class="d-flex justify-content-between align-items-start mb-2">';
            $timelineHTML .= '<div>';
            $timelineHTML .= '<h6 class="text-white fw-bold mb-1">' . htmlspecialchars($row['keterangan']) . '</h6>';
            $timelineHTML .= '<p class="text-white-50 small mb-0">';
            $timelineHTML .= '<span class="material-symbols-outlined align-middle" style="font-size: 14px;">calendar_month</span> ';
            $timelineHTML .= date('d M Y', strtotime($row['tanggal'])) . ' - ' . date('d M Y', strtotime($row['tanggal_selesai']));
            $timelineHTML .= '<span class="mx-2">•</span>';
            $statusClass = $row['status'] == 'approved' ? 'success' : ($row['status'] == 'pending' ? 'warning' : 'danger');
            $timelineHTML .= '<span class="text-' . $statusClass . '">' . ucfirst($row['status']) . '</span>';
            $timelineHTML .= '</p></div><div class="text-end">';
            $timelineHTML .= '<span class="badge badge-modern badge-' . $statusClass . '">';
            if ($row['status'] == 'pending') {
                $timelineHTML .= '<span class="material-symbols-outlined" style="font-size: 12px;">pending</span> Pending';
            } elseif ($row['status'] == 'approved') {
                $timelineHTML .= '<span class="material-symbols-outlined" style="font-size: 12px;">check_circle</span> Approved';
            } else {
                $timelineHTML .= '<span class="material-symbols-outlined" style="font-size: 12px;">cancel</span> Rejected';
            }
            $timelineHTML .= '</span>';
            if (!empty($row['approved_by_name'])) {
                $timelineHTML .= '<p class="text-white-50 small mt-1 mb-0" style="font-size: 10px;">by: ' . htmlspecialchars($row['approved_by_name']) . '</p>';
            }
            $timelineHTML .= '</div></div>';
            $timelineHTML .= '<div class="d-flex gap-3 align-items-center">';
            $timelineHTML .= '<div><p class="text-white-50 mb-0" style="font-size: 10px;">Total Hari</p>';
            $timelineHTML .= '<p class="text-white fw-bold mb-0" style="font-size: 14px;">' . ($row['total_calendar_days'] ?? $row['debit']) . '</p></div>';
            $timelineHTML .= '<div><p class="text-white-50 mb-0" style="font-size: 10px;">Cuti Didapat</p>';
            $timelineHTML .= '<p class="text-success fw-bold mb-0" style="font-size: 14px;">+' . $row['kredit'] . '</p></div>';
            if ($row['status'] == 'approved') {
                $timelineHTML .= '<div class="ms-auto d-flex gap-2">';
                $timelineHTML .= '<a href="ajax/export_project_excel.php?user=' . $member_id . '&project=' . urlencode($row['keterangan']) . '" class="btn-modern btn-success-modern btn-sm" title="Export Excel">';
                $timelineHTML .= '<span class="material-symbols-outlined" style="font-size: 14px;">table_chart</span></a>';
                $timelineHTML .= '<a href="ajax/export_project_pdf.php?user=' . $member_id . '&project=' . urlencode($row['keterangan']) . '" class="btn-modern btn-danger-modern btn-sm" title="Export PDF">';
                $timelineHTML .= '<span class="material-symbols-outlined" style="font-size: 14px;">picture_as_pdf</span></a></div>';
            }
            $timelineHTML .= '</div></div>';
        }
    } else {
        $timelineHTML = '<div class="text-center text-white-50 py-5">';
        $timelineHTML .= '<span class="material-symbols-outlined fs-1 d-block mb-3">work_off</span>';
        $timelineHTML .= '<p>Belum ada dinas lapangan</p></div>';
    }
    $timelineQuery->close();
    
    $response['timeline'] = $timelineHTML;
}

echo json_encode($response);
?>
