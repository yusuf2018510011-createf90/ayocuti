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

// Get current year and month
$year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
$month = isset($_GET['month']) ? intval($_GET['month']) : date('n');

// Get holidays from JSON cache
$holidayFile = __DIR__ . '/../ajax/holiday_cache.json';
$allHolidayData = [];
if (file_exists($holidayFile)) {
    $allHolidayData = json_decode(file_get_contents($holidayFile), true);
}

// Filter holidays for selected year only
$holidayData = [];
foreach ($allHolidayData as $date => $name) {
    if (strpos($date, $year) === 0) { // Only holidays in selected year
        $holidayData[$date] = $name;
    }
}

// Group holidays by month
$monthlyHolidays = [];
foreach ($holidayData as $date => $name) {
    $dateObj = DateTime::createFromFormat('Y-m-d', $date);
    if ($dateObj) {
        $monthKey = $dateObj->format('Y-m');
        if (!isset($monthlyHolidays[$monthKey])) {
            $monthlyHolidays[$monthKey] = [];
        }
        $monthlyHolidays[$monthKey][] = [
            'date' => $date,
            'name' => $name,
            'day' => $dateObj->format('d'),
            'dayName' => $dateObj->format('l'),
            'timestamp' => $dateObj->getTimestamp()
        ];
    }
}

// Sort each month's holidays by date
foreach ($monthlyHolidays as &$holidays) {
    usort($holidays, function($a, $b) {
        return $a['timestamp'] - $b['timestamp'];
    });
}

// Calculate stats for selected year
$totalHolidays = count($holidayData);
$currentMonthKey = $year . '-' . str_pad($month, 2, '0', STR_PAD_LEFT);
$currentMonthHolidays = isset($monthlyHolidays[$currentMonthKey]) ? count($monthlyHolidays[$currentMonthKey]) : 0;

// Get next holiday from selected year
$today = date('Y-m-d');
$nextHoliday = null;
foreach ($holidayData as $date => $name) {
    if ($date >= $today) {
        $nextHoliday = ['date' => $date, 'name' => $name];
        break;
    }
}
?>

