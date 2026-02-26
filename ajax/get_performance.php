<?php
/**
 * Get Performance Data
 * Fixed: Authorization check, input validation, SQL injection prevention
 */
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

// Enable error logging (not display)
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Check authentication
if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

// Authorization check - only admin and atasan can view performance data
$user_role = $_SESSION['user']['role'];
if ($user_role != 'admin' && $user_role != 'atasan') {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "Access denied. Admin/Atasan only."]);
    exit;
}

// Validate and sanitize input
$year = filter_input(INPUT_GET, 'year', FILTER_VALIDATE_INT);
$month = filter_input(INPUT_GET, 'month', FILTER_VALIDATE_INT);

// Set defaults
if (!$year || $year < 2020 || $year > 2030) {
    $year = (int)date('Y');
}
if (!$month || $month < 1 || $month > 12) {
    $month = (int)date('n');
}

/* ================= GET ALL MEMBERS PERFORMANCE ================= */

// Get all members
$membersQuery = $conn->query("SELECT id, name, role FROM users WHERE role = 'member' ORDER BY name ASC");
$members = [];

while ($member = $membersQuery->fetch_assoc()) {
    $members[] = $member;
}

$performanceData = [];

foreach ($members as $member) {
    $userId = $member['id'];

    // Get all approved records for this member in the selected period
    $recordsQuery = $conn->prepare("
        SELECT tanggal, tanggal_selesai, jenis, debit, kredit, status
        FROM cuti
        WHERE user_id = ?
        AND status = 'approved'
        AND YEAR(tanggal) = ?
        AND MONTH(tanggal) = ?
        ORDER BY tanggal DESC
    ");
    $recordsQuery->bind_param("iii", $userId, $year, $month);
    $recordsQuery->execute();
    $records = $recordsQuery->get_result();

    $totalFieldDays = 0;
    $totalLeaveDays = 0;
    $totalFieldTrips = 0;
    $totalLeaveTrips = 0;
    $totalCredits = 0;
    $totalDebits = 0;

    while ($row = $records->fetch_assoc()) {
        $startDate = strtotime($row['tanggal']);
        $endDate = strtotime($row['tanggal_selesai']);
        $days = ($endDate - $startDate) / 86400 + 1;

        if (strtolower($row['jenis']) == 'lapangan') {
            $totalFieldDays += $days;
            $totalFieldTrips++;
            $totalCredits += $row['kredit'];
        } elseif (strtolower($row['jenis']) == 'cuti') {
            $totalLeaveDays += $row['debit'];
            $totalLeaveTrips++;
            $totalDebits += $row['debit'];
        }
    }

    // Get year-to-date stats
    $ytdQuery = $conn->prepare("
        SELECT tanggal, tanggal_selesai, jenis, debit, kredit
        FROM cuti
        WHERE user_id = ?
        AND status = 'approved'
        AND YEAR(tanggal) = ?
        ORDER BY tanggal DESC
    ");
    $ytdQuery->bind_param("ii", $userId, $year);
    $ytdQuery->execute();
    $ytdRecords = $ytdQuery->get_result();

    $ytdFieldDays = 0;
    $ytdLeaveDays = 0;
    $ytdFieldTrips = 0;
    $ytdLeaveTrips = 0;

    while ($row = $ytdRecords->fetch_assoc()) {
        $startDate = strtotime($row['tanggal']);
        $endDate = strtotime($row['tanggal_selesai']);
        $days = ($endDate - $startDate) / 86400 + 1;

        if (strtolower($row['jenis']) == 'lapangan') {
            $ytdFieldDays += $days;
            $ytdFieldTrips++;
        } elseif (strtolower($row['jenis']) == 'cuti') {
            $ytdLeaveDays += $row['debit'];
            $ytdLeaveTrips++;
        }
    }

    // Calculate performance score (0-100)
    $workingDays = $totalFieldDays + $totalLeaveDays;
    $fieldRatio = $workingDays > 0 ? ($totalFieldDays / $workingDays) * 100 : 0;

    // Activity score (more field work = higher score)
    $activityScore = min($totalFieldTrips * 10, 40); // Max 40 points

    // Field ratio score (higher field ratio = higher score)
    $fieldScore = $fieldRatio * 0.4; // Max 40 points

    // Attendance score (less leave = higher score, base 20)
    $attendanceScore = max(0, 20 - $totalLeaveDays * 2);

    $performanceScore = round($activityScore + $fieldScore + $attendanceScore, 1);
    $performanceScore = min(100, max(0, $performanceScore));

    // Determine performance grade
    if ($performanceScore >= 90) {
        $grade = 'A+';
        $gradeColor = 'emerald';
    } elseif ($performanceScore >= 80) {
        $grade = 'A';
        $gradeColor = 'emerald';
    } elseif ($performanceScore >= 70) {
        $grade = 'B';
        $gradeColor = 'blue';
    } elseif ($performanceScore >= 60) {
        $grade = 'C';
        $gradeColor = 'yellow';
    } elseif ($performanceScore >= 50) {
        $grade = 'D';
        $gradeColor = 'orange';
    } else {
        $grade = 'E';
        $gradeColor = 'red';
    }

    $performanceData[] = [
        'id' => $userId,
        'name' => $member['name'],
        'month' => [
            'field_days' => $totalFieldDays,
            'leave_days' => $totalLeaveDays,
            'field_trips' => $totalFieldTrips,
            'leave_trips' => $totalLeaveTrips,
            'credits' => $totalCredits,
            'debits' => $totalDebits,
            'field_ratio' => round($fieldRatio, 1)
        ],
        'year' => [
            'field_days' => $ytdFieldDays,
            'leave_days' => $ytdLeaveDays,
            'field_trips' => $ytdFieldTrips,
            'leave_trips' => $ytdLeaveTrips
        ],
        'performance' => [
            'score' => $performanceScore,
            'grade' => $grade,
            'grade_color' => $gradeColor
        ]
    ];
}

// Sort by performance score descending
usort($performanceData, function($a, $b) {
    return $b['performance']['score'] <=> $a['performance']['score'];
});

echo json_encode([
    "status" => "success",
    "data" => $performanceData,
    "period" => [
        "year" => $year,
        "month" => $month
    ]
]);
