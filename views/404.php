<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Page Not Found | AyoCuti</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/bootstrap-custom.css">
    
    <style>
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #0a0b1e 0%, #1a1b3a 50%, #0a0b1e 100%);
            background-size: 200% 200%;
            animation: gradient 15s ease infinite;
        }
        
        @keyframes gradient {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        
        .error-container {
            text-align: center;
            padding: 3rem;
            animation: scaleIn 0.6s ease forwards;
        }
        
        @keyframes scaleIn {
            from {
                opacity: 0;
                transform: scale(0.9);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }
        
        .error-code {
            font-size: 10rem;
            font-weight: 900;
            background: linear-gradient(135deg, #595cf3 0%, #7b7ef8 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            line-height: 1;
            margin-bottom: 1rem;
            animation: bounce 2s ease-in-out infinite;
        }
        
        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-20px); }
        }
        
        .error-message {
            font-size: 1.5rem;
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 2rem;
        }
        
        .floating-icon {
            position: absolute;
            opacity: 0.1;
            animation: float 20s infinite;
        }
        
        @keyframes float {
            0%, 100% {
                transform: translateY(0) rotate(0deg);
            }
            50% {
                transform: translateY(-100px) rotate(180deg);
            }
        }
    </style>
</head>

<body>
    <!-- Floating background icons -->
    <span class="material-symbols-outlined floating-icon fs-1" style="left: 10%; top: 10%; animation-delay: 0s;">folder_off</span>
    <span class="material-symbols-outlined floating-icon fs-1" style="right: 10%; top: 20%; animation-delay: 2s;">search_off</span>
    <span class="material-symbols-outlined floating-icon fs-1" style="left: 20%; bottom: 20%; animation-delay: 4s;">error</span>
    <span class="material-symbols-outlined floating-icon fs-1" style="right: 20%; bottom: 10%; animation-delay: 6s;">help</span>
    
    <div class="error-container">
        <div class="mb-4">
            <span class="material-symbols-outlined text-primary fs-1 animate-pulse">psychology</span>
        </div>
        
        <h1 class="error-code">404</h1>
        
        <p class="error-message">Oops! Halaman yang Anda cari tidak ditemukan.</p>
        
        <p class="text-white-50 mb-4">
            Halaman yang Anda cari mungkin telah dipindahkan atau tidak ada.
        </p>
        
        <div class="d-flex gap-3 justify-content-center">
            <a href="index.php" class="btn btn-primary">
                <span class="material-symbols-outlined align-middle fs-6">home</span>
                Kembali ke Dashboard
            </a>
            <a href="javascript:history.back()" class="btn btn-outline-primary">
                <span class="material-symbols-outlined align-middle fs-6">arrow_back</span>
                Kembali
            </a>
        </div>
        
        <div class="mt-5 pt-4 border-top border-white/10">
            <p class="text-white-50 small mb-0">
                Jika Anda merasa ini adalah kesalahan, silakan hubungi administrator.
            </p>
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