<div class="animate-fade-in-up">
    <!-- Header -->
    <div class="glass-panel rounded-4 p-4 mb-4">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div>
                <h2 class="text-white fw-bold mb-1 d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary" style="font-size: 28px;">calendar_month</span>
                    Kalender Libur Nasional
                </h2>
                <p class="text-white-50 mb-0">
                    <span class="material-symbols-outlined fs-6 align-middle">schedule</span>
                    <?php echo $year; ?> • Total <?php echo $totalHolidays; ?> hari libur
                </p>
            </div>
            <div class="d-flex gap-2">
                <a href="?page=kalender&year=<?php echo $year - 1; ?>" class="btn btn-outline-primary">
                    <span class="material-symbols-outlined align-middle">chevron_left</span>
                    <?php echo $year - 1; ?>
                </a>
                <a href="?page=kalender" class="btn btn-primary">
                    <?php echo date('Y'); ?>
                </a>
                <a href="?page=kalender&year=<?php echo $year + 1; ?>" class="btn btn-outline-primary">
                    <?php echo $year + 1; ?>
                    <span class="material-symbols-outlined align-middle">chevron_right</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-lg-4 col-md-6">
            <div class="glass-panel p-3 h-100" style="border-left: 4px solid #ef4444;">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-white-50 mb-1 small text-uppercase">Total Libur</p>
                        <h3 class="text-danger fw-bold mb-0"><?php echo $totalHolidays; ?></h3>
                    </div>
                    <div class="bg-danger/20 p-3 rounded-3">
                        <span class="material-symbols-outlined text-danger fs-3">celebration</span>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4 col-md-6">
            <div class="glass-panel p-3 h-100" style="border-left: 4px solid #595cf3;">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-white-50 mb-1 small text-uppercase">Bulan Ini</p>
                        <h3 class="text-primary fw-bold mb-0"><?php echo $currentMonthHolidays; ?></h3>
                    </div>
                    <div class="bg-primary/20 p-3 rounded-3">
                        <span class="material-symbols-outlined text-primary fs-3">calendar_today</span>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4 col-md-6">
            <div class="glass-panel p-3 h-100" style="border-left: 4px solid #10b981;">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-white-50 mb-1 small text-uppercase">Libur Berikutnya</p>
                        <h5 class="text-success fw-bold mb-0">
                            <?php if ($nextHoliday): ?>
                                <?php echo date('d M', strtotime($nextHoliday['date'])); ?>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </h5>
                    </div>
                    <div class="bg-success/20 p-3 rounded-3">
                        <span class="material-symbols-outlined text-success fs-3">arrow_forward</span>
                    </div>
                </div>
                <?php if ($nextHoliday): ?>
                <small class="text-white-50" style="font-size: 11px;"><?php echo $nextHoliday['name']; ?></small>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Main Content Grid -->
    <div class="row g-3">
        <!-- Left: Interactive Calendar -->
        <div class="col-lg-8">
            <div class="glass-panel rounded-4 p-3 p-md-4">
                <h5 class="text-white fw-bold mb-3 d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">event</span>
                    <span class="d-none d-sm-inline">Kalender Interaktif</span>
                    <span class="d-inline d-sm-none">Kalender</span>
                </h5>
                <div id="holidayCalendar" class="calendar-container"></div>
            </div>
        </div>

        <!-- Right: Holiday List -->
        <div class="col-lg-4">
            <div class="glass-panel rounded-4 p-3 p-md-4">
                <h5 class="text-white fw-bold mb-3 d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">list</span>
                    <span class="d-none d-md-inline">Daftar Libur <?php echo $year; ?></span>
                    <span class="d-inline d-md-none">Libur <?php echo $year; ?></span>
                </h5>

                <div class="mb-3">
                    <input type="text" id="searchHoliday" class="form-control form-control-custom"
                           placeholder="🔍 Cari libur..." onkeyup="searchHoliday()">
                </div>

                <div id="holidayList" class="holiday-list-container">
                    <?php 
                    $monthNames = [
                        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                    ];
                    
                    for ($m = 1; $m <= 12; $m++):
                        $monthKey = $year . '-' . str_pad($m, 2, '0', STR_PAD_LEFT);
                        $holidays = $monthlyHolidays[$monthKey] ?? [];
                    ?>
                    <div class="holiday-month mb-3" data-month="<?php echo strtolower($monthNames[$m]); ?>">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="badge badge-primary badge-glow px-3 py-2">
                                <?php echo $monthNames[$m]; ?>
                            </span>
                            <span class="badge" style="background: rgba(255,255,255,0.1); font-size: 11px;">
                                <?php echo count($holidays); ?> libur
                            </span>
                        </div>
                        
                        <?php if (count($holidays) > 0): ?>
                        <div class="space-y-2">
                            <?php foreach ($holidays as $holiday): ?>
                            <div class="holiday-item p-2 rounded-3 d-flex align-items-start gap-2" 
                                 style="background: rgba(239,68,68,0.1); border-left: 3px solid #ef4444;"
                                 data-name="<?php echo strtolower($holiday['name']); ?>">
                                <span class="material-symbols-outlined text-danger fs-5">festival</span>
                                <div class="flex-grow-1">
                                    <p class="text-white fw-medium mb-0" style="font-size: 14px;">
                                        <?php echo htmlspecialchars($holiday['name']); ?>
                                    </p>
                                    <small class="text-white-50" style="font-size: 12px;">
                                        <span class="material-symbols-outlined fs-6 align-middle">calendar_month</span>
                                        <?php echo $holiday['day'] . ' ' . $monthNames[$m] . ' ' . $year; ?>
                                        • <?php echo $holiday['dayName']; ?>
                                    </small>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php else: ?>
                        <p class="text-white-50 text-center py-2" style="font-size: 12px;">
                            <span class="material-symbols-outlined d-block mb-1">event_busy</span>
                            Tidak ada libur
                        </p>
                        <?php endif; ?>
                    </div>
                    <?php endfor; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- FullCalendar -->
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.css" rel="stylesheet" onerror="this.onerror=null; this.href='https://unpkg.com/fullcalendar@6.1.8/index.global.min.css';">
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>

<script>
let calendarInstance = null;
let holidayData = <?php echo json_encode($holidayData); ?>;

document.addEventListener('DOMContentLoaded', function() {
    initHolidayCalendar();
});

