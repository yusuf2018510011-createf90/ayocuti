<?php
/**
 * Header Component - Bootstrap 5
 * BACKUP - Original Version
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
$nama  = htmlspecialchars($user['name'] ?? 'User', ENT_QUOTES | ENT_HTML5, 'UTF-8');
$role  = htmlspecialchars(ucfirst($user['role'] ?? 'member'), ENT_QUOTES | ENT_HTML5, 'UTF-8');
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
        $page_title = "Buat Laporan Dinas";
        break;
    case 'cuti':
        $page_title = in_array($user['role'] ?? '', ['admin', 'atasan']) ? "Manajemen Cuti Karyawan" : "Pengajuan Cuti";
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
        $page_title = "Kalender Libur Nasional";
        break;
    case 'settings':
        $page_title = "User Settings";
        break;
    case 'admin-settings':
        $page_title = "Signature Settings";
        break;
}
?>
<header class="header sticky-top py-2 py-md-3 px-3 px-md-4" style="background: rgba(13, 14, 40, 0.95); backdrop-filter: blur(10px); border-bottom: 1px solid rgba(255,255,255,0.1); z-index: 1030;">
    <div class="d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-2 gap-md-3">
            <!-- Hamburger Button - Mobile Only -->
            <button type="button" id="mobileHamburgerBtn" class="d-lg-none tap-target"
                    style="background: rgba(89,92,243,0.4); border: none; border-radius: 6px;
                           width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;
                           cursor: pointer; color: white; transition: background 0.2s; z-index: 1050;">
                <span class="material-symbols-outlined" style="font-size: 24px; user-select: none;">menu</span>
            </button>

            <div class="flex-grow-1 min-width-0">
                <h1 class="h4 text-white fw-bold mb-1 animate-fade-in text-truncate" style="max-width: calc(100vw - 200px);">
                    <?php echo $page_title; ?>
                </h1>
                <p class="text-white-50 small mb-0 d-none d-md-block text-truncate" style="max-width: 300px;">
                    <?php echo $nama; ?> • <span class="badge badge-primary badge-glow"><?php echo $role; ?></span>
                </p>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2 gap-md-3">
            <div class="d-none d-xl-flex align-items-center gap-2 px-3 py-2 glass-panel">
                <span class="material-symbols-outlined text-primary">calendar_today</span>
                <span class="text-white-50 small" id="currentDate"></span>
            </div>

            <?php if ($notificationCount > 0): ?>
            <div class="position-relative">
                <button class="btn btn-link text-white p-1 p-md-2 position-relative tap-target"
                        data-bs-toggle="dropdown"
                        aria-expanded="false">
                    <span class="material-symbols-outlined">notifications</span>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"
                          style="font-size: 0.65rem; min-width: 18px; height: 18px; display: flex; align-items: center; justify-content: center;">
                        <?php echo (int)$notificationCount; ?>
                    </span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end glass-panel border-0 shadow-lg animate-fade-in-down"
                    style="min-width: 280px; max-width: calc(100vw - 2rem); background: rgba(26, 27, 58, 0.98);">
                    <li class="px-3 py-2 border-bottom border-white/10">
                        <h6 class="mb-0 text-white fw-semibold">
                            <span class="material-symbols-outlined fs-6 align-middle">notifications_active</span>
                            Pending Approvals
                        </h6>
                    </li>
                    <li>
                        <a href="?page=approval" class="dropdown-item text-white-50 hover-white py-3">
                            <div class="d-flex align-items-center gap-3">
                                <span class="material-symbols-outlined text-warning">pending_actions</span>
                                <div>
                                    <p class="mb-0 small"><?php echo (int)$notificationCount; ?> pengajuan menunggu review</p>
                                </div>
                            </div>
                        </a>
                    </li>
                </ul>
            </div>
            <?php endif; ?>

            <div class="d-none d-md-flex align-items-center gap-2 px-3 py-2 glass-panel">
                <span class="position-relative">
                    <span class="d-inline-block rounded-circle bg-success"
                          style="width: 8px; height: 8px;"></span>
                </span>
                <span class="text-white-50 small fw-medium">Online</span>
            </div>

            <div class="dropdown" style="position: relative; z-index: 1000000;">
                <button class="btn btn-link p-0 border-0 tap-target"
                        type="button"
                        id="profileDropdown"
                        data-bs-toggle="dropdown"
                        aria-expanded="false"
                        style="position: relative; z-index: 1000000;">
                    <div class="position-relative">
                        <img src="<?php echo $photo; ?>"
                             alt="Profile Photo"
                             class="rounded-circle border border-primary shadow-glow"
                             width="36" height="36"
                             style="object-fit: cover;">
                        <span class="position-absolute bottom-0 end-0 bg-success border border-dark rounded-circle"
                              style="width: 8px; height: 8px;"></span>
                    </div>
                </button>
                <ul class="dropdown-menu dropdown-menu-end glass-panel border-0 shadow-lg animate-scale-in"
                    style="min-width: 200px; max-width: calc(100vw - 2rem); background: rgba(26, 27, 58, 0.98); z-index: 1000001; position: absolute;">
                    <li class="px-3 py-3 border-bottom border-white/10">
                        <p class="text-white fw-semibold mb-0 text-truncate" style="max-width: 180px;"><?php echo $nama; ?></p>
                        <small class="text-white-50"><?php echo $role; ?></small>
                    </li>
                    <li>
                        <a class="dropdown-item text-white-50 py-2 d-flex align-items-center gap-2" href="#" data-bs-toggle="modal" data-bs-target="#themeColorModal">
                            <span class="material-symbols-outlined fs-6">palette</span>
                            Theme Color
                        </a>
                    </li>
                    <?php if (($user['role'] ?? '') == 'admin'): ?>
                    <li>
                        <a class="dropdown-item text-white-50 py-2 d-flex align-items-center gap-2" href="?page=admin-settings">
                            <span class="material-symbols-outlined fs-6">signature</span>
                            Signature Settings (Admin)
                        </a>
                    </li>
                    <?php endif; ?>
                    <?php if (($user['role'] ?? '') != 'admin'): ?>
                    <li>
                        <a class="dropdown-item text-white-50 py-2 d-flex align-items-center gap-2" href="?page=settings">
                            <span class="material-symbols-outlined fs-6">signature</span>
                            Signature Settings
                        </a>
                    </li>
                    <?php endif; ?>
                    <li><hr class="dropdown-divider bg-white/10"></li>
                    <li>
                        <a class="dropdown-item text-danger py-2 d-flex align-items-center gap-2" href="logout.php">
                            <span class="material-symbols-outlined fs-6">logout</span>
                            Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</header>

<script>
function updateDate() {
    const now = new Date();
    const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
    const dateElement = document.getElementById('currentDate');
    if (dateElement) {
        dateElement.textContent = now.toLocaleDateString('id-ID', options);
    }
}
updateDate();

// Initialize Bootstrap Modal for Theme Color
document.addEventListener('DOMContentLoaded', function() {
    // Ensure theme color modal can be triggered
    const themeLink = document.querySelector('[data-bs-target="#themeColorModal"]');
    if (themeLink) {
        themeLink.addEventListener('click', function(e) {
            e.preventDefault();
            const modal = new bootstrap.Modal(document.getElementById('themeColorModal'));
            modal.show();
        });
    }
});
</script>

<?php if (($user['role'] ?? '') == 'admin'): ?>
<div id="toastContainer" class="position-fixed top-0 end-0 p-3" style="z-index: 9999;"></div>
<?php endif; ?>
