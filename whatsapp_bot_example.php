<?php
/**
 * WhatsApp Bot - Example Usage
 * Examples of how to use the WhatsApp Bot
 */
require_once 'config/database.php';
require_once 'config/WhatsAppBot.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>WhatsApp Bot Examples</title>
    <style>
        body { font-family: monospace; background: #0a0b1e; color: #fff; padding: 20px; }
        .box { background: rgba(255,255,255,0.05); padding: 20px; border-radius: 12px; margin: 20px 0; }
        .success { color: #10b981; font-weight: bold; }
        .error { color: #ef4444; font-weight: bold; }
        .info { color: #595cf3; font-weight: bold; }
        pre { background: rgba(0,0,0,0.4); padding: 15px; border-radius: 8px; overflow-x: auto; }
        .btn { background: #595cf3; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px; display: inline-block; margin: 5px; }
    </style>
</head>
<body>
<h1>📱 WhatsApp Bot - Example Usage</h1>
";

// Example 1: Send Verification Code
echo "<div class='box'>";
echo "<h2>1. Send Verification Code</h2>";

if (isset($_POST['send_verification'])) {
    $user_id = intval($_POST['user_id']);
    $phone = $_POST['phone'];
    
    // Generate code
    $code = WhatsAppBot::generateCode(6);
    
    // Store in database
    WhatsAppBot::storeVerificationCode($conn, $user_id, $code, 300); // 5 minutes
    
    // Send via WhatsApp
    $bot = new WhatsAppBot();
    $result = $bot->sendVerificationCode($phone, $code);
    
    if ($result['success']) {
        echo "<p class='success'>✅ Verification code sent to {$phone}!</p>";
        echo "<p><strong>Code:</strong> {$code}</p>";
    } else {
        echo "<p class='error'>❌ Failed: " . htmlspecialchars($result['message']) . "</p>";
    }
} else {
    echo "
    <form method='POST'>
        <input type='number' name='user_id' placeholder='User ID' required 
               style='padding: 10px; border-radius: 4px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.05); color: white; margin-right: 10px;'>
        <input type='text' name='phone' placeholder='0812-3456-7890' required 
               style='padding: 10px; border-radius: 4px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.05); color: white; margin-right: 10px;'>
        <button type='submit' name='send_verification' class='btn'>📱 Send Verification Code</button>
    </form>
    ";
}
echo "</div>";

// Example 2: Verify Code
echo "<div class='box'>";
echo "<h2>2. Verify Code</h2>";

if (isset($_POST['verify_code'])) {
    $user_id = intval($_POST['user_id']);
    $code = $_POST['code'];
    
    $isValid = WhatsAppBot::verifyCode($conn, $user_id, $code);
    
    if ($isValid) {
        echo "<p class='success'>✅ Code is valid!</p>";
    } else {
        echo "<p class='error'>❌ Code is invalid or expired!</p>";
    }
} else {
    echo "
    <form method='POST'>
        <input type='number' name='user_id' placeholder='User ID' required 
               style='padding: 10px; border-radius: 4px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.05); color: white; margin-right: 10px;'>
        <input type='text' name='code' placeholder='123456' required 
               style='padding: 10px; border-radius: 4px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.05); color: white; margin-right: 10px;'>
        <button type='submit' name='verify_code' class='btn'>✓ Verify Code</button>
    </form>
    ";
}
echo "</div>";

// Example 3: Send Approval Notification
echo "<div class='box'>";
echo "<h2>3. Send Approval Notification</h2>";

if (isset($_POST['send_approval'])) {
    $phone = $_POST['phone'];
    $type = $_POST['type'];
    $status = $_POST['status'];
    $approverName = $_POST['approver_name'];
    $reason = $_POST['reason'];
    
    $bot = new WhatsAppBot();
    $result = $bot->sendApprovalNotification($phone, $type, $status, $approverName, $reason);
    
    if ($result['success']) {
        echo "<p class='success'>✅ Approval notification sent!</p>";
    } else {
        echo "<p class='error'>❌ Failed: " . htmlspecialchars($result['message']) . "</p>";
    }
} else {
    echo "
    <form method='POST'>
        <input type='text' name='phone' placeholder='0812-3456-7890' required 
               style='padding: 10px; border-radius: 4px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.05); color: white; margin-right: 10px; margin-bottom: 10px; display: block;'>
        
        <select name='type' required style='padding: 10px; border-radius: 4px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.05); color: white; margin-right: 10px; margin-bottom: 10px;'>
            <option value='cuti'>Cuti</option>
            <option value='lapangan'>Lapangan</option>
        </select>
        
        <select name='status' required style='padding: 10px; border-radius: 4px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.05); color: white; margin-right: 10px; margin-bottom: 10px;'>
            <option value='approved'>Approved</option>
            <option value='rejected'>Rejected</option>
        </select>
        
        <input type='text' name='approver_name' placeholder='Approver Name (e.g., Budi Santoso)' required 
               style='padding: 10px; border-radius: 4px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.05); color: white; margin-right: 10px; margin-bottom: 10px; display: block;'>
        
        <textarea name='reason' placeholder='Reason (for rejection only)' rows='3'
                  style='padding: 10px; border-radius: 4px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.05); color: white; width: 100%; margin-bottom: 10px;'></textarea>
        
        <button type='submit' name='send_approval' class='btn'>📱 Send Notification</button>
    </form>
    ";
}
echo "</div>";

// Example 4: Integration in Your Code
echo "<div class='box'>";
echo "<h2>4. Integration Example</h2>";
echo "<pre><code>
&lt;?php
require_once 'config/WhatsAppBot.php';

// 1. Send verification code during registration
\$phone = '0812-3456-7890';
\$code = WhatsAppBot::generateCode(6);
WhatsAppBot::storeVerificationCode(\$conn, \$user_id, \$code, 300);

\$bot = new WhatsAppBot();
\$bot->sendVerificationCode(\$phone, \$code);

// 2. Send approval notification
\$bot->sendApprovalNotification(
    \$phone,
    'cuti',           // type: 'cuti' or 'lapangan'
    'approved',       // status: 'approved' or 'rejected'
    'Budi Santoso',   // approver name
    ''                // reason (for rejection)
);

// 3. Verify code
\$isValid = WhatsAppBot::verifyCode(\$conn, \$user_id, \$code);
if (\$isValid) {
    // Code is valid - proceed with action
}
?&gt;
</code></pre>";
echo "</div>";

echo "<a href='index.php' class='btn'>🏠 Back to Home</a>";
echo "<a href='create_verification_table.php' class='btn'>🔧 Setup Table</a>";
echo "</body></html>";
?>
