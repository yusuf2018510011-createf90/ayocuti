<?php
// ajax/holiday.php
header('Content-Type: application/json');

$icsUrl = 'https://calendar.google.com/calendar/ical/id.indonesian%23holiday@group.v.calendar.google.com/public/basic.ics';
$cacheFile = __DIR__ . '/holiday_cache.json';
$cacheExpiry = 86400; // 24 jam

function parseICS($content) {
    $holidays = [];
    $lines = explode("\n", $content);
    $inEvent = false;
    $summary = '';
    $dtstart = '';
    
    foreach ($lines as $line) {
        $line = trim($line);
        
        if ($line === 'BEGIN:VEVENT') {
            $inEvent = true;
            $summary = '';
            $dtstart = '';
            continue;
        }
        
        if ($line === 'END:VEVENT') {
            $inEvent = false;
            if (!empty($dtstart) && !empty($summary)) {
                if (strlen($dtstart) == 8) {
                    $date = substr($dtstart, 0, 4) . '-' . substr($dtstart, 4, 2) . '-' . substr($dtstart, 6, 2);
                    $holidays[$date] = $summary;
                }
            }
            continue;
        }
        
        if ($inEvent) {
            if (stripos($line, 'SUMMARY:') === 0) {
                $summary = trim(substr($line, 8));
                $summary = quoted_printable_decode($summary);
            }
            
            if (stripos($line, 'DTSTART') === 0) {
                if (preg_match('/DTSTART[^:]*:(\d{8})/', $line, $matches)) {
                    $dtstart = $matches[1];
                }
            }
        }
    }
    
    return $holidays;
}

$holidays = [];

// Gunakan cache untuk performa
if (file_exists($cacheFile) && (time() - filemtime($cacheFile) < $cacheExpiry)) {
    $holidays = json_decode(file_get_contents($cacheFile), true);
} else {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $icsUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $icsContent = curl_exec($ch);
    curl_close($ch);
    
    if ($icsContent) {
        $holidays = parseICS($icsContent);
        file_put_contents($cacheFile, json_encode($holidays, JSON_UNESCAPED_UNICODE));
    }
}

// Fallback jika kosong
if (empty($holidays)) {
    $holidays = [
        '2026-03-20' => 'Cuti Bersama Idul Fitri 1447 H',
        '2026-03-21' => 'Hari Raya Idul Fitri 1447 H',
        '2026-03-22' => 'Hari Raya Idul Fitri 1447 H',
        '2026-03-23' => 'Cuti Bersama Idul Fitri 1447 H',
        '2026-08-17' => 'Hari Kemerdekaan RI',
        '2026-12-25' => 'Hari Raya Natal',
    ];
    file_put_contents($cacheFile, json_encode($holidays, JSON_UNESCAPED_UNICODE));
}

echo json_encode($holidays, JSON_UNESCAPED_UNICODE);
?>