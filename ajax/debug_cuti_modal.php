<?php
/**
 * Debug Cuti Modal
 * Test cuti modal and submit button
 */
session_start();
require_once '../config/database.php';

// Mock login as member
$_SESSION['user'] = [
    'id' => 3,
    'username' => 'ahmad',
    'name' => 'Ahmad Hidayat',
    'role' => 'member'
];

$user = $_SESSION['user'];
$user_id = $user['id'];
$role = $user['role'];

// Check signature
$userData = $conn->query("SELECT user_signature FROM users WHERE id = $user_id")->fetch_assoc();
$hasSignature = !empty($userData['user_signature']);

echo "<!DOCTYPE html>
<html lang='id' class='dark'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Debug Cuti Modal</title>
    <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css' rel='stylesheet'>
    <link href='https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap' rel='stylesheet'/>
    <style>
        body { background: linear-gradient(135deg, #0a0b1e 0%, #1a1b3a 100%); color: #fff; padding: 20px; font-family: 'Inter', sans-serif; }
        .box { background: rgba(255,255,255,0.05); padding: 20px; border-radius: 12px; margin: 20px 0; border: 1px solid rgba(255,255,255,0.1); }
        .success { color: #10b981; }
        .error { color: #ef4444; }
        .info { color: #595cf3; }
        .warning { color: #f59e0b; }
        .btn-modern { padding: 12px 24px; border-radius: 8px; border: none; font-weight: 600; cursor: pointer; transition: all 0.3s ease; }
        .btn-warning-modern { background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: white; }
        .btn-warning-modern:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(245,158,11,0.4); }
        .btn-warning-modern:disabled { opacity: 0.5; cursor: not-allowed; transform: none; }
        pre { background: rgba(0,0,0,0.3); padding: 15px; border-radius: 8px; overflow-x: auto; }
    </style>
</head>
<body>
<div class='container'>
    <h1>🧪 Debug Cuti Modal</h1>
    
    <div class='box'>
        <h2>1. User Info</h2>
        <p><strong>Name:</strong> " . htmlspecialchars($user['name']) . "</p>";
        echo "<p><strong>Role:</strong> " . htmlspecialchars($user['role']) . "</p>";
        echo "<p><strong>Has Signature:</strong> " . ($hasSignature ? '<span class="success">YES ✅</span>' : '<span class="error">NO ❌</span>') . "</p>";
        
        if (!$hasSignature) {
            echo "<p class='warning'>⚠️ You need to set signature first! <a href='settings.php' style='color: #f59e0b;'>Go to Settings</a></p>";
        }
    }
    
    // Test button
    echo "<div class='box'>";
    echo "<h2>2. Test Button</h2>";
    echo "<button type='button' class='btn-modern btn-warning-modern btn-lg' onclick='testOpenModal()'>";
    echo "<span class='material-symbols-outlined'>add</span> Test Open Modal";
    echo "</button>";
    echo "<p class='info mt-2'>Click button to test modal</p>";
    echo "</div>";
    
    // Console log
    echo "<div class='box'>";
    echo "<h2>3. Console Log</h2>";
    echo "<pre id='console-log'></pre>";
    echo "</div>";
    
    // Include modal
    include '../components/cuti_modal_wizard.php';
?>
</div>

<script>
// Override console.log to display on page
const originalLog = console.log;
const logElement = document.getElementById('console-log');
let logMessages = [];

console.log = function(...args) {
    logMessages.push(args.join(' '));
    logElement.innerHTML = logMessages.join('\\n');
    originalLog.apply(console, args);
};

// Test function
function testOpenModal() {
    console.log('🔍 Test button clicked...');
    
    // Check if function exists
    if (typeof openModal === 'function') {
        console.log('✅ openModal function exists');
        openModal();
    } else {
        console.error('❌ openModal function NOT found!');
        alert('Error: openModal function not found!');
    }
}

// Log on page load
console.log('📄 Page loaded');
console.log('👤 User ID:', <?= $user_id ?>);
console.log('✍️ Has Signature:', <?= $hasSignature ? 'true' : 'false' ?>);

// Check if modal exists
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('cutiModal');
    console.log('🔍 Modal element:', modal ? '✅ FOUND' : '❌ NOT FOUND');
    
    // Check all functions
    console.log('📋 Available functions:');
    console.log('  - openModal:', typeof openModal);
    console.log('  - submitCutiForm:', typeof submitCutiForm);
    console.log('  - cutiNextStep:', typeof cutiNextStep);
});
</script>
</body>
</html>
