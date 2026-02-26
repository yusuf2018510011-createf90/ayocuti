<?php
/**
 * Supabase Storage Helper Functions
 * For profile photo and file uploads
 * Fallback to local storage if Supabase is not configured
 */

// Supabase Storage Configuration
define('SUPABASE_URL', 'https://niifycyypvhaossecvdk.supabase.co');
// TODO: Replace with your actual Supabase Anon Key from Dashboard
define('SUPABASE_ANON_KEY', 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6Im5paWZjeXlwdmhhb3NzZWN2ZGsiLCJyb2xlIjoiYW5vbiIsImlhdCI6MTczNzQzNjQ1MywiZXhwIjoyMDUzMDEyNDUzfQ.LjZ5dDQJNzY4MTYzNjQ1MywiZXhwIjoyMDUzMDEyNDUzfQ');
define('SUPABASE_BUCKET', 'profile-photos');
define('STORAGE_BUCKET', 'profile-photos');

// Local upload directory (fallback)
define('LOCAL_UPLOAD_DIR', __DIR__ . '/../uploads/profile/');

/**
 * Upload file to Supabase Storage (with local fallback)
 * 
 * @param array $file $_FILES array element
 * @return array ['success' => bool, 'url' => string|null, 'error' => string|null]
 */
function uploadToSupabase($file) {
    // Validate file
    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return [
            'success' => false,
            'url' => null,
            'error' => 'File tidak valid'
        ];
    }

    // Check file size (max 2MB)
    $maxSize = 2 * 1024 * 1024; // 2MB
    if ($file['size'] > $maxSize) {
        return [
            'success' => false,
            'url' => null,
            'error' => 'Ukuran file terlalu besar (max 2MB)'
        ];
    }

    // Check file type
    $allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mimeType, $allowedTypes)) {
        return [
            'success' => false,
            'url' => null,
            'error' => 'Tipe file tidak diizinkan (hanya JPG, PNG, WEBP, GIF)'
        ];
    }

    // Try Supabase upload first
    $supabaseResult = uploadToSupabaseRemote($file);
    
    // If Supabase fails, fallback to local
    if (!$supabaseResult['success']) {
        error_log("⚠️ Supabase upload failed, falling back to local: " . $supabaseResult['error']);
        return uploadToLocal($file, $mimeType);
    }
    
    return $supabaseResult;
}

/**
 * Upload to Supabase remote storage
 */
function uploadToSupabaseRemote($file) {
    // Get MIME type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '_' . time() . '.' . $extension;
    $filePath = SUPABASE_BUCKET . '/' . $filename;

    // Read file content
    $fileContent = file_get_contents($file['tmp_name']);
    if ($fileContent === false) {
        return [
            'success' => false,
            'url' => null,
            'error' => 'Gagal membaca file'
        ];
    }

    // Upload to Supabase
    $url = SUPABASE_URL . '/storage/v1/object/' . $filePath;

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_PUT, true);
    curl_setopt($ch, CURLOPT_INFILE, fopen($file['tmp_name'], 'r'));
    curl_setopt($ch, CURLOPT_INFILESIZE, $file['size']);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . SUPABASE_ANON_KEY,
        'Content-Type: ' . $mimeType,
        'x-upsert: true'
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($httpCode >= 200 && $httpCode < 300) {
        $publicUrl = SUPABASE_URL . '/storage/v1/object/public/' . $filePath;
        return [
            'success' => true,
            'url' => $publicUrl,
            'error' => null
        ];
    } else {
        return [
            'success' => false,
            'url' => null,
            'error' => 'Gagal upload ke Supabase: ' . ($error ?: 'HTTP ' . $httpCode)
        ];
    }
}

/**
 * Upload to local storage (fallback)
 */
function uploadToLocal($file, $mimeType) {
    // Ensure upload directory exists
    if (!is_dir(LOCAL_UPLOAD_DIR)) {
        mkdir(LOCAL_UPLOAD_DIR, 0755, true);
    }

    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '_' . time() . '.' . $extension;
    $filePath = LOCAL_UPLOAD_DIR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $filePath)) {
        return [
            'success' => false,
            'url' => null,
            'error' => 'Gagal menyimpan file lokal'
        ];
    }

    // Return relative URL
    $publicUrl = 'uploads/profile/' . $filename;
    return [
        'success' => true,
        'url' => $publicUrl,
        'error' => null
    ];
}

/**
 * Delete file from Supabase Storage or local storage
 * 
 * @param string $fileUrl File URL or path
 * @return bool Success status
 */
function deleteFromSupabase($fileUrl) {
    // Check if it's a Supabase URL
    $basePath = SUPABASE_URL . '/storage/v1/object/public/' . SUPABASE_BUCKET . '/';
    
    if (strpos($fileUrl, $basePath) === 0) {
        // Delete from Supabase
        $filename = str_replace($basePath, '', $fileUrl);
        $deleteUrl = SUPABASE_URL . '/storage/v1/object/' . SUPABASE_BUCKET . '/' . $filename;

        $ch = curl_init($deleteUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . SUPABASE_ANON_KEY
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return ($httpCode >= 200 && $httpCode < 300);
    }
    
    // Check if it's a local file path
    if (strpos($fileUrl, 'uploads/profile/') === 0) {
        $localPath = __DIR__ . '/../' . $fileUrl;
        if (file_exists($localPath)) {
            return unlink($localPath);
        }
    }
    
    return false;
}

/**
 * Get file URL from Supabase Storage
 * 
 * @param string $filename Filename in bucket
 * @return string Public URL
 */
function getSupabaseFileUrl($filename) {
    return SUPABASE_URL . '/storage/v1/object/public/' . SUPABASE_BUCKET . '/' . $filename;
}
