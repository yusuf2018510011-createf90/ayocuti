<?php
/**
 * Login Page - Modern & Responsive Design
 * Enhanced: Security, UX, Mobile-first responsive
 */

session_start();

// Regenerate session ID to prevent session fixation
if (isset($_SESSION['user'])) {
    session_regenerate_id(true);
}

// Handle database connection error gracefully
require_once 'config/database.php';

// Check if database connection failed
$dbConnected = !(isset($dbConnectionError) && $dbConnectionError);

// If database is not connected, show error
if (!$dbConnected) {
    $error = "🔴 Database tidak tersedia. Silakan hubungi administrator.";
}

// Rate limiting - prevent brute force attacks
$maxAttempts = 5;
$lockoutTime = 300; // 5 minutes

$ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$attemptKey = 'login_attempts_' . $ipAddress;

// Check if IP is locked out
if (isset($_SESSION[$attemptKey])) {
    $attempts = $_SESSION[$attemptKey]['count'] ?? 0;
    $lastAttempt = $_SESSION[$attemptKey]['time'] ?? 0;

    if ($attempts >= $maxAttempts && (time() - $lastAttempt) < $lockoutTime) {
        $remainingTime = $lockoutTime - (time() - $lastAttempt);
        $error = "🔒 Terlalu banyak percobaan login. Silakan coba lagi dalam $remainingTime detik.";
        $_SESSION['login_locked'] = true;
    }
}

$error = '';
$errorType = 'error';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && !isset($_SESSION['login_locked'])) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Input validation
    if (empty($username)) {
        $error = "⚠️ Username harus diisi!";
    } elseif (empty($password)) {
        $error = "⚠️ Password harus diisi!";
    } elseif (strlen($username) < 3 || strlen($username) > 50) {
        $error = "⚠️ Username harus antara 3-50 karakter!";
    } elseif (strlen($password) < 6) {
        $error = "⚠️ Password minimal 6 karakter!";
    } elseif (!$dbConnected) {
        $error = "🔴 Database tidak tersedia. Silakan hubungi administrator.";
    } else {
        // Use prepared statement to prevent SQL injection
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        // Verify password (plain text comparison)
        if ($user && $password === $user['password']) {
            // Regenerate session ID AFTER successful authentication
            session_regenerate_id(true);

            // Store only essential user data in session
            $_SESSION['user'] = [
                'id' => $user['id'],
                'username' => $user['username'],
                'name' => $user['name'],
                'role' => $user['role'],
                'profile_photo' => $user['profile_photo']
            ];

            // Log successful login
            if ($dbConnected) {
                try {
                    $logStmt = $conn->prepare("INSERT INTO login_logs (user_id, login_time, ip_address) VALUES (?, NOW(), ?)");
                    if ($logStmt) {
                        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
                        $logStmt->bind_param("is", $user['id'], $ip);
                        $logStmt->execute();
                        $logStmt->close();
                    }
                } catch (Exception $e) {
                    error_log("Login log error: " . $e->getMessage());
                }
            }

            // Clear login attempts on success
            unset($_SESSION[$attemptKey]);
            unset($_SESSION['login_locked']);

            header("Location: index.php");
            exit;
        } else {
            // Record failed attempt
            if (!isset($_SESSION[$attemptKey])) {
                $_SESSION[$attemptKey] = ['count' => 0, 'time' => time()];
            }
            $_SESSION[$attemptKey]['count']++;
            $_SESSION[$attemptKey]['time'] = time();

            $remainingAttempts = $maxAttempts - $_SESSION[$attemptKey]['count'];
            if ($remainingAttempts > 0) {
                $error = "❌ Username atau password tidak sesuai! (Sisa $remainingAttempts percobaan)";
            } else {
                $error = "🔒 Terlalu banyak percobaan login. Silakan coba lagi dalam " . $lockoutTime . " detik.";
                $_SESSION['login_locked'] = true;
            }
        }
    }
}

