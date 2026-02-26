<!-- SIDEBAR HTML - Bootstrap 5 -->
<aside id="sidebar" class="sidebar position-fixed top-0 start-0 h-100 d-flex flex-column"
       style="width: 256px; z-index: 1040; background: linear-gradient(180deg, #1a1c3a 0%, #0d0e28 100%); transition: width 0.25s ease;">

    <!-- Logo -->
    <div class="px-3 py-3 border-bottom border-white/10 flex-shrink-0">
        <a href="?page=dashboard" class="d-flex align-items-center gap-2 text-decoration-none">
            <div class="logo-ayocuti flex-shrink-0">
                <span class="logo-text">Ayo</span><span class="logo-text-highlight">Cuti</span>
            </div>
        </a>
    </div>

    <!-- Navigation (Scrollable) -->
    <nav class="flex-grow-1 px-2 py-3 overflow-y-auto">
        <ul class="nav flex-column gap-1">
            <li class="nav-item">
                <a href="?page=dashboard" class="sidebar-nav-item d-flex align-items-center gap-3 py-2 px-3 rounded text-white text-decoration-none <?php echo ($page == 'dashboard') ? 'active' : ''; ?>">
                    <span class="material-symbols-outlined" style="font-size: 20px;">dashboard</span>
                    <span class="sidebar-text" style="font-size: 13px;">Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="?page=laporan" class="sidebar-nav-item d-flex align-items-center gap-3 py-2 px-3 rounded text-white text-decoration-none <?php echo ($page == 'laporan') ? 'active' : ''; ?>">
                    <span class="material-symbols-outlined" style="font-size: 20px;">assignment_add</span>
                    <span class="sidebar-text" style="font-size: 13px;">Laporan</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="?page=cuti" class="sidebar-nav-item d-flex align-items-center gap-3 py-2 px-3 rounded text-white text-decoration-none <?php echo ($page == 'cuti') ? 'active' : ''; ?>">
                    <span class="material-symbols-outlined" style="font-size: 20px;">event_available</span>
                    <span class="sidebar-text" style="font-size: 13px;">Cuti</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="?page=lapangan" class="sidebar-nav-item d-flex align-items-center gap-3 py-2 px-3 rounded text-white text-decoration-none <?php echo ($page == 'lapangan') ? 'active' : ''; ?>">
                    <span class="material-symbols-outlined" style="font-size: 20px;">work</span>
                    <span class="sidebar-text" style="font-size: 13px;">Lapangan</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="?page=kalender" class="sidebar-nav-item d-flex align-items-center gap-3 py-2 px-3 rounded text-white text-decoration-none <?php echo ($page == 'kalender') ? 'active' : ''; ?>">
                    <span class="material-symbols-outlined" style="font-size: 20px;">calendar_month</span>
                    <span class="sidebar-text" style="font-size: 13px;">Kalender</span>
                </a>
            </li>
            <?php if ($user['role'] == 'admin' || $user['role'] == 'atasan'): ?>
            <li class="nav-item">
                <a href="?page=approval" class="sidebar-nav-item d-flex align-items-center gap-3 py-2 px-3 rounded text-white text-decoration-none <?php echo ($page == 'approval') ? 'active' : ''; ?>">
                    <span class="material-symbols-outlined" style="font-size: 20px;">fact_check</span>
                    <span class="sidebar-text" style="font-size: 13px;">Approval</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if ($user['role'] == 'admin'): ?>
            <li class="nav-item">
                <a href="?page=users" class="sidebar-nav-item d-flex align-items-center gap-3 py-2 px-3 rounded text-white text-decoration-none <?php echo ($page == 'users') ? 'active' : ''; ?>">
                    <span class="material-symbols-outlined" style="font-size: 20px;">manage_accounts</span>
                    <span class="sidebar-text" style="font-size: 13px;">Users</span>
                </a>
            </li>
            <?php endif; ?>
        </ul>
    </nav>

    <!-- User Profile -->
    <div class="px-3 py-3 border-top border-white/10 flex-shrink-0">
        <div class="d-flex align-items-center gap-2">
            <img src="<?php echo htmlspecialchars(!empty($user['profile_photo']) ? $user['profile_photo'] : 'uploads/profile/default.png'); ?>"
                 alt="Profile" class="rounded-circle border border-primary flex-shrink-0" width="32" height="32" style="object-fit: cover;">
            <div class="flex-grow-1 min-width-0">
                <p class="mb-0 text-white fw-semibold sidebar-text text-truncate" style="font-size: 12px;">
                    <?php echo htmlspecialchars($user['name']); ?>
                </p>
                <small class="text-white-50 sidebar-text" style="font-size: 10px;">
                    <?php echo ucfirst($user['role']); ?>
                </small>
            </div>
        </div>
    </div>
</aside>

<!-- Sidebar Backdrop (Mobile) -->
<div id="sidebarBackdrop" class="sidebar-backdrop"></div>

<style>
/* ============================================
   SIDEBAR BACKDROP (Mobile Only)
   ============================================ */
.sidebar-backdrop {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    backdrop-filter: blur(5px);
    -webkit-backdrop-filter: blur(5px);
    z-index: 1039;
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.sidebar-backdrop.show {
    opacity: 1;
    visibility: visible;
}

/* ============================================
   AyoCuti Logo Styling - Modern & Cool
   ============================================ */
.logo-ayocuti {
    display: inline-flex;
    align-items: center;
    gap: 2px;
    padding: 8px 16px;
    background: linear-gradient(135deg, rgba(89, 92, 243, 0.2) 0%, rgba(89, 92, 243, 0.05) 100%);
    border: 2px solid rgba(89, 92, 243, 0.3);
    border-radius: 12px;
    position: relative;
    overflow: hidden;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.logo-ayocuti::before {
    content: '';
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: linear-gradient(
        45deg,
        transparent 30%,
        rgba(89, 92, 243, 0.1) 50%,
        transparent 70%
    );
    animation: shimmer 3s infinite;
}

@keyframes shimmer {
    0% { transform: translateX(-100%) rotate(45deg); }
    100% { transform: translateX(100%) rotate(45deg); }
}

.logo-ayocuti:hover {
    border-color: rgba(89, 92, 243, 0.6);
    box-shadow: 0 0 20px rgba(89, 92, 243, 0.4),
                inset 0 0 0 1px rgba(89, 92, 243, 0.1);
    transform: translateY(-2px);
}

.logo-text {
    font-size: 18px;
    font-weight: 800;
    color: white;
    letter-spacing: 0.5px;
    text-shadow: 0 2px 4px rgba(0,0,0,0.3);
    position: relative;
    z-index: 1;
}

.logo-text-highlight {
    font-size: 18px;
    font-weight: 900;
    background: linear-gradient(135deg, #595cf3 0%, #7b7ef8 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    letter-spacing: 0.5px;
    text-shadow: 0 2px 8px rgba(89, 92, 243, 0.5);
    position: relative;
    z-index: 1;
}

/* Mobile responsive */
@media (max-width: 991.98px) {
    .logo-text,
    .logo-text-highlight {
        font-size: 16px;
    }

    .logo-ayocuti {
        padding: 6px 12px;
    }
}

@media (max-width: 576px) {
    .logo-text,
    .logo-text-highlight {
        font-size: 14px;
    }

    .logo-ayocuti {
        padding: 5px 10px;
        border-radius: 10px;
    }
}

/* Sidebar mobile */
@media (max-width: 991.98px) {
    .sidebar {
        transform: translateX(-100%);
    }
    .sidebar.show {
        transform: translateX(0);
    }
    #page-content-wrapper {
        margin-left: 0 !important;
    }
}
</style>
