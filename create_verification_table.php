<?php
/**
 * Create verification_codes table
 * Run this once to setup verification code storage
 */
require_once 'config/database.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Create Verification Codes Table</title>
    <style>
        body { font-family: monospace; background: #0a0b1e; color: #fff; padding: 20px; }
        .box { background: rgba(255,255,255,0.05); padding: 20px; border-radius: 12px; margin: 20px 0; }
        .success { color: #10b981; font-weight: bold; }
        .error { color: #ef4444; font-weight: bold; }
        .info { color: #595cf3; font-weight: bold; }
    </style>
</head>
<body>
<h1>🔧 Create Verification Codes Table</h1>
";

// Create table
$sql = "
CREATE TABLE IF NOT EXISTS verification_codes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    code VARCHAR(10) NOT NULL,
    expires_at DATETIME NOT NULL,
    is_used BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_code (user_id, code),
    INDEX idx_expires (expires_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
";

if ($conn->query($sql)) {
    echo "<div class='box'>";
    echo "<h2 class='success'>✅ Table Created Successfully!</h2>";
    echo "<p>Table <code>verification_codes</code> has been created with these columns:</p>";
    echo "<ul>";
    echo "<li><code>id</code> - Primary key</li>";
    echo "<li><code>user_id</code> - User ID (foreign key)</li>";
    echo "<li><code>code</code> - Verification code (6 digits)</li>";
    echo "<li><code>expires_at</code> - Code expiry time</li>";
    echo "<li><code>is_used</code> - Whether code has been used</li>";
    echo "<li><code>created_at</code> - Creation timestamp</li>";
    echo "</ul>";
    echo "</div>";
} else {
    echo "<div class='box'>";
    echo "<h2 class='error'>❌ Error: " . $conn->error . "</h2>";
    echo "</div>";
}

// Test send verification code
echo "<div class='box'>";
echo "<h2>🧪 Test Send Verification Code</h2>";

if (isset($_POST['test_phone'])) {
    require_once 'config/WhatsAppBot.php';
    
    $phone = $_POST['test_phone'];
    $code = WhatsAppBot::generateCode(6);
    
    echo "<p><strong>Phone:</strong> {$phone}</p>";
    echo "<p><strong>Code:</strong> {$code}</p>";
    
    $bot = new WhatsAppBot();
    $result = $bot->sendVerificationCode($phone, $code);
    
    if ($result['success']) {
        echo "<p class='success'>✅ Verification code sent successfully!</p>";
        echo "<pre>" . print_r($result['data'], true) . "</pre>";
    } else {
        echo "<p class='error'>❌ Failed: " . htmlspecialchars($result['message']) . "</p>";
    }
} else {
    echo "
    <form method='POST'>
        <input type='text' name='test_phone' placeholder='0812-3456-7890' required 
               style='padding: 10px; border-radius: 4px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.05); color: white; margin-right: 10px;'>
        <button type='submit' class='btn' style='background: #10b981; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer;'>
            📱 Send Test Code
        </button>
    </form>
    ";
}

echo "</div>";

echo "<a href='index.php' class='btn' style='background: #595cf3; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px; display: inline-block; margin: 10px 0;'>← Back to Home</a>";
echo "</body></html>";
?>
