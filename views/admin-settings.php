<?php
require_once 'config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user = $_SESSION['user'];
$userId = $user['id'];
$role = $user['role'];

// Only admin can access this page
if ($role != 'admin') {
    header("Location: index.php?page=dashboard");
    exit;
}

$message = '';
$messageType = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_signature = trim($_POST['user_signature'] ?? '');
    
    // Update signature
    $stmt = $conn->prepare("UPDATE users SET user_signature = ? WHERE id = ?");
    $stmt->bind_param("si", $user_signature, $userId);
    
    if ($stmt->execute()) {
        $message = "Signature berhasil diupdate!";
        $messageType = "success";
        
        // Refresh user data
        $user = $conn->query("SELECT * FROM users WHERE id = $userId")->fetch_assoc();
    } else {
        $message = "Gagal mengupdate signature!";
        $messageType = "error";
    }
    $stmt->close();
}

// Get current user data
$userData = $conn->query("SELECT * FROM users WHERE id = $userId")->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Signature Settings - AyoCuti</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/bootstrap-custom.css">
    
    <style>
        body {
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            background: linear-gradient(135deg, #0a0b1e 0%, #1a1b3a 100%);
            overflow-x: hidden;
        }
        
        .settings-container {
            max-width: 700px;
            margin: 50px auto;
            padding: 20px;
        }
        
        .signature-canvas {
            border: 2px dashed rgba(89, 92, 243, 0.5);
            border-radius: 8px;
            background: #fff;
            cursor: crosshair;
        }
    </style>
</head>
<body>
    <div class="settings-container">
        <!-- Back Button -->
        <a href="index.php" class="btn btn-primary mb-4">
            <span class="material-symbols-outlined align-middle">arrow_back</span>
            Kembali ke Dashboard
        </a>
        
        <!-- Alert -->
        <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
            <?php if ($messageType == 'success'): ?>
            <span class="material-symbols-outlined align-middle">check_circle</span>
            <?php else: ?>
            <span class="material-symbols-outlined align-middle">error</span>
            <?php endif; ?>
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        
        <!-- Signature Form -->
        <div class="glass-panel rounded-4 p-4">
            <h2 class="text-white fw-bold mb-4 d-flex align-items-center gap-2">
                <span class="material-symbols-outlined text-primary">signature</span>
                Admin Signature Settings
            </h2>
            
            <p class="text-white-50 mb-4">
                Tanda tangan ini akan digunakan saat Anda menyetujui pengajuan cuti/lapangan.
                Signature akan muncul di export PDF sebagai tanda tangan approver.
            </p>
            
            <form method="POST" id="signatureForm">
                <!-- Signature Pad -->
                <div class="mb-4">
                    <label class="form-label text-white-50 d-block">Tanda Tangan Digital</label>
                    <div class="glass-panel p-3 rounded-3">
                        <canvas id="signaturePad" class="signature-canvas" style="width: 100%; height: 200px;"></canvas>
                        <div class="d-flex gap-2 mt-3">
                            <button type="button" 
                                    onclick="clearSignature()" 
                                    class="btn btn-outline-danger btn-sm">
                                <span class="material-symbols-outlined align-middle">delete</span> Clear
                            </button>
                            <?php if (!empty($userData['user_signature'])): ?>
                            <button type="button" 
                                    onclick="showExistingSignature()" 
                                    class="btn btn-outline-info btn-sm">
                                <span class="material-symbols-outlined align-middle">visibility</span> Lihat Signature Tersimpan
                            </button>
                            <?php endif; ?>
                        </div>
                        <input type="hidden" name="user_signature" id="user_signature">
                    </div>
                    <small class="text-white-50 mt-2 d-block">
                        ℹ️ Signature ini akan muncul di PDF sebagai "Menyetujui," saat Anda approve pengajuan
                    </small>
                </div>
                
                <!-- Action Buttons -->
                <div class="d-flex gap-3">
                    <button type="submit" name="save" class="btn btn-primary">
                        <span class="material-symbols-outlined align-middle">save</span>
                        Simpan Signature
                    </button>
                    <a href="index.php" class="btn btn-outline-secondary">
                        <span class="material-symbols-outlined align-middle">close</span>
                        Batal
                    </a>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Signature Pad Library -->
    <script src="https://cdn.jsdelivr.net/npm/signature_pad@4.1.5/dist/signature_pad.umd.min.js"></script>
    
    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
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
        }
    }
    
    function clearSignature() {
        if (signaturePad) {
            signaturePad.clear();
        }
    }
    
    function showExistingSignature() {
        const existingSig = '<?php echo $userData['user_signature'] ?? ''; ?>';
        if (existingSig) {
            const newWindow = window.open();
            newWindow.document.write('<img src="' + existingSig + '" style="max-width:100%;">');
        }
    }
    
    // Form submit handler
    document.getElementById('signatureForm').addEventListener('submit', function(e) {
        const signatureData = signaturePad && !signaturePad.isEmpty() ? signaturePad.toDataURL('image/png') : '';
        
        if (!signatureData) {
            if (!confirm('⚠️ Anda belum membuat tanda tangan. Signature diperlukan untuk approval. Lanjutkan tanpa signature?')) {
                e.preventDefault();
                return false;
            }
        }
        
        document.getElementById('user_signature').value = signatureData;
    });
    
    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
        initSignaturePad();
    });
    </script>
</body>
</html>
