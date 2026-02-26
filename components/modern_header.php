<?php
/**
 * Modern Header Component
 * Super Modern & Fully Responsive Design
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/database.php';

$user = $_SESSION['user'] ?? null;

if (!$user) {
    header("Location: login.php");
    exit;
}

// Safe access to user data
$nama = htmlspecialchars($user['name'] ?? 'User', ENT_QUOTES | ENT_HTML5, 'UTF-8');
$role = htmlspecialchars(ucfirst($user['role'] ?? 'member'), ENT_QUOTES | ENT_HTML5, 'UTF-8');
$photo = !empty($user['profile_photo']) ? htmlspecialchars($user['profile_photo'], ENT_QUOTES | ENT_HTML5, 'UTF-8') : 'uploads/profile/default.png';

// Get notification count
$notificationCount = 0;
if (in_array($user['role'] ?? '', ['admin', 'atasan'])) {
    $notifQuery = $conn->query("SELECT COUNT(*) as count FROM cuti WHERE status='pending'");
    if ($notifQuery) {
        $notificationCount = (int)($notifQuery->fetch_assoc()['count'] ?? 0);
    }
}

// Get page title
$page = $_GET['page'] ?? 'dashboard';
$page_title = "Dashboard";

switch ($page) {
    case 'dashboard':
        $userFirstName = explode(' ', $user['name'] ?? 'User')[0];
        $page_title = "Selamat Datang, " . htmlspecialchars($userFirstName, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        break;
    case 'laporan':
        $page_title = "Laporan Dinas";
        break;
    case 'cuti':
        $page_title = in_array($user['role'] ?? '', ['admin', 'atasan']) ? "Manajemen Cuti" : "Cuti Saya";
        break;
    case 'lapangan':
        $page_title = in_array($user['role'] ?? '', ['admin', 'atasan']) ? "Lapangan Member" : "Lapangan Saya";
        break;
    case 'approval':
        $page_title = "Approval Cuti";
        break;
    case 'users':
        $page_title = "Manajemen User";
        break;
    case 'kalender':
        $page_title = "Kalender Libur";
        break;
    case 'settings':
        $page_title = "Pengaturan";
        break;
    case 'admin-settings':
        $page_title = "Signature Settings";
        break;
}
?>

<!-- Modern Header -->
<header class="modern-header">
    <div class="header-container">
        <!-- Left Section: Logo & Hamburger -->
        <div class="header-left">
            <!-- Mobile Hamburger -->
            <button class="hamburger-btn" id="mobileHamburgerBtn" aria-label="Toggle Menu">
                <span class="hamburger-line"></span>
                <span class="hamburger-line"></span>
                <span class="hamburger-line"></span>
            </button>
            
            <!-- Logo -->
            <div class="logo-section">
                <div class="logo-icon">
                    <span class="logo-text-ayo">Ayo</span><span class="logo-text-cuti">Cuti</span>
                </div>
            </div>
        </div>
        
        <!-- Center Section: Page Title (Desktop) -->
        <div class="header-center">
            <h1 class="page-title">
                <span class="material-symbols-outlined title-icon">dashboard</span>
                <?php echo $page_title; ?>
            </h1>
        </div>
        
        <!-- Right Section: User Actions -->
        <div class="header-right">
            <!-- Notifications -->
            <?php if ($notificationCount > 0): ?>
            <div class="header-action notification-dropdown">
                <button class="action-btn notification-btn" aria-label="Notifications">
                    <span class="material-symbols-outlined">notifications</span>
                    <span class="notification-badge"><?php echo $notificationCount; ?></span>
                </button>
                <div class="dropdown-menu notification-menu">
                    <div class="dropdown-header">
                        <span class="material-symbols-outlined">pending_actions</span>
                        <span>Pending Approvals</span>
                    </div>
                    <a href="?page=approval" class="dropdown-item">
                        <span class="material-symbols-outlined">assignment</span>
                        <span><?php echo $notificationCount; ?> pengajuan menunggu</span>
                    </a>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Online Status -->
            <div class="header-action online-status">
                <span class="status-indicator"></span>
                <span class="status-text d-none d-lg-inline">Online</span>
            </div>
            
            <!-- User Profile Dropdown -->
            <div class="header-action user-dropdown">
                <button class="user-btn" aria-label="User Menu">
                    <img src="<?php echo $photo; ?>" alt="Profile" class="user-avatar">
                    <span class="user-name d-none d-xl-inline"><?php echo explode(' ', $nama)[0]; ?></span>
                    <span class="material-symbols-outlined chevron-icon">expand_more</span>
                </button>
                <div class="dropdown-menu user-menu">
                    <div class="dropdown-header user-info">
                        <img src="<?php echo $photo; ?>" alt="Profile" class="user-avatar-large">
                        <div class="user-details">
                            <div class="user-name"><?php echo $nama; ?></div>
                            <div class="user-role"><?php echo $role; ?></div>
                        </div>
                    </div>
                    <a href="?page=settings" class="dropdown-item">
                        <span class="material-symbols-outlined">settings</span>
                        <span>Settings</span>
                    </a>
                    <?php if (($user['role'] ?? '') == 'admin'): ?>
                    <a href="?page=admin-settings" class="dropdown-item">
                        <span class="material-symbols-outlined">signature</span>
                        <span>Signature Settings</span>
                    </a>
                    <?php endif; ?>
                    <div class="dropdown-divider"></div>
                    <a href="logout.php" class="dropdown-item text-danger">
                        <span class="material-symbols-outlined">logout</span>
                        <span>Logout</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</header>

<style>
/* ========== MODERN HEADER STYLES ========== */
.modern-header {
    position: sticky;
    top: 0;
    z-index: 1000;
    background: linear-gradient(135deg, rgba(13, 14, 40, 0.98) 0%, rgba(26, 27, 58, 0.95) 100%);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    box-shadow: 0 4px 30px rgba(0, 0, 0, 0.3);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.header-container {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0.75rem 1.5rem;
    max-width: 100%;
    margin: 0 auto;
}

/* ========== LEFT SECTION ========== */
.header-left {
    display: flex;
    align-items: center;
    gap: 1rem;
    flex: 0 0 auto;
}

/* Hamburger Button */
.hamburger-btn {
    display: none;
    flex-direction: column;
    justify-content: center;
    gap: 4px;
    width: 40px;
    height: 40px;
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 10px;
    cursor: pointer;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    padding: 0;
}

.hamburger-btn:hover {
    background: rgba(89, 92, 243, 0.2);
    border-color: rgba(89, 92, 243, 0.5);
    transform: scale(1.05);
}

.hamburger-line {
    width: 20px;
    height: 2px;
    background: linear-gradient(90deg, #595cf3, #7b7ef8);
    border-radius: 2px;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.hamburger-btn.active .hamburger-line:nth-child(1) {
    transform: translateY(6px) rotate(45deg);
}

.hamburger-btn.active .hamburger-line:nth-child(2) {
    opacity: 0;
}

.hamburger-btn.active .hamburger-line:nth-child(3) {
    transform: translateY(-6px) rotate(-45deg);
}

/* Logo */
.logo-section {
    display: flex;
    align-items: center;
}

.logo-icon {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 8px 16px;
    background: linear-gradient(135deg, rgba(89, 92, 243, 0.2) 0%, rgba(89, 92, 243, 0.1) 100%);
    border: 2px solid rgba(89, 92, 243, 0.4);
    border-radius: 16px;
    position: relative;
    overflow: hidden;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.logo-icon::before {
    content: '';
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle, rgba(89, 92, 243, 0.3) 0%, transparent 70%);
    animation: pulse 3s ease-in-out infinite;
}

@keyframes pulse {
    0%, 100% { transform: scale(1); opacity: 0.5; }
    50% { transform: scale(1.1); opacity: 0.8; }
}

.logo-text-ayo {
    font-size: 24px;
    font-weight: 800;
    color: white;
    letter-spacing: 1px;
    text-shadow: 0 2px 8px rgba(0, 0, 0, 0.4);
    position: relative;
    z-index: 1;
}

.logo-text-cuti {
    font-size: 24px;
    font-weight: 900;
    background: linear-gradient(135deg, #595cf3 0%, #7b7ef8 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    letter-spacing: 1px;
    text-shadow: 0 2px 12px rgba(89, 92, 243, 0.6);
    position: relative;
    z-index: 1;
}

/* ========== CENTER SECTION ========== */
.header-center {
    flex: 1 1 auto;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 0 2rem;
}

.page-title {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    color: white;
    font-size: 1.25rem;
    font-weight: 700;
    margin: 0;
    text-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
}

.title-icon {
    color: #595cf3;
    font-size: 1.5rem;
}

/* ========== RIGHT SECTION ========== */
.header-right {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    flex: 0 0 auto;
}

.header-action {
    position: relative;
}

.action-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 44px;
    height: 44px;
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 12px;
    cursor: pointer;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    padding: 0;
}

.action-btn:hover {
    background: rgba(89, 92, 243, 0.2);
    border-color: rgba(89, 92, 243, 0.5);
    transform: translateY(-2px);
}

.action-btn .material-symbols-outlined {
    color: #595cf3;
    font-size: 1.25rem;
}

/* Notification Badge */
.notification-badge {
    position: absolute;
    top: -4px;
    right: -4px;
    min-width: 20px;
    height: 20px;
    padding: 0 6px;
    background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
    border: 2px solid rgba(13, 14, 40, 0.9);
    border-radius: 10px;
    color: white;
    font-size: 11px;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 2px 8px rgba(239, 68, 68, 0.4);
}

/* Online Status */
.online-status {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 1rem;
    background: rgba(16, 185, 129, 0.15);
    border: 1px solid rgba(16, 185, 129, 0.3);
    border-radius: 20px;
}

.status-indicator {
    width: 10px;
    height: 10px;
    background: #10b981;
    border-radius: 50%;
    animation: pulse-dot 2s ease-in-out infinite;
}

@keyframes pulse-dot {
    0%, 100% { opacity: 1; transform: scale(1); }
    50% { opacity: 0.5; transform: scale(1.2); }
}

.status-text {
    color: #10b981;
    font-size: 13px;
    font-weight: 600;
}

/* User Button */
.user-btn {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.375rem 0.75rem 0.375rem 0.375rem;
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 25px;
    cursor: pointer;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.user-btn:hover {
    background: rgba(89, 92, 243, 0.2);
    border-color: rgba(89, 92, 243, 0.5);
    transform: translateY(-2px);
}

.user-avatar {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid rgba(89, 92, 243, 0.5);
    box-shadow: 0 2px 8px rgba(89, 92, 243, 0.4);
}

.user-name {
    color: white;
    font-size: 14px;
    font-weight: 600;
}

.chevron-icon {
    color: rgba(255, 255, 255, 0.6);
    font-size: 18px;
    transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.user-btn:hover .chevron-icon {
    transform: rotate(180deg);
    color: #595cf3;
}

/* ========== DROPDOWN MENUS ========== */
.dropdown-menu {
    position: absolute;
    top: calc(100% + 10px);
    right: 0;
    min-width: 280px;
    background: linear-gradient(145deg, rgba(26, 27, 58, 0.98) 0%, rgba(13, 14, 40, 0.98) 100%);
    backdrop-filter: blur(20px);
    border: 1px solid rgba(89, 92, 243, 0.3);
    border-radius: 16px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.5);
    opacity: 0;
    visibility: hidden;
    transform: translateY(-10px);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    z-index: 1001;
    overflow: hidden;
}

.header-action:hover .dropdown-menu,
.user-dropdown:hover .dropdown-menu {
    opacity: 1;
    visibility: visible;
    transform: translateY(0);
}

.dropdown-header {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 1rem 1.25rem;
    background: rgba(89, 92, 243, 0.15);
    border-bottom: 1px solid rgba(89, 92, 243, 0.2);
    color: white;
    font-weight: 600;
    font-size: 14px;
}

.dropdown-header .material-symbols-outlined {
    color: #595cf3;
    font-size: 18px;
}

.dropdown-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.875rem 1.25rem;
    color: rgba(255, 255, 255, 0.8);
    text-decoration: none;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    font-size: 14px;
}

.dropdown-item:hover {
    background: rgba(89, 92, 243, 0.15);
    color: white;
    padding-left: 1.5rem;
}

.dropdown-item .material-symbols-outlined {
    color: #595cf3;
    font-size: 18px;
    transition: transform 0.2s cubic-bezier(0.4, 0, 0.2, 1);
}

.dropdown-item:hover .material-symbols-outlined {
    transform: scale(1.1);
}

.dropdown-item.text-danger {
    color: #ef4444;
}

.dropdown-item.text-danger:hover {
    background: rgba(239, 68, 68, 0.15);
}

.dropdown-item.text-danger .material-symbols-outlined {
    color: #ef4444;
}

.dropdown-divider {
    height: 1px;
    background: rgba(255, 255, 255, 0.1);
    margin: 0.5rem 0;
}

/* User Info in Dropdown */
.user-info {
    flex-direction: column;
    align-items: flex-start;
    background: linear-gradient(135deg, rgba(89, 92, 243, 0.2) 0%, rgba(89, 92, 243, 0.1) 100%);
}

.user-avatar-large {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid rgba(89, 92, 243, 0.5);
}

.user-details {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.user-details .user-name {
    font-size: 15px;
    font-weight: 700;
}

.user-details .user-role {
    font-size: 12px;
    color: rgba(255, 255, 255, 0.6);
    font-weight: 500;
}

/* Notification Menu */
.notification-menu {
    min-width: 300px;
}

.notification-menu .dropdown-item {
    cursor: pointer;
}

/* ========== RESPONSIVE STYLES ========== */

/* Tablet & Mobile (max-width: 1024px) */
@media (max-width: 1024px) {
    .header-container {
        padding: 0.75rem 1rem;
    }
    
    .header-center {
        display: none;
    }
    
    .page-title {
        font-size: 1.125rem;
    }
    
    .user-name {
        display: none;
    }
    
    .status-text {
        display: none;
    }
    
    .online-status {
        padding: 0.5rem;
    }
}

/* Mobile (max-width: 768px) */
@media (max-width: 768px) {
    .hamburger-btn {
        display: flex;
    }
    
    .logo-icon {
        padding: 6px 12px;
    }
    
    .logo-text-ayo,
    .logo-text-cuti {
        font-size: 20px;
    }
    
    .header-container {
        padding: 0.5rem 0.75rem;
    }
    
    .header-right {
        gap: 0.5rem;
    }
    
    .action-btn {
        width: 40px;
        height: 40px;
    }
    
    .user-avatar {
        width: 32px;
        height: 32px;
    }
    
    .dropdown-menu {
        position: fixed;
        top: auto;
        bottom: 0;
        left: 0;
        right: 0;
        min-width: 100%;
        border-radius: 20px 20px 0 0;
        transform: translateY(100%);
    }
    
    .header-action:hover .dropdown-menu,
    .user-dropdown:hover .dropdown-menu {
        transform: translateY(0);
    }
    
    .notification-menu {
        min-width: 100%;
    }
}

/* Small Mobile (max-width: 480px) */
@media (max-width: 480px) {
    .logo-text-ayo,
    .logo-text-cuti {
        font-size: 18px;
    }
    
    .logo-icon {
        padding: 4px 10px;
    }
    
    .notification-badge {
        min-width: 18px;
        height: 18px;
        font-size: 10px;
    }
}

/* ========== SCROLL EFFECT ========== */
.modern-header.scrolled {
    background: linear-gradient(135deg, rgba(13, 14, 40, 0.99) 0%, rgba(26, 27, 58, 0.98) 100%);
    box-shadow: 0 8px 40px rgba(0, 0, 0, 0.4);
}
</style>

<script>
// Header scroll effect
let lastScroll = 0;
const header = document.querySelector('.modern-header');

window.addEventListener('scroll', () => {
    const currentScroll = window.pageYOffset;
    
    if (currentScroll > 50) {
        header.classList.add('scrolled');
    } else {
        header.classList.remove('scrolled');
    }
    
    lastScroll = currentScroll;
});

// Mobile hamburger toggle
const hamburgerBtn = document.getElementById('mobileHamburgerBtn');
const sidebar = document.getElementById('sidebar');
const sidebarBackdrop = document.getElementById('sidebarBackdrop');

if (hamburgerBtn && sidebar) {
    hamburgerBtn.addEventListener('click', () => {
        hamburgerBtn.classList.toggle('active');
        sidebar.classList.toggle('show');
        if (sidebarBackdrop) {
            sidebarBackdrop.classList.toggle('show');
        }
        document.body.style.overflow = sidebar.classList.contains('show') ? 'hidden' : '';
    });
}

// Close sidebar when clicking backdrop
if (sidebarBackdrop && sidebar) {
    sidebarBackdrop.addEventListener('click', () => {
        sidebar.classList.remove('show');
        sidebarBackdrop.classList.remove('show');
        if (hamburgerBtn) {
            hamburgerBtn.classList.remove('active');
        }
        document.body.style.overflow = '';
    });
}

// Close dropdowns on mobile when clicking outside
document.addEventListener('click', (e) => {
    if (window.innerWidth <= 768) {
        const dropdowns = document.querySelectorAll('.dropdown-menu');
        dropdowns.forEach(dropdown => {
            if (!dropdown.contains(e.target) && !e.target.closest('.header-action')) {
                dropdown.style.opacity = '0';
                dropdown.style.visibility = 'hidden';
            }
        });
    }
});
</script>
