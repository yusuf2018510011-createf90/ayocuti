<?php
/**
 * Application Functions
 * Fixed: Timezone settings, dynamic holiday loading
 */

// Set default timezone
date_default_timezone_set('Asia/Jakarta');

/**
 * Get holiday data from cache
 */
function getHolidays() {
    $holidayFile = __DIR__ . '/../ajax/holiday_cache.json';
    $holidays = [];
    
    if (file_exists($holidayFile)) {
        $holidays = json_decode(file_get_contents($holidayFile), true);
    }
    
    // Fallback if empty
    if (empty($holidays)) {
        $holidays = [
            '2026-03-20' => 'Cuti Bersama Idul Fitri 1447 H',
            '2026-03-21' => 'Hari Raya Idul Fitri 1447 H',
            '2026-03-22' => 'Hari Raya Idul Fitri 1447 H',
            '2026-03-23' => 'Cuti Bersama Idul Fitri 1447 H',
            '2026-08-17' => 'Hari Kemerdekaan RI',
            '2026-12-25' => 'Hari Raya Natal',
        ];
    }
    
    return $holidays;
}

/**
 * Get day information (weekday, weekend, or holiday)
 * @param string $date Date in Y-m-d format
 * @return array Day info with category, color, rate, and label
 */
function getDayInfo($date) {
    $dayName = date('l', strtotime($date));
    $dayOfWeek = date('N', strtotime($date)); // 1 (Mon) to 7 (Sun)
    
    // Get holidays from cache
    $holidays = getHolidays();

    if (array_key_exists($date, $holidays)) {
        return [
            'cat' => 'Holiday', 
            'color' => 'rose-500', 
            'rate' => 500000, 
            'label' => $holidays[$date]
        ];
    } elseif ($dayOfWeek >= 6) {
        return [
            'cat' => 'Weekend', 
            'color' => 'amber-500', 
            'rate' => 350000, 
            'label' => $dayName
        ];
    } else {
        return [
            'cat' => 'Weekday', 
            'color' => 'slate-400', 
            'rate' => 200000, 
            'label' => $dayName
        ];
    }
}

/**
 * Format currency to IDR
 * @param int $amount Amount in rupiah
 * @return string Formatted currency
 */
function formatIDR($amount) {
    return "Rp " . number_format($amount, 0, ',', '.');
}

/**
 * Sanitize input data
 * @param string $data Input data
 * @return string Sanitized data
 */
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return $data;
}

/**
 * Validate email format
 * @param string $email Email address
 * @return bool True if valid
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Generate CSRF token
 * @return string Random token
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 * @param string $token Token to verify
 * @return bool True if valid
 */
function verifyCSRFToken($token) {
    if (!isset($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Check if user is authenticated
 * @return bool True if logged in
 */
function isAuthenticated() {
    return isset($_SESSION['user']) && isset($_SESSION['user']['id']);
}

/**
 * Check if user has role
 * @param string|array $roles Required role(s)
 * @return bool True if has role
 */
function hasRole($roles) {
    if (!isAuthenticated()) {
        return false;
    }
    
    $userRole = $_SESSION['user']['role'];
    
    if (is_array($roles)) {
        return in_array($userRole, $roles);
    }
    
    return $userRole === $roles;
}

/**
 * Redirect to login if not authenticated
 */
function requireAuth() {
    if (!isAuthenticated()) {
        header("Location: login.php");
        exit;
    }
}

/**
 * Redirect if doesn't have role
 * @param string|array $roles Required role(s)
 */
function requireRole($roles) {
    if (!hasRole($roles)) {
        http_response_code(403);
        die("Access denied");
    }
}

/**
 * Calculate working days between two dates
 * @param string $startDate Start date (Y-m-d)
 * @param string $endDate End date (Y-m-d)
 * @return int Number of working days
 */
function calculateWorkingDays($startDate, $endDate) {
    $start = strtotime($startDate);
    $end = strtotime($endDate);
    $workingDays = 0;
    
    $holidays = getHolidays();
    
    for ($d = $start; $d <= $end; $d += 86400) {
        $day = date('w', $d);
        $date = date('Y-m-d', $d);
        
        // Skip weekend (0 = Sunday, 6 = Saturday)
        if ($day == 0 || $day == 6) {
            continue;
        }
        
        // Skip holiday
        if (isset($holidays[$date])) {
            continue;
        }
        
        $workingDays++;
    }
    
    return $workingDays;
}

/**
 * Format last activity time
 * @param string $lastActivity DateTime string
 * @return string Formatted time ago
 */
function formatLastActivity($lastActivity) {
    if (!$lastActivity) {
        return 'Tidak pernah';
    }
    
    try {
        $last = new DateTime($lastActivity);
        $now = new DateTime();
        $diff = $now->diff($last);
        
        if ($diff->i == 0 && $diff->h == 0 && $diff->d == 0) {
            return $diff->s . ' detik yang lalu';
        } elseif ($diff->h == 0 && $diff->d == 0) {
            return $diff->i . ' menit yang lalu';
        } elseif ($diff->d == 0) {
            return $diff->h . ' jam yang lalu';
        } elseif ($diff->d < 7) {
            return $diff->d . ' hari yang lalu';
        } else {
            return $last->format('d M Y');
        }
    } catch (Exception $e) {
        return 'Tidak pernah';
    }
}
