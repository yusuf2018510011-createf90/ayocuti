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

// All roles can access settings
$message = '';
$messageType = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $user_signature = trim($_POST['user_signature'] ?? '');

    // Debug logging
    error_log("Settings POST - Name: $name, Username: $username, Signature: " . (empty($user_signature) ? '(empty)' : 'HAS DATA (' . strlen($user_signature) . ' bytes)'));

    // Handle profile photo upload
    $profilePhoto = $user['profile_photo'];
    if (!empty($_FILES['profile_photo']['name'])) {
        $uploadDir = "uploads/profile/";
        $fileName = time() . '_' . basename($_FILES['profile_photo']['name']);
        $target = $uploadDir . $fileName;

        if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $target)) {
            // Delete old photo if not default
            if (!empty($user['profile_photo']) && $user['profile_photo'] != 'uploads/profile/default.png') {
                unlink($user['profile_photo']);
            }
            $profilePhoto = $target;
            error_log("Profile photo uploaded: $profilePhoto");
        } else {
            error_log("Failed to upload photo. Target: $target");
        }
    }

    // Check username uniqueness
    $checkStmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
    $checkStmt->bind_param("si", $username, $userId);
    $checkStmt->execute();
    if ($checkStmt->get_result()->num_rows > 0) {
        $message = "Username sudah digunakan!";
        $messageType = "error";
        $checkStmt->close();
    } else {
        $checkStmt->close();

        // Update user data WITH signature
        try {
            if (!empty($password)) {
                // With password change + signature
                $stmt = $conn->prepare("UPDATE users SET name = ?, username = ?, password = ?, profile_photo = ?, user_signature = ? WHERE id = ?");
                $stmt->bind_param("sssssi", $name, $username, $password, $profilePhoto, $user_signature, $userId);
                error_log("UPDATE with password + signature");
            } else {
                // Without password change + signature
                $stmt = $conn->prepare("UPDATE users SET name = ?, username = ?, profile_photo = ?, user_signature = ? WHERE id = ?");
                $stmt->bind_param("ssssi", $name, $username, $profilePhoto, $user_signature, $userId);
                error_log("UPDATE without password + signature");
            }

            if ($stmt->execute()) {
                // Update session
                $_SESSION['user']['name'] = $name;
                $_SESSION['user']['username'] = $username;
                $_SESSION['user']['profile_photo'] = $profilePhoto;

                $message = "Profil berhasil diupdate!";
                $messageType = "success";
                error_log("✅ Update successful!");

                // Refresh user data
                $user = $conn->query("SELECT * FROM users WHERE id = $userId")->fetch_assoc();
                
                // Log signature status
                if (!empty($user_signature)) {
                    error_log("✅ Signature saved! Size: " . strlen($user_signature) . " bytes");
                } else {
                    error_log("ℹ️ Signature is empty");
                }
            } else {
                $message = "Gagal mengupdate profil! Error: " . $stmt->error;
                $messageType = "error";
                error_log("❌ Update failed: " . $stmt->error);
            }
            $stmt->close();
        } catch (Exception $e) {
            $message = "Exception: " . $e->getMessage();
            $messageType = "error";
            error_log("❌ Exception: " . $e->getMessage());
        }
    }
}

// Get current user data
$userData = $conn->query("SELECT * FROM users WHERE id = $userId")->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - AyoCuti</title>
    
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
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
        }

        .signature-canvas {
            border: 2px dashed rgba(89, 92, 243, 0.5);
            border-radius: 8px;
            background: #ffffff;
            cursor: crosshair;
            max-width: 100%;
            width: 100%;
            height: 200px;
            box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        
        .signature-canvas:hover {
            border-color: rgba(89, 92, 243, 0.8);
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
        
        <!-- Settings Form -->
        <div class="glass-panel rounded-4 p-4">
            <h2 class="text-white fw-bold mb-4 d-flex align-items-center gap-2">
                <span class="material-symbols-outlined text-primary">settings</span>
                User Settings
            </h2>
            
            <form method="POST" enctype="multipart/form-data" id="settingsForm">
                <!-- Profile Photo -->
                <div class="mb-4">
                    <label class="form-label text-white-50">Foto Profil</label>
                    <div class="d-flex align-items-center gap-4">
                        <img id="profilePreview" 
                             src="<?php echo htmlspecialchars($userData['profile_photo'] ?? 'uploads/profile/default.png'); ?>" 
                             alt="Profile" 
                             class="rounded-circle border border-primary" 
                             style="width: 120px; height: 120px; object-fit: cover;">
                        <div class="flex-grow-1">
                            <input type="file" 
                                   class="form-control-custom" 
                                   id="profile_photo" 
                                   name="profile_photo" 
                                   accept="image/*"
                                   onchange="previewProfilePhoto()">
                            <small class="text-white-50">Format: JPG, PNG, WEBP (Max 2MB)</small>
                        </div>
                    </div>
                </div>
                
                <!-- Name -->
                <div class="mb-3">
                    <label for="name" class="form-label text-white-50">Nama Lengkap</label>
                    <input type="text" 
                           class="form-control-custom" 
                           id="name" 
                           name="name" 
                           value="<?php echo htmlspecialchars($userData['name']); ?>"
                           required readonly>
                </div>
                
                <!-- Username -->
                <div class="mb-3">
                    <label for="username" class="form-label text-white-50">Username</label>
                    <input type="text" 
                           class="form-control-custom" 
                           id="username" 
                           name="username" 
                           value="<?php echo htmlspecialchars($userData['username']); ?>"
                           required>
                </div>

                <!-- Password -->
                <div class="mb-4">
                    <label for="password" class="form-label text-white-50">Password Baru</label>
                    <input type="password" 
                           class="form-control-custom" 
                           id="password" 
                           name="password" 
                           placeholder="Kosongkan jika tidak ingin mengubah">
                    <small class="text-white-50">Minimal 6 karakter</small>
                </div>
                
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
                    <small class="text-white-50">Tanda tangan akan digunakan untuk semua export PDF</small>
                </div>
                
                <!-- Action Buttons -->
                <div class="d-flex gap-3">
                    <button type="submit" name="save" class="btn btn-primary">
                        <span class="material-symbols-outlined align-middle">save</span>
                        Simpan Perubahan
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
    
    function previewProfilePhoto() {
        const input = document.getElementById('profile_photo');
        const preview = document.getElementById('profilePreview');
        
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
            };
            reader.readAsDataURL(input.files[0]);
        }
    }
    
    // Form submit handler
    document.getElementById('settingsForm').addEventListener('submit', function(e) {
        const signatureData = signaturePad && !signaturePad.isEmpty() ? signaturePad.toDataURL('image/png') : '';
        
        // If no new signature and no existing signature, warn user
        if (!signatureData && '<?php echo empty($userData['user_signature']) ? '1' : '0'; ?>') {
            if (!confirm('⚠️ Anda belum membuat tanda tangan. Tanda tangan diperlukan untuk export PDF. Lanjutkan tanpa tanda tangan?')) {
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
