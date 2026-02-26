<?php
/**
 * Main Router (laman.php)
 * Bootstrap 5 Version
 */

ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/database.php';
require_once 'config/functions.php';

// Authentication check
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user = $_SESSION['user'];
$role = $user['role'] ?? 'member';

// Get and validate page parameter
$page = $_GET['page'] ?? 'dashboard';

// Define allowed pages per role
$allowedPages = [
    'dashboard' => ['admin', 'atasan', 'member'],
    'laporan' => ['admin', 'atasan', 'member'],
    'cuti' => ['admin', 'atasan', 'member'],
    'lapangan' => ['admin', 'atasan', 'member'],
    'approval' => ['admin', 'atasan'],
    'users' => ['admin'],
    'kalender' => ['admin', 'atasan', 'member'],
    'settings' => ['admin', 'atasan', 'member'],
    'admin-settings' => ['admin'],
];

// Check if page exists and user has access
if (!isset($allowedPages[$page])) {
    http_response_code(404);
    require 'views/404.php';
    exit;
}

// Check role access
if (!in_array($role, $allowedPages[$page])) {
    http_response_code(403);
    die("Access denied - You don't have permission to access this page");
}

// Page titles
$titles = [
    'dashboard' => 'Dashboard',
    'laporan'   => 'Buat Laporan Dinas',
    'cuti'      => 'Manajemen Cuti',
    'lapangan'  => 'Lapangan',
    'approval'  => 'Approval Cuti',
    'users'     => 'Manajemen User',
    'kalender'  => 'Kalender Libur Nasional',
    'settings'  => 'User Settings',
    'admin-settings' => 'Admin Signature Settings',
];

$title = $titles[$page] ?? 'AyoCuti';
?>
<!DOCTYPE html>
<html class="dark" lang="id">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no"/>
    <meta name="theme-color" content="#0a0b1e"/>
    <link rel="icon" href="icon.ico" type="image/x-icon">
    <title>AyoCuti - <?php echo htmlspecialchars($title, ENT_QUOTES | ENT_HTML5, 'UTF-8'); ?></title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/bootstrap-custom.css">
    <link rel="stylesheet" href="assets/css/modern-modals.css">

    <style>
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 1, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }
        body {
            background: linear-gradient(135deg, #0a0b1e 0%, #1a1b3a 100%) !important;
            overflow-x: hidden;
        }
        #wrapper {
            overflow-x: hidden;
            width: 100%;
        }
        #page-content-wrapper {
            min-width: 0;
            width: 100%;
        }
        .page-content {
            animation: fadeInUp 0.6s ease forwards;
        }
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        /* Mobile responsive */
        @media (max-width: 991.98px) {
            .sidebar.minimized .sidebar-text {
                display: none !important;
            }
            .sidebar.minimized {
                width: 70px !important;
            }
        }
    </style>
</head>
<body class="antialiased">
    <!-- Sidebar Backdrop (Mobile) -->
    <div id="sidebarBackdrop" class="sidebar-backdrop"></div>

    <div class="d-flex" id="wrapper">
        <?php include 'components/sidebar.php'; ?>
        
        <div class="d-flex flex-column flex-grow-1" id="page-content-wrapper" style="margin-left: 256px;">
            <?php include 'components/header.php'; ?>
            
            <div class="container-fluid px-4 py-5 page-content">
                <div class="row g-4">
                    <div class="col-12">
                        <?php
                        $view_file = "views/$page.php";
                        if (file_exists($view_file)) {
                            include $view_file;
                        } else {
                            include "views/404.php";
                        }
                        ?>
                    </div>
                </div>
            </div>
            
            <?php include 'components/footer.php'; ?>
        </div>
    </div>

    <!-- Include Cuti Modal Wizard for cuti page -->
    <?php if ($page === 'cuti'): ?>
        <?php include 'components/cuti_modal_wizard.php'; ?>
        <script>
        // Debug: Check if modal is loaded
        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('cutiModal');
            console.log('🔍 Cuti Modal loaded:', modal ? '✅ YES' : '❌ NO');
            console.log('🔍 submitCutiForm function exists:', typeof submitCutiForm === 'function' ? '✅ YES' : '❌ NO');
        });
        </script>
    <?php endif; ?>

    <!-- Include Lapangan Modal Wizard for lapangan page -->
    <?php if ($page === 'lapangan'): ?>
        <?php include 'components/lapangan_modal_wizard.php'; ?>
        <script>
        // Debug: Check if modal is loaded
        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('lapanganModal');
            console.log('🔍 Lapangan Modal loaded:', modal ? '✅ YES' : '❌ NO');
            console.log('🔍 submitLapanganForm function exists:', typeof submitLapanganForm === 'function' ? '✅ YES' : '❌ NO');
        });
        </script>
    <?php endif; ?>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="assets/js/app.js"></script>

    <!-- Sidebar Toggle Script -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const sidebar = document.getElementById('sidebar');
        const mobileHamburger = document.getElementById('mobileHamburgerBtn');
        const sidebarBackdrop = document.getElementById('sidebarBackdrop');

        if (mobileHamburger && sidebar) {
            mobileHamburger.addEventListener('click', function(e) {
                e.preventDefault();
                sidebar.classList.toggle('show');
                sidebarBackdrop.classList.toggle('show');
                document.body.style.overflow = sidebar.classList.contains('show') ? 'hidden' : '';
            });

            if (sidebarBackdrop) {
                sidebarBackdrop.addEventListener('click', function() {
                    sidebar.classList.remove('show');
                    sidebarBackdrop.classList.remove('show');
                    document.body.style.overflow = '';
                });
            }

            document.addEventListener('click', function(event) {
                if (window.innerWidth <= 991) {
                    if (!sidebar.contains(event.target) && !mobileHamburger.contains(event.target)) {
                        sidebar.classList.remove('show');
                        sidebarBackdrop.classList.remove('show');
                        document.body.style.overflow = '';
                    }
                }
            });

            const navItems = document.querySelectorAll('.sidebar-nav-item');
            navItems.forEach(item => {
                item.addEventListener('click', function() {
                    if (window.innerWidth <= 991) {
                        sidebar.classList.remove('show');
                        sidebarBackdrop.classList.remove('show');
                        document.body.style.overflow = '';
                    }
                });
            });
        }

        // Handle resize
        let resizeTimer;
        window.addEventListener('resize', function() {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(function() {
                if (window.innerWidth > 991) {
                    sidebar.classList.remove('show');
                    sidebarBackdrop.classList.remove('show');
                    document.body.style.overflow = '';
                }
            }, 250);
        });
    });
    </script>
</body>
</html>
<?php ob_end_flush(); ?>
