<?php
/**
 * Modern Sidebar Component
 * Super Modern & Fully Responsive Design
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$user = $_SESSION['user'] ?? null;
$page = $_GET['page'] ?? 'dashboard';
$userRole = $user['role'] ?? 'member';

// Define menu items
$menuItems = [
    'dashboard' => ['icon' => 'dashboard', 'label' => 'Dashboard', 'roles' => ['admin', 'atasan', 'member']],
    'laporan' => ['icon' => 'description', 'label' => 'Laporan Dinas', 'roles' => ['admin', 'atasan', 'member']],
    'cuti' => ['icon' => 'event_available', 'label' => 'Cuti', 'roles' => ['admin', 'atasan', 'member']],
    'lapangan' => ['icon' => 'work', 'label' => 'Lapangan', 'roles' => ['admin', 'atasan', 'member']],
    'approval' => ['icon' => 'fact_check', 'label' => 'Approval', 'roles' => ['admin', 'atasan']],
    'users' => ['icon' => 'manage_accounts', 'label' => 'Users', 'roles' => ['admin']],
    'kalender' => ['icon' => 'calendar_month', 'label' => 'Kalender', 'roles' => ['admin', 'atasan', 'member']],
];
?>

<!-- Modern Sidebar -->
<aside class="modern-sidebar" id="sidebar">
    <!-- Sidebar Header -->
    <div class="sidebar-header">
        <div class="sidebar-logo">
            <span class="logo-text-ayo">Ayo</span><span class="logo-text-cuti">Cuti</span>
        </div>
        <button class="sidebar-close-btn" id="sidebarCloseBtn" aria-label="Close Menu">
            <span class="material-symbols-outlined">close</span>
        </button>
    </div>
    
    <!-- User Info Card -->
    <div class="sidebar-user-card">
        <img src="<?php echo !empty($user['profile_photo']) ? htmlspecialchars($user['profile_photo'], ENT_QUOTES | ENT_HTML5, 'UTF-8') : 'uploads/profile/default.png'; ?>" 
             alt="Profile" 
             class="user-avatar-sidebar">
        <div class="user-info-sidebar">
            <div class="user-name-sidebar"><?php echo htmlspecialchars(explode(' ', $user['name'] ?? 'User')[0], ENT_QUOTES | ENT_HTML5, 'UTF-8'); ?></div>
            <div class="user-role-sidebar"><?php echo htmlspecialchars(ucfirst($user['role'] ?? 'member'), ENT_QUOTES | ENT_HTML5, 'UTF-8'); ?></div>
        </div>
    </div>
    
    <!-- Navigation Menu -->
    <nav class="sidebar-nav">
        <div class="nav-section">
            <div class="nav-section-title">Main Menu</div>
            <?php foreach ($menuItems as $key => $item): ?>
                <?php if (in_array($userRole, $item['roles'])): ?>
                <a href="?page=<?php echo $key; ?>" 
                   class="nav-item <?php echo $page === $key ? 'active' : ''; ?>"
                   data-page="<?php echo $key; ?>">
                    <span class="material-symbols-outlined nav-icon"><?php echo $item['icon']; ?></span>
                    <span class="nav-label"><?php echo $item['label']; ?></span>
                    <?php if ($key === 'approval' && isset($notificationCount) && $notificationCount > 0): ?>
                    <span class="nav-badge"><?php echo $notificationCount; ?></span>
                    <?php endif; ?>
                </a>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
        
        <div class="nav-section">
            <div class="nav-section-title">Settings</div>
            <a href="?page=settings" class="nav-item <?php echo $page === 'settings' ? 'active' : ''; ?>">
                <span class="material-symbols-outlined nav-icon">settings</span>
                <span class="nav-label">Settings</span>
            </a>
            <?php if ($userRole === 'admin'): ?>
            <a href="?page=admin-settings" class="nav-item <?php echo $page === 'admin-settings' ? 'active' : ''; ?>">
                <span class="material-symbols-outlined nav-icon">signature</span>
                <span class="nav-label">Signature</span>
            </a>
            <?php endif; ?>
        </div>
    </nav>
    
    <!-- Sidebar Footer -->
    <div class="sidebar-footer">
        <a href="logout.php" class="logout-btn">
            <span class="material-symbols-outlined">logout</span>
            <span class="logout-label">Logout</span>
        </a>
    </div>
</aside>

<!-- Sidebar Backdrop -->
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>

<style>
/* ========== MODERN SIDEBAR STYLES ========== */
.modern-sidebar {
    position: fixed;
    top: 0;
    left: 0;
    width: 280px;
    height: 100vh;
    background: linear-gradient(180deg, rgba(13, 14, 40, 0.98) 0%, rgba(26, 27, 58, 0.98) 100%);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border-right: 1px solid rgba(89, 92, 243, 0.2);
    box-shadow: 4px 0 30px rgba(0, 0, 0, 0.4);
    z-index: 1001;
    display: flex;
    flex-direction: column;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    overflow: hidden;
}