// Redirect if already logged in
if (isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

// Generate CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#595cf3">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <title>Login - AyoCuti</title>

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>

    <style>
        :root {
            --primary: #595cf3;
            --primary-dark: #4a4dcf;
            --primary-light: #7b7ef8;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --background: #0a0b1e;
            --background-dark: #1a1b3a;
            --text-white: rgba(255, 255, 255, 0.95);
            --text-muted: rgba(255, 255, 255, 0.6);
            --border-color: rgba(255, 255, 255, 0.1);
            --glass-bg: rgba(26, 27, 58, 0.7);
            --glass-border: rgba(255, 255, 255, 0.15);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #0a0b1e 0%, #1a1b3a 50%, #0a0b1e 100%);
            background-size: 200% 200%;
            animation: gradientShift 15s ease infinite;
            overflow-x: hidden;
            padding: 20px;
            position: relative;
        }

        @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        /* Animated Background Particles */
        .particles {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            pointer-events: none;
            z-index: 0;
        }

        .particle {
            position: absolute;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(89, 92, 243, 0.4) 0%, transparent 70%);
            animation: float 20s infinite;
            opacity: 0;
        }

        @keyframes float {
            0%, 100% {
                transform: translateY(100vh) rotate(0deg) scale(0);
                opacity: 0;
            }
            10% { opacity: 1; }
            90% { opacity: 1; }
            100% {
                transform: translateY(-100px) rotate(360deg) scale(1);
                opacity: 0;
            }
        }

        /* Login Container */
        .login-container {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 440px;
            animation: slideUp 0.6s ease forwards;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Login Card */
        .login-card {
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            padding: 40px 32px;
            box-shadow: 
                0 25px 50px rgba(0, 0, 0, 0.5),
                0 0 0 1px rgba(255, 255, 255, 0.05) inset;
            transition: all 0.3s ease;
        }

        .login-card:hover {
            border-color: rgba(89, 92, 243, 0.3);
            box-shadow: 
                0 30px 60px rgba(0, 0, 0, 0.6),
                0 0 0 1px rgba(89, 92, 243, 0.2) inset;
        }

        /* Logo Section */
        .logo-section {
            text-align: center;
            margin-bottom: 32px;
        }

        .logo-wrapper {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 16px 28px;
            background: linear-gradient(135deg, rgba(89, 92, 243, 0.25) 0%, rgba(89, 92, 243, 0.1) 100%);
            border: 2px solid rgba(89, 92, 243, 0.4);
            border-radius: 20px;
            position: relative;
            overflow: hidden;
            animation: logoPulse 3s ease-in-out infinite;
        }

        @keyframes logoPulse {
            0%, 100% {
                box-shadow: 
                    0 0 20px rgba(89, 92, 243, 0.4),
                    inset 0 0 0 1px rgba(89, 92, 243, 0.1);
            }
            50% {
                box-shadow: 
                    0 0 35px rgba(89, 92, 243, 0.6),
                    inset 0 0 0 1px rgba(89, 92, 243, 0.2);
            }
        }

        .logo-wrapper::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(89, 92, 243, 0.2) 0%, transparent 70%);
            animation: shimmer 3s infinite;
        }

        @keyframes shimmer {
            0% { transform: translateX(-100%) rotate(45deg); }
            100% { transform: translateX(100%) rotate(45deg); }
        }

        .logo-text {
            font-size: 32px;
            font-weight: 900;
            letter-spacing: 1px;
            position: relative;
            z-index: 1;
        }

        .logo-text.ayo {
            color: var(--text-white);
            text-shadow: 0 2px 8px rgba(0, 0, 0, 0.4);
        }

        .logo-text.cuti {
            background: linear-gradient(135deg, #595cf3 0%, #7b7ef8 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-shadow: 0 2px 12px rgba(89, 92, 243, 0.5);
        }

        .logo-subtitle {
            color: var(--text-muted);
            font-size: 14px;
            margin-top: 12px;
            font-weight: 500;
        }

        /* Error/Success Messages */
        .alert-box {
            padding: 14px 18px;
            border-radius: 12px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 14px;
            font-weight: 500;
            animation: slideInDown 0.4s ease forwards;
        }

        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert-error {
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #fca5a5;
        }

        .alert-success {
            background: rgba(16, 185, 129, 0.15);
            border: 1px solid rgba(16, 185, 129, 0.3);
            color: #6ee7b7;
        }

        .alert-icon {
            font-size: 20px;
            flex-shrink: 0;
        }

        /* Form Styles */
        .login-form {
            margin-top: 24px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            color: var(--text-white);
            font-weight: 600;
            font-size: 14px;
            margin-bottom: 8px;
        }

        .input-wrapper {
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 20px;
            transition: all 0.3s ease;
            z-index: 2;
        }

        .form-input {
            width: 100%;
            padding: 14px 16px 14px 48px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            color: var(--text-white);
            font-size: 15px;
            font-weight: 400;
            transition: all 0.3s ease;
            outline: none;
        }

        .form-input::placeholder {
            color: var(--text-muted);
        }

        .form-input:focus {
            background: rgba(255, 255, 255, 0.08);
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(89, 92, 243, 0.15);
        }

        .form-input:focus + .input-icon,
        .input-wrapper:focus-within .input-icon {
            color: var(--primary);
        }

        /* Password Toggle */
        .password-toggle {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            padding: 4px;
            transition: all 0.3s ease;
            z-index: 2;
        }

        .password-toggle:hover {
            color: var(--text-white);
        }

        /* Submit Button */
        .btn-submit {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            border: none;
            border-radius: 12px;
            color: white;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 28px;
            box-shadow: 0 8px 20px rgba(89, 92, 243, 0.3);
        }

        .btn-submit:hover {
            background: linear-gradient(135deg, var(--primary-light) 0%, var(--primary) 100%);
            transform: translateY(-2px);
            box-shadow: 0 12px 30px rgba(89, 92, 243, 0.4);
        }

        .btn-submit:active {
            transform: translateY(0);
        }

        .btn-submit .material-symbols-outlined {
            font-size: 20px;
        }

        /* Footer */
        .login-footer {
            text-align: center;
            margin-top: 28px;
            padding-top: 24px;
            border-top: 1px solid var(--border-color);
        }

        .footer-text {
            color: var(--text-muted);
            font-size: 13px;
            font-weight: 500;
        }

        .footer-text a {
            color: var(--primary-light);
            text-decoration: none;
            font-weight: 600;
        }

        .footer-text a:hover {
            text-decoration: underline;
        }

        /* Security Badge */
        .security-badge {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            margin-top: 16px;
            padding: 10px;
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid rgba(16, 185, 129, 0.2);
            border-radius: 10px;
            color: #6ee7b7;
            font-size: 12px;
            font-weight: 500;
        }

        .security-badge .material-symbols-outlined {
            font-size: 16px;
        }

        /* Responsive Design */
        @media (max-width: 480px) {
            body {
                padding: 16px;
            }

            .login-card {
                padding: 32px 24px;
            }

            .logo-wrapper {
                padding: 12px 20px;
            }

            .logo-text {
                font-size: 26px;
            }

            .form-input {
                padding: 12px 14px 12px 44px;
                font-size: 14px;
            }

            .btn-submit {
                padding: 14px;
                font-size: 15px;
            }

            .alert-box {
                padding: 12px 14px;
                font-size: 13px;
            }
        }

        @media (max-width: 360px) {
            .logo-text {
                font-size: 22px;
            }

            .login-card {
                padding: 24px 20px;
            }
        }

        /* Tablet */
        @media (min-width: 481px) and (max-width: 768px) {
            .login-container {
                max-width: 400px;
            }
        }

        /* Desktop */
        @media (min-width: 769px) {
            .login-container {
                max-width: 440px;
            }
        }

        /* Large Desktop */
        @media (min-width: 1024px) {
            .login-container {
                max-width: 480px;
            }

            .login-card {
                padding: 48px 40px;
            }
        }

        /* Loading State */
        .btn-submit.loading {
            pointer-events: none;
            opacity: 0.8;
        }

        .btn-submit.loading .btn-text {
            display: none;
        }

        .btn-submit.loading .btn-spinner {
            display: block;
        }

        .btn-spinner {
            display: none;
            width: 20px;
            height: 20px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-top-color: white;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Input Autofill Styles */
        .form-input:-webkit-autofill,
        .form-input:-webkit-autofill:hover,
        .form-input:-webkit-autofill:focus {
            -webkit-text-fill-color: white;
            -webkit-box-shadow: 0 0 0px 1000px rgba(255, 255, 255, 0.05) inset;
            transition: background-color 5000s ease-in-out 0s;
        }

        /* Dark Mode Support */
        @media (prefers-color-scheme: dark) {
            :root {
                --background: #0a0b1e;
                --background-dark: #1a1b3a;
            }
        }

        /* High Contrast Mode */
        @media (prefers-contrast: high) {
            .login-card {
                border: 2px solid var(--text-white);
            }

            .form-input {
                border-width: 2px;
            }
        }

        /* Reduced Motion */
        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>
</head>
<body>
    <!-- Animated Background Particles -->
    <div class="particles" id="particles">
        <!-- Particles will be generated by JavaScript -->
    </div>

    <div class="login-container">
        <div class="login-card">
            <!-- Logo Section -->
            <div class="logo-section">
                <div class="logo-wrapper">
                    <span class="logo-text ayo">Ayo</span>
                    <span class="logo-text cuti">Cuti</span>
                </div>
                <p class="logo-subtitle">Leave Management System</p>
            </div>

            <!-- Alert Messages -->
            <?php if ($error): ?>
            <div class="alert-box alert-error">
                <span class="material-symbols-outlined alert-icon">error</span>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
            <?php endif; ?>

            <!-- Login Form -->
            <form method="POST" class="login-form" id="loginForm">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                <div class="form-group">
                    <label for="username" class="form-label">
                        <span class="material-symbols-outlined" style="font-size: 16px; vertical-align: middle; margin-right: 6px;">person</span>
                        Username
                    </label>
                    <div class="input-wrapper">
                        <span class="material-symbols-outlined input-icon">person</span>
                        <input type="text"
                               class="form-input"
                               id="username"
                               name="username"
                               placeholder="Masukkan username Anda"
                               value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                               required
                               autofocus
                               autocomplete="username"
                               maxlength="50">
                    </div>
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">
                        <span class="material-symbols-outlined" style="font-size: 16px; vertical-align: middle; margin-right: 6px;">lock</span>
                        Password
                    </label>
                    <div class="input-wrapper">
                        <span class="material-symbols-outlined input-icon">lock</span>
                        <input type="password"
                               class="form-input"
                               id="password"
                               name="password"
                               placeholder="Masukkan password Anda"
                               required
                               autocomplete="current-password">
                        <button type="button" class="password-toggle" id="passwordToggle" aria-label="Toggle password visibility">
                            <span class="material-symbols-outlined">visibility_off</span>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-submit" id="submitBtn">
                    <span class="btn-text">
                        <span class="material-symbols-outlined" style="font-size: 20px;">login</span>
                        Login ke Dashboard
                    </span>
                    <span class="btn-spinner"></span>
                </button>
            </form>

            <!-- Security Badge -->
            <div class="security-badge">
                <span class="material-symbols-outlined">security</span>
                <span>Login aman dengan enkripsi terjamin</span>
            </div>

            <!-- Footer -->
            <div class="login-footer">
                <p class="footer-text">
                    © <?php echo date('Y'); ?> <strong>AyoCuti</strong>. All rights reserved.
                </p>
            </div>
        </div>
    </div>

    <script>
    // Generate Background Particles
    function createParticles() {
        const particlesContainer = document.getElementById('particles');
        const particleCount = 15;

        for (let i = 0; i < particleCount; i++) {
            const particle = document.createElement('div');
            particle.className = 'particle';
            
            const size = Math.random() * 30 + 10;
            particle.style.width = `${size}px`;
            particle.style.height = `${size}px`;
            particle.style.left = `${Math.random() * 100}%`;
            particle.style.animationDelay = `${Math.random() * 20}s`;
            particle.style.animationDuration = `${Math.random() * 10 + 15}s`;
            
            particlesContainer.appendChild(particle);
        }
    }

    // Password Visibility Toggle
    const passwordToggle = document.getElementById('passwordToggle');
    const passwordInput = document.getElementById('password');

    passwordToggle.addEventListener('click', function() {
        const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordInput.setAttribute('type', type);
        
        const icon = this.querySelector('.material-symbols-outlined');
        icon.textContent = type === 'password' ? 'visibility_off' : 'visibility';
    });

    // Form Validation & Loading State
    const loginForm = document.getElementById('loginForm');
    const submitBtn = document.getElementById('submitBtn');

    loginForm.addEventListener('submit', function(e) {
        const username = document.getElementById('username').value.trim();
        const password = document.getElementById('password').value;

        if (!username || !password) {
            e.preventDefault();
            
            // Show error animation
            submitBtn.style.animation = 'shake 0.5s ease';
            setTimeout(() => {
                submitBtn.style.animation = '';
            }, 500);
            
            return;
        }

        // Show loading state
        submitBtn.classList.add('loading');
    });

    // Add shake animation
    const style = document.createElement('style');
    style.textContent = `
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-10px); }
            75% { transform: translateX(10px); }
        }
    `;
    document.head.appendChild(style);

    // Input Focus Effects
    document.querySelectorAll('.form-input').forEach(input => {
        input.addEventListener('focus', function() {
            this.parentElement.classList.add('focused');
        });
        
        input.addEventListener('blur', function() {
            this.parentElement.classList.remove('focused');
        });
    });

    // Initialize
    createParticles();

    // Console Easter Egg
    console.log('%c🔐 AyoCuti Login System', 'color: #595cf3; font-size: 24px; font-weight: bold;');
    console.log('%cSecure & Modern Login Interface', 'color: #10b981; font-size: 14px;');
    </script>
</body>
</html>
