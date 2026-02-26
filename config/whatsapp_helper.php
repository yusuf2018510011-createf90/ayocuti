<?php
/**
 * WhatsApp Notification Helper
 * Send WhatsApp notifications for approve/reject actions
 */

/**
 * Send WhatsApp notification to user
 * 
 * @param mysqli $conn Database connection
 * @param int $user_id User ID to send notification
 * @param string $message Message to send
 * @param string $type Notification type (approve/reject/submit)
 * @return array ['success' => bool, 'url' => string|null, 'phone' => string|null]
 */
function sendWhatsAppNotification($conn, $user_id, $message, $type = 'reject') {
    // Get user phone
    $stmt = $conn->prepare("SELECT name, phone FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if (!$user || empty($user['phone'])) {
        error_log("WA: No phone number for user ID $user_id");
        return [
            'success' => false,
            'url' => null,
            'phone' => null,
            'error' => 'No phone number'
        ];
    }
    
    // Format phone number (remove +, spaces, dashes)
    $phone = preg_replace('/[^0-9]/', '', $user['phone']);
    
    // If phone starts with 0, replace with 62 (Indonesia)
    if (substr($phone, 0, 1) === '0') {
        $phone = '62' . substr($phone, 1);
    }
    
    // Format message for WhatsApp URL
    $wa_message = urlencode($message);
    $wa_url = "https://wa.me/{$phone}?text={$wa_message}";
    
    // Store in session for redirect
    if (!isset($_SESSION)) session_start();
    $_SESSION['wa_redirect_url'] = $wa_url;
    $_SESSION['wa_user_name'] = $user['name'];
    $_SESSION['wa_phone'] = $phone;
    
    error_log("WA: Prepared URL for {$user['name']} ({$phone}) - Type: $type");
    
    return [
        'success' => true,
        'url' => $wa_url,
        'phone' => $phone,
        'name' => $user['name']
    ];
}

/**
 * Get WhatsApp redirect URL from session
 * 
 * @return array ['url' => string|null, 'name' => string|null]
 */
function getWhatsAppRedirect() {
    if (!isset($_SESSION)) session_start();
    
    $url = $_SESSION['wa_redirect_url'] ?? null;
    $name = $_SESSION['wa_user_name'] ?? null;
    
    if ($url) {
        unset($_SESSION['wa_redirect_url']);
        unset($_SESSION['wa_user_name']);
        unset($_SESSION['wa_phone']);
    }
    
    return [
        'url' => $url,
        'name' => $name
    ];
}

/**
 * Generate WhatsApp auto-open script
 * 
 * @param string $confirmMessage Confirmation message before opening WA
 * @param string $successMessage Success message after opening WA
 * @return string JavaScript code
 */
function generateWhatsAppScript($confirmMessage = null, $successMessage = null) {
    $waData = getWhatsAppRedirect();
    
    if (empty($waData['url'])) {
        return '';
    }
    
    $confirmMsg = $confirmMessage ?? '✅ Aksi berhasil!\n\n📱 Buka WhatsApp untuk mengirim notifikasi?';
    $successMsg = $successMessage ?? '';
    
    return "
    <script>
    setTimeout(function() {
        const waUrl = '{$waData['url']}';
        const userName = '{$waData['name']}';
        
        if (confirm('{$confirmMsg}'.replace('{name}', userName))) {
            window.open(waUrl, '_blank');
            {$successMsg}
        }
    }, 500);
    </script>";
}
?>