function initHolidayCalendar() {
    const calendarEl = document.getElementById('holidayCalendar');
    if (!calendarEl) return;

    let holidayEvents = [];
    for (const date in holidayData) {
        holidayEvents.push({
            title: holidayData[date],
            start: date,
            color: '#dc2626',
            backgroundColor: '#dc2626',
            borderColor: '#dc2626',
            textColor: '#ffffff',
            classNames: ['fc-event-holiday']
        });
    }

    // Add today marker
    const today = new Date().toISOString().split('T')[0];
    holidayEvents.push({
        title: '●',
        start: today,
        color: '#595cf3',
        backgroundColor: '#595cf3',
        borderColor: '#595cf3',
        textColor: '#ffffff',
        classNames: ['fc-event-today-marker']
    });

    // Responsive height based on screen size
    const isMobile = window.innerWidth <= 576;
    const isTablet = window.innerWidth <= 991;
    
    calendarInstance = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        headerToolbar: {
            left: 'prev,next',
            center: 'title',
            right: 'today,listMonth'
        },
        events: holidayEvents,
        height: 'auto',
        contentHeight: isMobile ? 300 : (isTablet ? 350 : 400),
        aspectRatio: isMobile ? 0.8 : 1.35,
        locale: 'id',
        firstDay: 1,
        dayMaxEvents: isMobile ? 2 : 3,
        fixedWeekCount: false,
        showNonCurrentDates: !isMobile,
        titleFormat: { year: 'numeric', month: 'long' },
        eventClick: function(info) {
            if (info.event.title !== '●') {
                const date = info.event.start.toLocaleDateString('id-ID', {
                    weekday: 'long',
                    year: 'numeric',
                    month: 'long',
                    day: 'numeric'
                });
                alert('🎉 ' + info.event.title + '\n📅 ' + date);
            }
        },
        eventDidMount: function(info) {
            info.el.setAttribute('title', info.event.title);
        },
        eventTimeFormat: {
            hour: '2-digit',
            minute: '2-digit',
            meridiem: false
        }
    });

    calendarInstance.render();
    
    // Re-render on resize for responsive adjustments
    let resizeTimer;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function() {
            const newIsMobile = window.innerWidth <= 576;
            const newIsTablet = window.innerWidth <= 991;

            calendarInstance.setOption('contentHeight', newIsMobile ? 350 : (newIsTablet ? 400 : 450));
            calendarInstance.setOption('aspectRatio', newIsMobile ? 1.0 : 1.35);
            calendarInstance.setOption('dayMaxEvents', newIsMobile ? 3 : 4);
            calendarInstance.setOption('showNonCurrentDates', !newIsMobile);
        }, 250);
    });
}

// Search holiday
function searchHoliday() {
    const search = document.getElementById('searchHoliday').value.toLowerCase();
    const months = document.querySelectorAll('.holiday-month');
    
    months.forEach(month => {
        const monthName = month.getAttribute('data-month');
        const items = month.querySelectorAll('.holiday-item');
        let hasVisible = false;
        
        items.forEach(item => {
            const name = item.getAttribute('data-name');
            if (name.includes(search) || monthName.includes(search)) {
                item.style.display = 'flex';
                hasVisible = true;
            } else {
                item.style.display = 'none';
            }
        });
        
        if (hasVisible || search === '') {
            month.style.display = 'block';
        } else {
            month.style.display = 'none';
        }
    });
}
</script>

<style>
.space-y-2 > * + * { margin-top: 0.5rem; }

/* Calendar Container */
.calendar-container {
    width: 100%;
    overflow: hidden;
}

#holidayCalendar .fc {
    background: transparent;
    color: white;
    font-size: 14px;
}

#holidayCalendar .fc-theme-standard td,
#holidayCalendar .fc-theme-standard th {
    border-color: rgba(255, 255, 255, 0.1);
}

#holidayCalendar .fc-col-header-cell {
    background: rgba(255, 255, 255, 0.05);
    padding: 10px 0;
    color: rgba(255, 255, 255, 0.7);
    font-weight: 600;
    font-size: 13px;
}

#holidayCalendar .fc-daygrid-day {
    background: rgba(255, 255, 255, 0.02);
}

#holidayCalendar .fc-daygrid-day-number {
    color: rgba(255, 255, 255, 0.7);
    padding: 8px;
    font-size: 14px;
    font-weight: 500;
}

#holidayCalendar .fc-day-today {
    background: rgba(89, 92, 243, 0.15) !important;
}

/* Force white text on holiday events */
#holidayCalendar .fc-event.fc-event-holiday {
    background-color: #dc2626 !important;
    border-color: #dc2626 !important;
    color: #ffffff !important;
}

#holidayCalendar .fc-event.fc-event-holiday .fc-event-title {
    color: #ffffff !important;
    font-weight: 600;
    text-shadow: 0 1px 2px rgba(0,0,0,0.4);
}

#holidayCalendar .fc-event.fc-event-holiday:hover {
    background-color: #ef4444 !important;
    border-color: #ef4444 !important;
}

/* Today marker styling */
#holidayCalendar .fc-event.fc-event-today-marker {
    background-color: #595cf3 !important;
    border-color: #595cf3 !important;
    color: #ffffff !important;
}

#holidayCalendar .fc-event.fc-event-today-marker .fc-event-title {
    color: #ffffff !important;
    font-size: 16px !important;
}

#holidayCalendar .fc-button-primary {
    background: transparent !important;
    border-color: rgba(255, 255, 255, 0.2) !important;
    color: rgba(255, 255, 255, 0.7) !important;
    font-size: 14px;
}

