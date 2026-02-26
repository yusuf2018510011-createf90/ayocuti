<?php
/**
 * WhatsApp Bot Class
 * Send automated WhatsApp messages using various API providers
 */

require_once __DIR__ . '/whatsapp_bot_config.php';

class WhatsAppBot {
    private $apiKey;
    private $apiUrl;
    private $provider;
    
    public function __construct() {
        $this->provider = WA_PROVIDER;
        
        switch ($this->provider) {
            case 'fonnte':
                $this->apiKey = FONNTE_API_KEY;
                $this->apiUrl = FONNTE_API_URL;
                break;
            case 'wablas':
                $this->apiKey = WABLAS_API_KEY;
                $this->apiUrl = WABLAS_API_URL;
                break;
            case 'twilio':
                $this->apiKey = TWILIO_TOKEN;
                break;
            default:
                throw new Exception("WhatsApp provider not configured");
        }
    }
    
    /**
     * Send WhatsApp message
     * 
     * @param string $phone Phone number (0812-3456-7890 or 6281234567890)
     * @param string $message Message to send
     * @param string $countryCode Country code (default: 62 for Indonesia)
     * @return array ['success' => bool, 'message' => string, 'data' => array|null]
     */
    public function sendMessage($phone, $message, $countryCode = '62') {
        if (!WA_ENABLED) {
            return [
                'success' => false,
                'message' => 'WhatsApp bot is disabled',
                'data' => null
            ];
        }
        
        // Format phone number
        $phone = $this->formatPhoneNumber($phone, $countryCode);
        
        // Log message
        if (WA_LOG_ENABLED) {
            $this->log("Sending message to {$phone}: " . substr($message, 0, 50) . "...");
        }
        
        // Send based on provider
        switch ($this->provider) {
            case 'fonnte':
                return $this->sendViaFonnte($phone, $message);
            case 'wablas':
                return $this->sendViaWablas($phone, $message);
            case 'twilio':
                return $this->sendViaTwilio($phone, $message);
            default:
                return [
                    'success' => false,
                    'message' => 'Invalid WhatsApp provider',
                    'data' => null
                ];
        }
    }
    
    /**
     * Send verification code
     * 
     * @param string $phone Phone number
     * @param string $code Verification code
     * @param int $expiry Expiry time in seconds
     * @return array
     */
    public function sendVerificationCode($phone, $code, $expiry = WA_VERIFICATION_CODE_EXPIRY) {
        $message = "
*KODE VERIFIKASI AYOCUTI*

Halo! 👋

Berikut adalah kode verifikasi Anda:

*{$code}*

⏰ Berlaku sampai: " . date('H:i', time() + $expiry) . "
🔒 Jangan berikan kode ini kepada siapapun

Jika Anda tidak meminta kode ini, abaikan pesan ini.

*HRD AyoCuti*
        ";
        
        return $this->sendMessage($phone, trim($message));
    }
    
    /**
     * Send approval notification
     * 
     * @param string $phone Phone number
     * @param string $type Type: 'cuti' or 'lapangan'
     * @param string $status Status: 'approved' or 'rejected'
     * @param string $approverName Name of approver
     * @param string $reason Reason (for rejection)
     * @return array
     */
    public function sendApprovalNotification($phone, $type, $status, $approverName, $reason = '') {
        $typeLabel = ucfirst($type);
        $emoji = $status === 'approved' ? '✅' : '❌';
        $statusLabel = $status === 'approved' ? 'DISETUJUI' : 'DITOLAK';

        $message = "
{$emoji} *PENGAJUAN {$typeLabel} {$statusLabel}*

Halo! 👋

Pengajuan {$type} Anda telah *{$statusLabel}* oleh:
👤 *{$approverName}*

";

        if ($status === 'rejected' && !empty($reason)) {
            $message .= "
📝 *Alasan Penolakan:*
{$reason}

";
        }

        $message .= "
Silakan login ke sistem AyoCuti untuk melihat detail.

*Pengirim: {$approverName}*
_(Pesan otomatis dari sistem AyoCuti)_
        ";

        return $this->sendMessage($phone, trim($message));
    }
    