/* Sidebar Header */
.sidebar-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 1.5rem;
    border-bottom: 1px solid rgba(89, 92, 243, 0.2);
    background: rgba(89, 92, 243, 0.05);
}

.sidebar-logo {
    display: flex;
    align-items: center;
    gap: 4px;
}

.sidebar-logo .logo-text-ayo {
    font-size: 22px;
    font-weight: 800;
    color: white;
    letter-spacing: 1px;
}

.sidebar-logo .logo-text-cuti {
    font-size: 22px;
    font-weight: 900;
    background: linear-gradient(135deg, #595cf3 0%, #7b7ef8 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.sidebar-close-btn {
    display: none;
    width: 36px;
    height: 36px;
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 10px;
    cursor: pointer;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    padding: 0;
}

.sidebar-close-btn:hover {
    background: rgba(239, 68, 68, 0.2);
    border-color: rgba(239, 68, 68, 0.5);
    transform: scale(1.05);
}

.sidebar-close-btn .material-symbols-outlined {
    color: #ef4444;
    font-size: 20px;
}

/* User Info Card */
.sidebar-user-card {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1.5rem;
    background: linear-gradient(135deg, rgba(89, 92, 243, 0.15) 0%, rgba(89, 92, 243, 0.1) 100%);
    border-bottom: 1px solid rgba(89, 92, 243, 0.2);
    margin: 0;
}

.user-avatar-sidebar {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid rgba(89, 92, 243, 0.5);
    box-shadow: 0 4px 15px rgba(89, 92, 243, 0.4);
}

.user-info-sidebar {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.user-name-sidebar {
    color: white;
    font-size: 15px;
    font-weight: 700;
}

.user-role-sidebar {
    color: rgba(255, 255, 255, 0.6);
    font-size: 12px;
    font-weight: 500;
    text-transform: capitalize;
}

/* Navigation Menu */
.sidebar-nav {
    flex: 1;
    overflow-y: auto;
    padding: 1rem 0;
}

.nav-section {
    margin-bottom: 1.5rem;
}

.nav-section-title {
    padding: 0.5rem 1.5rem;
    color: rgba(255, 255, 255, 0.4);
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 0.5rem;
}

.nav-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.875rem 1.5rem;
    color: rgba(255, 255, 255, 0.7);
    text-decoration: none;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    font-size: 14px;
    font-weight: 500;
}

.nav-item::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 3px;
    background: linear-gradient(180deg, #595cf3, #7b7ef8);
    border-radius: 0 3px 3px 0;
    opacity: 0;
    transition: opacity 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.nav-item:hover {
    background: rgba(89, 92, 243, 0.15);
    color: white;
    padding-left: 1.75rem;
}

.nav-item:hover::before {
    opacity: 1;
}

.nav-item.active {
    background: linear-gradient(90deg, rgba(89, 92, 243, 0.25) 0%, rgba(89, 92, 243, 0.1) 100%);
    color: white;
    padding-left: 1.75rem;
}

.nav-item.active::before {
    opacity: 1;
}

.nav-icon {
    color: #595cf3;
    font-size: 20px;
    transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.nav-item:hover .nav-icon,
.nav-item.active .nav-icon {
    transform: scale(1.1);
    color: #7b7ef8;
}

.nav-label {
    flex: 1;
}

.nav-badge {
    min-width: 20px;
    height: 20px;
    padding: 0 6px;
    background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
    border-radius: 10px;
    color: white;
    font-size: 11px;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 2px 8px rgba(239, 68, 68, 0.4);
}

/* Sidebar Footer */
.sidebar-footer {
    padding: 1rem 1.5rem;
    border-top: 1px solid rgba(89, 92, 243, 0.2);
    background: rgba(89, 92, 243, 0.05);
}

.logout-btn {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.875rem 1rem;
    background: linear-gradient(135deg, rgba(239, 68, 68, 0.2) 0%, rgba(239, 68, 68, 0.1) 100%);
    border: 1px solid rgba(239, 68, 68, 0.3);
    border-radius: 12px;
    color: #ef4444;
    text-decoration: none;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    font-size: 14px;
    font-weight: 600;
}

.logout-btn:hover {
    background: linear-gradient(135deg, rgba(239, 68, 68, 0.3) 0%, rgba(239, 68, 68, 0.2) 100%);
    border-color: rgba(239, 68, 68, 0.5);
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(239, 68, 68, 0.3);
}

.logout-btn .material-symbols-outlined {
    font-size: 20px;
}

/* Sidebar Backdrop */
.sidebar-backdrop {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.7);
    backdrop-filter: blur(5px);
    -webkit-backdrop-filter: blur(5px);
    z-index: 1000;
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.sidebar-backdrop.show {
    opacity: 1;
    visibility: visible;
}

/* ========== RESPONSIVE STYLES ========== */

/* Tablet & Mobile (max-width: 1024px) */
@media (max-width: 1024px) {
    .modern-sidebar {
        transform: translateX(-100%);
    }
    
    .modern-sidebar.show {
        transform: translateX(0);
    }
    
    .sidebar-close-btn {
        display: flex;
    }
}

/* Mobile (max-width: 768px) */
@media (max-width: 768px) {
    .modern-sidebar {
        width: 100%;
        max-width: 300px;
    }
    
    .sidebar-user-card {
        padding: 1.25rem;
    }
    
    .user-avatar-sidebar {
        width: 45px;
        height: 45px;
    }
    
    .nav-item {
        padding: 0.75rem 1.25rem;
    }
    
    .nav-item:hover,
    .nav-item.active {
        padding-left: 1.5rem;
    }
}

/* Small Mobile (max-width: 480px) */
@media (max-width: 480px) {
    .sidebar-logo .logo-text-ayo,
    .sidebar-logo .logo-text-cuti {
        font-size: 18px;
    }
    
    .sidebar-header {
        padding: 1rem;
    }
    
    .sidebar-user-card {
        padding: 1rem;
    }
    
    .user-avatar-sidebar {
        width: 40px;
        height: 40px;
    }
    
    .user-name-sidebar {
        font-size: 14px;
    }
    
    .nav-section-title {
        padding: 0.5rem 1rem;
        font-size: 10px;
    }
    
    .nav-item {
        padding: 0.625rem 1rem;
        font-size: 13px;
    }
    
    .logout-btn {
        padding: 0.75rem 0.875rem;
        font-size: 13px;
    }
}

/* ========== SCROLLBAR STYLES ========== */
.sidebar-nav::-webkit-scrollbar {
    width: 6px;
}

.sidebar-nav::-webkit-scrollbar-track {
    background: rgba(255, 255, 255, 0.05);
}

.sidebar-nav::-webkit-scrollbar-thumb {
    background: rgba(89, 92, 243, 0.5);
    border-radius: 3px;
}

.sidebar-nav::-webkit-scrollbar-thumb:hover {
    background: rgba(89, 92, 243, 0.8);
}
</style>

<script>
// Close sidebar when clicking nav item on mobile
document.querySelectorAll('.nav-item').forEach(item => {
    item.addEventListener('click', () => {
        if (window.innerWidth <= 1024) {
            const sidebar = document.getElementById('sidebar');
            const backdrop = document.getElementById('sidebarBackdrop');
            const hamburger = document.getElementById('mobileHamburgerBtn');
            
            sidebar.classList.remove('show');
            backdrop.classList.remove('show');
            if (hamburger) {
                hamburger.classList.remove('active');
            }
            document.body.style.overflow = '';
        }
    });
});
</script>
