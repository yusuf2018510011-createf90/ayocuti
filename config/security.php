<?php
/**
 * Security Configuration
 * Central security settings for the application
 */

// Prevent direct access
if (!defined('APP_NAME')) {
    define('APP_NAME', 'cutiku');
}

// ============================================
// SECURITY SETTINGS
// ============================================

// Session security
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', isset($_SERVER['HTTPS']) ? 1 : 0);
ini_set('session.use_strict_mode', 1);
ini_set('session.use_only_cookies', 1);

// Set session name
session_name('AYOCUTI_SESSION');

// Error handling - log errors, don't display
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/error.log');
error_reporting(E_ALL);

// Timezone
date_default_timezone_set('Asia/Jakarta');

// ============================================
// SECURITY HEADERS
// ============================================

// Prevent clickjacking
header('X-Frame-Options: SAMEORIGIN');

// XSS Protection
header('X-XSS-Protection: 1; mode=block');

// Prevent MIME type sniffing
header('X-Content-Type-Options: nosniff');

// Referrer Policy
header('Referrer-Policy: strict-origin-when-cross-origin');

// Content Security Policy (adjust as needed)
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data: https:; connect-src 'self';");

// ============================================
// INPUT VALIDATION HELPERS
// ============================================

/**
 * Validate and sanitize integer input
 */
function filterInt($input, $default = 0, $min = null, $max = null) {
    $filtered = filter_var($input, FILTER_VALIDATE_INT);
    if ($filtered === false) {
        return $default;
    }
    if ($min !== null && $filtered < $min) {
        return $min;
    }
    if ($max !== null && $filtered > $max) {
        return $max;
    }
    return $filtered;
}

/**
 * Validate and sanitize string input
 */
function filterString($input, $default = '', $maxLength = 255) {
    if (!is_string($input)) {
        return $default;
    }
    $filtered = trim($input);
    $filtered = stripslashes($filtered);
    $filtered = htmlspecialchars($filtered, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return substr($filtered, 0, $maxLength);
}

/**
 * Validate email
 */
function filterEmail($input, $default = '') {
    $filtered = filter_var($input, FILTER_VALIDATE_EMAIL);
    return $filtered === false ? $default : $filtered;
}

/**
 * Validate URL
 */
function filterUrl($input, $default = '') {
    $filtered = filter_var($input, FILTER_VALIDATE_URL);
    return $filtered === false ? $default : $filtered;
}

/**
 * Generate CSRF token
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verifyCSRFToken($token) {
    if (!isset($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Require CSRF token for POST requests
 */
function requireCSRF() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
            http_response_code(403);
            die("CSRF validation failed");
        }
    }
}

// ============================================
// FILE UPLOAD HELPERS
// ============================================

/**
 * Validate file upload
 */
function validateFileUpload($file, $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'], $maxSize = 2097152) {
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['valid' => false, 'message' => 'No file uploaded'];
    }
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['valid' => false, 'message' => 'Upload error: ' . $file['error']];
    }
    
    if (!in_array($file['type'], $allowedTypes)) {
        return ['valid' => false, 'message' => 'Invalid file type'];
    }
    
    if ($file['size'] > $maxSize) {
        return ['valid' => false, 'message' => 'File too large'];
    }
    
    return ['valid' => true, 'message' => 'OK'];
}

/**
 * Generate safe filename
 */
function generateSafeFilename($originalName) {
    $extension = pathinfo($originalName, PATHINFO_EXTENSION);
    $safeExtension = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $extension));
    return time() . '_' . bin2hex(random_bytes(16)) . '.' . $safeExtension;
}

/**
 * Get safe upload path
 */
function getSafeUploadPath($baseDir, $filename) {
    $baseDir = realpath($baseDir);
    if (!$baseDir) {
        return false;
    }
    
    $filePath = realpath($baseDir . DIRECTORY_SEPARATOR . basename($filename));
    
    // Ensure file is within base directory
    if ($filePath && strpos($filePath, $baseDir) === 0) {
        return $filePath;
    }
    
    return false;
}

// ============================================
// DATABASE HELPERS
// ============================================

/**
 * Escape output for HTML
 */
function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Safe database query wrapper
 */
function safeQuery($conn, $sql, $types = '', $params = []) {
    if (empty($params)) {
        return $conn->query($sql);
    }
    
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return false;
    }
    
    if (!empty($types)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    return $stmt;
}