#holidayCalendar .fc-button-primary:hover {
    background: rgba(255, 255, 255, 0.1) !important;
    border-color: rgba(255, 255, 255, 0.3) !important;
}

#holidayCalendar .fc-toolbar-title {
    color: white !important;
    font-size: 16px !important;
    font-weight: 600;
}

#holidayCalendar .fc-event {
    border: none;
    cursor: pointer;
    font-size: 12px;
    padding: 2px 4px;
    color: #ffffff !important;
}

/* Ensure event title is always white */
#holidayCalendar .fc-event-title {
    color: #ffffff !important;
    font-weight: 600;
    text-shadow: 0 1px 2px rgba(0,0,0,0.3);
}

#holidayCalendar .fc-list-event {
    background: rgba(239, 68, 68, 0.2) !important;
    border: none !important;
}

#holidayCalendar .fc-list-event-title {
    color: #ffffff !important;
}

#holidayCalendar .fc-toolbar {
    margin-bottom: 1rem !important;
}

/* Holiday List Container - Responsive Height */
.holiday-list-container {
    max-height: 500px;
    overflow-y: auto;
    scrollbar-width: thin;
}

.holiday-list-container::-webkit-scrollbar {
    width: 6px;
}

.holiday-list-container::-webkit-scrollbar-track {
    background: rgba(255, 255, 255, 0.05);
    border-radius: 3px;
}

.holiday-list-container::-webkit-scrollbar-thumb {
    background: rgba(239, 68, 68, 0.5);
    border-radius: 3px;
}

.holiday-list-container::-webkit-scrollbar-thumb:hover {
    background: rgba(239, 68, 68, 0.7);
}

/* ============================================
   MOBILE RESPONSIVE CALENDAR OPTIMIZATION
   ============================================ */

/* Mobile Small (≤576px) */
@media (max-width: 576px) {
    #holidayCalendar .fc {
        font-size: 12px;
    }
    
    #holidayCalendar .fc-toolbar {
        flex-direction: column;
        gap: 8px;
    }
    
    #holidayCalendar .fc-toolbar-title {
        font-size: 14px !important;
    }
    
    #holidayCalendar .fc-button {
        padding: 4px 8px !important;
        font-size: 12px !important;
    }
    
    #holidayCalendar .fc-col-header-cell {
        font-size: 11px;
        padding: 6px 0;
    }
    
    #holidayCalendar .fc-daygrid-day-number {
        font-size: 12px;
        padding: 4px;
    }
    
    #holidayCalendar .fc-daygrid-day {
        min-height: 80px;
    }

    #holidayCalendar .fc-event {
        font-size: 10px;
        padding: 1px 3px;
    }

    /* List view optimization for mobile */
    #holidayCalendar .fc-list-day-cushion {
        padding: 8px !important;
    }

    #holidayCalendar .fc-list-event-time {
        font-size: 11px;
    }

    #holidayCalendar .fc-list-event-title {
        font-size: 12px;
    }

    /* Calendar container height - make it more square */
    .calendar-container {
        min-height: 350px;
    }
    
    /* Holiday list height */
    .holiday-list-container {
        max-height: 350px;
    }
    
    /* Stats cards - stack vertically */
    .row.g-3.mb-4 {
        --bs-gutter-y: 0.75rem;
    }
    
    /* Smaller padding */
    .glass-panel.p-4 {
        padding: 1rem !important;
    }
    
    /* Title truncation */
    h5 .d-inline {
        max-width: 150px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
}

/* Tablet (577-991px) */
@media (min-width: 577px) and (max-width: 991.98px) {
    #holidayCalendar .fc {
        font-size: 13px;
    }
    
    #holidayCalendar .fc-toolbar-title {
        font-size: 15px !important;
    }
    
    #holidayCalendar .fc-col-header-cell {
        font-size: 12px;
    }
    
    #holidayCalendar .fc-daygrid-day-number {
        font-size: 13px;
    }
    
    #holidayCalendar .fc-daygrid-day {
        min-height: 80px;
    }
    
    /* Calendar container height */
    .calendar-container {
        min-height: 350px;
    }
    
    /* Holiday list height */
    .holiday-list-container {
        max-height: 450px;
    }
}

/* Desktop (>991px) */
@media (min-width: 992px) {
    .calendar-container {
        min-height: 400px;
    }
    
    .holiday-list-container {
        max-height: 500px;
    }
}

/* Landscape mobile */
@media (max-height: 500px) and (orientation: landscape) {
    .calendar-container {
        min-height: 250px;
    }
    
    .holiday-list-container {
        max-height: 280px;
    }
    
    #holidayCalendar .fc-toolbar {
        margin-bottom: 0.5rem !important;
    }
}
</style>