    /**
     * Send via Fonnte API
     */
    private function sendViaFonnte($phone, $message) {
        $data = [
            'target' => $phone,
            'message' => $message,
            'countryCode' => '62'
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: ' . $this->apiKey
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($httpCode === 200) {
            $result = json_decode($response, true);
            if ($result && isset($result['status']) && $result['status']) {
                $this->log("Fonnte: Message sent successfully to {$phone}");
                return [
                    'success' => true,
                    'message' => 'Message sent via Fonnte',
                    'data' => $result
                ];
            }
        }
        
        $this->log("Fonnte: Failed to send - HTTP {$httpCode} - {$error}");
        return [
            'success' => false,
            'message' => 'Failed to send via Fonnte: ' . ($error ?: $response),
            'data' => null
        ];
    }
    
    /**
     * Send via Wablas API
     */
    private function sendViaWablas($phone, $message) {
        $data = [
            'token' => $this->apiKey,
            'phone' => $phone,
            'message' => $message,
            'typing' => 'true'
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($httpCode === 200) {
            $result = json_decode($response, true);
            if ($result && isset($result['status']) && $result['status'] === 'success') {
                $this->log("Wablas: Message sent successfully to {$phone}");
                return [
                    'success' => true,
                    'message' => 'Message sent via Wablas',
                    'data' => $result
                ];
            }
        }
        
        $this->log("Wablas: Failed to send - HTTP {$httpCode} - {$error}");
        return [
            'success' => false,
            'message' => 'Failed to send via Wablas: ' . ($error ?: $response),
            'data' => null
        ];
    }
    
    /**
     * Send via Twilio API
     */
    private function sendViaTwilio($phone, $message) {
        $sid = TWILIO_SID;
        $token = TWILIO_TOKEN;
        $from = TWILIO_WHATSAPP_NUMBER;
        $to = 'whatsapp:+' . $phone;
        
        $data = [
            'From' => $from,
            'To' => $to,
            'Body' => $message
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_USERPWD, $sid . ":" . $token);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($httpCode === 200 || $httpCode === 201) {
            $result = json_decode($response, true);
            if ($result && isset($result['sid'])) {
                $this->log("Twilio: Message sent successfully to {$phone}");
                return [
                    'success' => true,
                    'message' => 'Message sent via Twilio',
                    'data' => $result
                ];
            }
        }
        
        $this->log("Twilio: Failed to send - HTTP {$httpCode} - {$error}");
        return [
            'success' => false,
            'message' => 'Failed to send via Twilio: ' . ($error ?: $response),
            'data' => null
        ];
    }
    
    /**
     * Format phone number
     */
    private function formatPhoneNumber($phone, $countryCode = '62') {
        // Remove all non-numeric characters
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // Remove leading zeros
        $phone = ltrim($phone, '0');
        
        // Add country code if not present
        if (substr($phone, 0, strlen($countryCode)) !== $countryCode) {
            $phone = $countryCode . $phone;
        }
        
        return $phone;
    }
    
    /**
     * Log message
     */
    private function log($message) {
        $logFile = __DIR__ . '/../logs/whatsapp_bot.log';
        $timestamp = date('Y-m-d H:i:s');
        $logMessage = "[{$timestamp}] {$message}\n";
        
        // Create logs directory if not exists
        $logDir = dirname($logFile);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        file_put_contents($logFile, $logMessage, FILE_APPEND);
    }
    
    /**
     * Generate verification code
     * 
     * @param int $length Code length
     * @return string
     */
    public static function generateCode($length = 6) {
        return str_pad(random_int(0, pow(10, $length) - 1), $length, '0', STR_PAD_LEFT);
    }
    
    /**
     * Store verification code in database/cache
     * 
     * @param mysqli $conn Database connection
     * @param int $user_id User ID
     * @param string $code Verification code
     * @param int $expiry Expiry time in seconds
     * @return bool
     */
    public static function storeVerificationCode($conn, $user_id, $code, $expiry = WA_VERIFICATION_CODE_EXPIRY) {
        $expires_at = date('Y-m-d H:i:s', time() + $expiry);
        
        $stmt = $conn->prepare("
            INSERT INTO verification_codes (user_id, code, expires_at, is_used)
            VALUES (?, ?, ?, FALSE)
            ON DUPLICATE KEY UPDATE code = ?, expires_at = ?, is_used = FALSE
        ");
        $stmt->bind_param("isssi", $user_id, $code, $expires_at, $code, $expires_at);
        
        return $stmt->execute();
    }
    
    /**
     * Verify verification code
     * 
     * @param mysqli $conn Database connection
     * @param int $user_id User ID
     * @param string $code Code to verify
     * @return bool
     */
    public static function verifyCode($conn, $user_id, $code) {
        $stmt = $conn->prepare("
            SELECT id, expires_at, is_used
            FROM verification_codes
            WHERE user_id = ? AND code = ?
            ORDER BY created_at DESC
            LIMIT 1
        ");
        $stmt->bind_param("is", $user_id, $code);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            $stmt->close();
            return false;
        }
        
        $row = $result->fetch_assoc();
        $stmt->close();
        
        // Check if expired
        if (strtotime($row['expires_at']) < time()) {
            return false;
        }
        
        // Check if already used
        if ($row['is_used']) {
            return false;
        }
        
        // Mark as used
        $stmt = $conn->prepare("UPDATE verification_codes SET is_used = TRUE WHERE id = ?");
        $stmt->bind_param("i", $row['id']);
        $stmt->execute();
        $stmt->close();
        
        return true;
    }
}
?>
