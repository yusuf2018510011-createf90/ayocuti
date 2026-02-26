<?php
/**
 * Test Signature View
 * Standalone signature test page
 */
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user'])) {
    die("Please login first");
}

$userId = $_SESSION['user']['id'];
$userData = $conn->query("SELECT user_signature FROM users WHERE id = $userId")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Signature View</title>
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #0a0b1e 0%, #1a1b3a 100%);
            color: #fff;
            padding: 40px 20px;
            min-height: 100vh;
        }
        .container {
            max-width: 700px;
            margin: 0 auto;
        }
        .glass-panel {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            padding: 30px;
        }
        .signature-canvas {
            border: 2px dashed rgba(89, 92, 243, 0.5);
            border-radius: 8px;
            background: #ffffff;
            cursor: crosshair;
            width: 100%;
            height: 200px;
            box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        .signature-canvas:hover {
            border-color: rgba(89, 92, 243, 0.8);
        }
        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-primary {
            background: linear-gradient(135deg, #595cf3 0%, #4a4dcf 100%);
            color: white;
        }
        .btn-outline-danger {
            background: transparent;
            border: 1px solid rgba(239, 68, 68, 0.5);
            color: #ef4444;
        }
        .btn-outline-info {
            background: transparent;
            border: 1px solid rgba(59, 130, 246, 0.5);
            color: #3b82f6;
        }
        h2 {
            color: #595cf3;
            margin-bottom: 20px;
        }
        .success { color: #10b981; }
        .error { color: #ef4444; }
    </style>
</head>
<body>
<div class="container">
    <div class="glass-panel">
        <h2>🖊️ Test Signature View</h2>
        
        <?php
        // Handle save
        if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['user_signature'])) {
            $signature = $_POST['user_signature'];
            if (!empty($signature)) {
                $stmt = $conn->prepare("UPDATE users SET user_signature = ? WHERE id = ?");
                $stmt->bind_param("si", $signature, $userId);
                if ($stmt->execute()) {
                    echo "<p class='success'>✅ Signature saved successfully!</p>";
                    $userData = $conn->query("SELECT user_signature FROM users WHERE id = $userId")->fetch_assoc();
                } else {
                    echo "<p class='error'>❌ Failed to save signature</p>";
                }
                $stmt->close();
            }
        }
        ?>
        
        <form method="POST">
            <label class="d-block mb-2">Tanda Tangan Digital</label>
            <div class="glass-panel p-3" style="background: rgba(255,255,255,0.02);">
                <canvas id="signaturePad" class="signature-canvas"></canvas>
                <div class="d-flex gap-2 mt-3">
                    <button type="button" onclick="clearSignature()" class="btn btn-outline-danger">
                        🗑️ Clear
                    </button>
                    <?php if (!empty($userData['user_signature'])): ?>
                    <button type="button" onclick="showExistingSignature()" class="btn btn-outline-info">
                        👁️ Lihat Signature Tersimpan
                    </button>
                    <?php endif; ?>
                </div>
                <input type="hidden" name="user_signature" id="user_signature">
            </div>
            
            <div class="mt-4">
                <button type="submit" class="btn btn-primary">
                    💾 Save Signature
                </button>
                <a href="index.php?page=settings" class="btn" style="background: rgba(255,255,255,0.1); color: #fff;">
                    ← Back to Settings
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Signature Pad Library -->
<script src="https://cdn.jsdelivr.net/npm/signature_pad@4.1.5/dist/signature_pad.umd.min.js"></script>

<script>
let signaturePad = null;

// Initialize signature pad
function initSignaturePad() {
    const canvas = document.getElementById('signaturePad');
    if (canvas) {
        const ratio = Math.max(window.devicePixelRatio || 1, 1);
        canvas.width = canvas.offsetWidth * ratio;
        canvas.height = canvas.offsetHeight * ratio;
        canvas.getContext('2d').scale(ratio, ratio);

        signaturePad = new SignaturePad(canvas, {
            backgroundColor: 'rgba(255, 255, 255, 1)',
            penColor: 'rgb(0, 0, 0)',
            minWidth: 2,
            maxWidth: 4,
            velocity: 0.3
        });
        
        console.log('✅ Signature pad initialized');
    } else {
        console.error('❌ Canvas element not found');
    }
}

function clearSignature() {
    if (signaturePad) {
        signaturePad.clear();
        console.log('Signature cleared');
    }
}

function showExistingSignature() {
    const existingSig = '<?php echo $userData['user_signature'] ?? ''; ?>';
    if (existingSig) {
        const newWindow = window.open();
        newWindow.document.write('<h2>Existing Signature</h2><img src="' + existingSig + '" style="max-width:100%;">');
    } else {
        alert('No existing signature found');
    }
}

// Form submit handler
document.querySelector('form').addEventListener('submit', function(e) {
    const signatureData = signaturePad && !signaturePad.isEmpty() ? signaturePad.toDataURL('image/png') : '';
    
    if (!signatureData) {
        if (!confirm('⚠️ You haven\'t created a signature. Continue without signature?')) {
            e.preventDefault();
            return false;
        }
    }
    
    document.getElementById('user_signature').value = signatureData;
    console.log('Signature data:', signatureData ? 'HAS signature' : 'NO signature');
});

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    initSignaturePad();
});

// Resize handler
window.addEventListener('resize', function() {
    if (signaturePad) {
        const canvas = document.getElementById('signaturePad');
        const ratio = Math.max(window.devicePixelRatio || 1, 1);
        canvas.width = canvas.offsetWidth * ratio;
        canvas.height = canvas.offsetHeight * ratio;
        canvas.getContext('2d').scale(ratio, ratio);
        signaturePad = new SignaturePad(canvas, {
            backgroundColor: 'rgba(255, 255, 255, 1)',
            penColor: 'rgb(0, 0, 0)',
            minWidth: 2,
            maxWidth: 4,
            velocity: 0.3
        });
    }
});
</script>
</body>
</html>
