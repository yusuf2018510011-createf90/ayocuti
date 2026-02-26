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
$role = $user['role'];

// Only admin can access
if ($role != 'admin') {
    header("Location: index.php?page=dashboard");
    exit;
}

// Get all users
$users = $conn->query("SELECT * FROM users ORDER BY role ASC, name ASC");

// Get stats
$totalUsers = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'] ?? 0;
$adminCount = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'")->fetch_assoc()['count'] ?? 0;
$atasanCount = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'atasan'")->fetch_assoc()['count'] ?? 0;
$memberCount = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'member'")->fetch_assoc()['count'] ?? 0;
?>

<div class="glass-panel rounded-4 p-4 animate-fade-in-up">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h2 class="text-white fw-bold mb-0 d-flex align-items-center gap-2">
            <span class="material-symbols-outlined text-primary">manage_accounts</span>
            Manajemen User
        </h2>
        <button type="button" class="btn btn-primary" onclick="resetForm()">
            <span class="material-symbols-outlined align-middle fs-6">add</span>
            Tambah User
        </button>
    </div>

    <!-- Stats -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <div class="card-stat stat-card">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-white-50 mb-1 small text-uppercase">Total Users</p>
                        <h3 class="text-white fw-bold mb-0"><?php echo $totalUsers; ?></h3>
                    </div>
                    <div class="bg-primary/20 p-3 rounded-3">
                        <span class="material-symbols-outlined text-primary fs-3">people</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card-stat stat-card">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-white-50 mb-1 small text-uppercase">Admins</p>
                        <h3 class="text-info fw-bold mb-0"><?php echo $adminCount; ?></h3>
                    </div>
                    <div class="bg-info/20 p-3 rounded-3">
                        <span class="material-symbols-outlined text-info fs-3">admin_panel_settings</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card-stat stat-card">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-white-50 mb-1 small text-uppercase">Atasan</p>
                        <h3 class="text-warning fw-bold mb-0"><?php echo $atasanCount; ?></h3>
                    </div>
                    <div class="bg-warning/20 p-3 rounded-3">
                        <span class="material-symbols-outlined text-warning fs-3">supervisor_account</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card-stat stat-card">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-white-50 mb-1 small text-uppercase">Members</p>
                        <h3 class="text-success fw-bold mb-0"><?php echo $memberCount; ?></h3>
                    </div>
                    <div class="bg-success/20 p-3 rounded-3">
                        <span class="material-symbols-outlined text-success fs-3">person</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Search Bar -->
    <div class="mb-4">
        <div class="input-group" style="max-width: 400px;">
            <span class="input-group-text bg-white/5 border-white/10 text-white-50">
                <span class="material-symbols-outlined fs-6">search</span>
            </span>
            <input type="text"
                   id="searchInput"
                   class="form-control form-control-custom"
                   placeholder="Cari user..."
                   onkeyup="searchUser()">
        </div>
    </div>

    <!-- Users Table -->
    <div class="table-responsive">
        <table class="table-custom" id="usersTable">
            <thead>
                <tr>
                    <th class="text-white-50">User</th>
                    <th class="text-white-50">Username</th>
                    <th class="text-white-50">Password</th>
                    <th class="text-white-50">NIK</th>
                    <th class="text-white-50">Departemen</th>
                    <th class="text-white-50">Jabatan</th>
                    <th class="text-white-50">Join Date</th>
                    <th class="text-white-50 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody id="usersTableBody">
                <?php
                if ($users && $users->num_rows > 0):
                    while ($u = $users->fetch_assoc()):
                ?>
                <tr class="animate-fade-in" data-name="<?php echo strtolower(htmlspecialchars($u['name'])); ?>" data-username="<?php echo strtolower(htmlspecialchars($u['username'])); ?>">
                    <td>
                        <div class="d-flex align-items-center gap-3">
                            <img src="<?php echo htmlspecialchars($u['profile_photo'] ?? 'uploads/profile/default.png'); ?>"
                                 class="rounded-circle" width="40" height="40" style="object-fit: cover;"
                                 onerror="this.src='uploads/profile/default.png'">
                            <div>
                                <p class="text-white fw-medium mb-0"><?php echo htmlspecialchars($u['name']); ?></p>
                                <small class="text-white-50"><?php echo htmlspecialchars($u['role']); ?></small>
                            </div>
                        </div>
                    </td>
                    <td class="text-white fw-medium"><?php echo htmlspecialchars($u['username']); ?></td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <code class="text-warning" style="background: rgba(245,158,11,0.2); padding: 4px 8px; border-radius: 4px; font-size: 12px;">
                                <?php echo htmlspecialchars($u['password']); ?>
                            </code>
                            <button type="button" 
                                    class="btn btn-sm btn-link text-white-50 p-0"
                                    onclick="copyPassword('<?php echo addslashes(htmlspecialchars($u['password'])); ?>')"
                                    title="Copy password">
                                <span class="material-symbols-outlined fs-6">content_copy</span>
                            </button>
                        </div>
                    </td>
                    <td class="text-white-50"><?php echo htmlspecialchars($u['nik'] ?? '-'); ?></td>
                    <td class="text-white-50"><?php echo htmlspecialchars($u['department'] ?? '-'); ?></td>
                    <td>
                        <span class="badge badge-primary badge-glow" style="font-size: 11px;">
                            <?php echo htmlspecialchars($u['jabatan'] ?? '-'); ?>
                        </span>
                    </td>
                    <td class="text-white-50">
                        <?php echo $u['join_date'] ? date('d M Y', strtotime($u['join_date'])) : '-'; ?>
                    </td>
                    <td class="text-center">
                        <button type="button"
                                onclick="editUser(<?php echo $u['id']; ?>, '<?php echo addslashes(htmlspecialchars($u['name'])); ?>', '<?php echo addslashes(htmlspecialchars($u['username'])); ?>', '<?php echo addslashes(htmlspecialchars($u['password'])); ?>', '<?php echo $u['role']; ?>', '<?php echo addslashes(htmlspecialchars($u['nik'] ?? '')); ?>', '<?php echo addslashes(htmlspecialchars($u['department'] ?? '')); ?>', '<?php echo addslashes(htmlspecialchars($u['jabatan'] ?? '')); ?>', '<?php echo $u['join_date'] ?? ''; ?>', '<?php echo addslashes(htmlspecialchars($u['phone'] ?? '')); ?>', '<?php echo addslashes(htmlspecialchars($u['address'] ?? '')); ?>', '<?php echo addslashes(htmlspecialchars($u['profile_photo'] ?? '')); ?>')"
                                class="btn btn-sm btn-link text-primary"
                                title="Edit User">
                            <span class="material-symbols-outlined fs-6">edit</span>
                        </button>
                        <?php if ($u['id'] != $user['id']): ?>
                        <button type="button"
                                onclick="confirmDelete(<?php echo $u['id']; ?>, '<?php echo addslashes(htmlspecialchars($u['name'])); ?>')"
                                class="btn btn-sm btn-link text-danger"
                                title="Delete User">
                            <span class="material-symbols-outlined fs-6">delete</span>
                        </button>
                        <?php else: ?>
                        <span class="text-white-50 small" title="Cannot delete yourself">-</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php
                    endwhile;
                else:
                ?>
                <tr>
                    <td colspan="8" class="text-center text-white-50 py-5">
                        <span class="material-symbols-outlined fs-1 d-block mb-2">person_off</span>
                        Belum ada user
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.7); backdrop-filter:blur(5px); z-index:-1; align-items:center; justify-content:center; opacity:0; transition:opacity 0.3s ease; overflow-y: auto; padding: 1rem;">
    <div style="background:linear-gradient(145deg, #1a1b3a 0%, #0a0b1e 100%); border:1px solid rgba(255,255,255,0.1); border-radius:1rem; width:100%; max-width:min(450px, 95vw); max-height:min(90vh, calc(100vh - 2rem)); box-shadow:0 25px 50px rgba(0,0,0,0.5); margin: auto;">
        <div style="display:flex; align-items:center; justify-content:space-between; padding:1.25rem; border-bottom:1px solid rgba(255,255,255,0.1);">
            <h5 style="color:white; font-weight:bold; font-size:1.125rem; margin:0; display:flex; align-items:center; gap:0.5rem;">
                <span class="material-symbols-outlined" style="color:#ef4444;">warning</span>
                <span>Konfirmasi Hapus</span>
            </h5>
            <button type="button" onclick="closeDeleteModal()" style="background:none; border:none; color:rgba(255,255,255,0.6); cursor:pointer; font-size:1.5rem; padding:0; line-height:1;">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        <div style="padding:1.5rem;">
            <p style="color:rgba(255,255,255,0.9); margin-bottom:0.75rem;">Apakah Anda yakin ingin menghapus user ini?</p>
            <p id="deleteUserName" style="color:#595cf3; font-weight:bold; margin-bottom:0.75rem;"></p>
            <p style="color:rgba(255,255,255,0.5); font-size:0.875rem; margin-bottom:1.25rem;">Tindakan ini tidak dapat dibatalkan!</p>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.75rem;">
                <button type="button" onclick="closeDeleteModal()" style="padding:0.875rem; background:rgba(255,255,255,0.1); border:1px solid rgba(255,255,255,0.2); border-radius:0.75rem; color:white; font-weight:500; cursor:pointer;">Batal</button>
                <button type="button" id="confirmDeleteBtn" style="padding:0.875rem; background:linear-gradient(135deg, #ef4444 0%, #dc2626 100%); border:none; border-radius:0.75rem; color:white; font-weight:600; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:0.5rem;">
                    <span class="material-symbols-outlined">delete</span> Hapus
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Toast Container -->
<div id="toastContainer" class="position-fixed top-0 end-0 p-3" style="z-index: 9999;"></div>

<!-- Include User Modal Wizard -->
<?php include 'components/user_modal_wizard.php'; ?>

<script>
// Modal Functions
function openUserModal() {
    const modal = document.getElementById('userModal');
    if (modal) {
        modal.style.display = 'flex';
        modal.style.zIndex = '99999';
        setTimeout(() => { modal.style.opacity = '1'; }, 10);
    }
}

function closeUserModal() {
    const modal = document.getElementById('userModal');
    if (modal) {
        modal.style.opacity = '0';
        setTimeout(() => {
            modal.style.display = 'none';
            modal.style.zIndex = '-1';
        }, 300);
    }
}

function openDeleteModal() {
    const modal = document.getElementById('deleteModal');
    modal.style.display = 'flex';
    modal.style.zIndex = '99999';
    setTimeout(() => { modal.style.opacity = '1'; }, 10);
}

function closeDeleteModal() {
    const modal = document.getElementById('deleteModal');
    modal.style.opacity = '0';
    setTimeout(() => {
        modal.style.display = 'none';
        modal.style.zIndex = '-1';
    }, 300);
}

// Copy password to clipboard
function copyPassword(password) {
    navigator.clipboard.writeText(password).then(() => {
        // Show toast notification
        showToast('Password berhasil disalin!', 'success');
    }).catch(err => {
        // Fallback for older browsers
        const textArea = document.createElement('textarea');
        textArea.value = password;
        textArea.style.position = 'fixed';
        textArea.style.left = '-999999px';
        document.body.appendChild(textArea);
        textArea.select();
        try {
            document.execCommand('copy');
            showToast('Password berhasil disalin!', 'success');
        } catch (err) {
            showToast('Gagal menyalin password', 'error');
        }
        document.body.removeChild(textArea);
    });
}

// Show toast notification
function showToast(message, type = 'info') {
    const container = document.getElementById('toastContainer');
    if (!container) return;
    
    const toast = document.createElement('div');
    toast.className = 'toast-custom toast-' + type + ' d-flex align-items-center gap-3 animate-fade-in-down';
    toast.style.cssText = 'background: ' + (type === 'success' ? 'rgba(16,185,129,0.9)' : 'rgba(239,68,68,0.9)') + '; border-radius: 0.5rem; padding: 12px 16px; margin-bottom: 10px;';
    toast.innerHTML = `
        <span class="material-symbols-outlined text-white">${type === 'success' ? 'check_circle' : 'error'}</span>
        <span class="text-white">${message}</span>
        <button type="button" class="btn-close btn-close-white" onclick="this.parentElement.remove()"></button>
    `;
    
    container.appendChild(toast);
    setTimeout(() => {
        toast.style.opacity = '0';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// Reset form and open modal for adding new user
function resetForm() {
    document.getElementById('userForm').reset();
    document.getElementById('user_id').value = '';
    document.getElementById('isEditMode').value = '0';
    document.getElementById('modalTitleText').textContent = 'Tambah User Baru';
    document.getElementById('previewImage').style.display = 'none';
    document.getElementById('previewPlaceholder').style.display = 'block';
    document.getElementById('password').required = true;
    document.getElementById('progressContainer').style.display = 'block';
    
    // Restore password field for new user
    document.getElementById('password').placeholder = 'Masukkan password';
    const passwordAsterisk = document.getElementById('passwordAsterisk');
    const passwordHelp = document.getElementById('passwordHelp');
    if (passwordAsterisk) passwordAsterisk.style.display = 'inline';
    if (passwordHelp) passwordHelp.textContent = 'Minimal 4 karakter';

    currentStep = 1;
    updateStepUI();
    openUserModal();
}

// Edit user with all fields
function editUser(id, name, username, password, role, nik, department, jabatan, joinDate, phone, address, profilePhoto) {
    document.getElementById('isEditMode').value = '1';
    document.getElementById('user_id').value = id;
    document.getElementById('name').value = name;
    document.getElementById('username').value = username;
    document.getElementById('password').value = password; // Show existing password
    document.getElementById('role').value = role;
    document.getElementById('nik').value = nik;
    document.getElementById('department').value = department;
    document.getElementById('jabatan').value = jabatan;
    document.getElementById('join_date').value = joinDate;
    document.getElementById('phone').value = phone;
    document.getElementById('address').value = address;

    document.getElementById('modalTitleText').textContent = 'Edit User';
    document.getElementById('modalSubtitle').textContent = 'Edit data user di bawah';
    document.getElementById('password').required = false;
    document.getElementById('password').placeholder = 'Kosongkan jika tidak ingin mengubah password';
    
    // Update password label for edit mode
    const passwordAsterisk = document.getElementById('passwordAsterisk');
    const passwordHelp = document.getElementById('passwordHelp');
    if (passwordAsterisk) passwordAsterisk.style.display = 'none';
    if (passwordHelp) passwordHelp.textContent = 'Kosongkan jika tidak ingin mengubah password';

    const preview = document.getElementById('previewImage');
    const placeholder = document.getElementById('previewPlaceholder');
    if (profilePhoto && profilePhoto.trim() !== '') {
        preview.src = profilePhoto;
        preview.style.display = 'block';
        if (placeholder) placeholder.style.display = 'none';
    } else {
        preview.style.display = 'none';
        if (placeholder) placeholder.style.display = 'block';
    }

    document.getElementById('progressContainer').style.display = 'none';
    document.querySelectorAll('.form-step').forEach(el => el.style.display = 'block');
    document.getElementById('prevBtn').style.display = 'none';
    document.getElementById('nextBtn').style.display = 'none';
    document.getElementById('saveBtn').style.display = 'flex';
    
    // Populate confirmation data for preview
    document.getElementById('confirmName').textContent = name || '-';
    document.getElementById('confirmNik').textContent = nik || '-';
    document.getElementById('confirmUsername').textContent = username || '-';
    
    // Get role text
    const roleSelect = document.getElementById('role');
    const roleText = roleSelect.options[roleSelect.selectedIndex]?.text || '-';
    document.getElementById('confirmRole').textContent = roleText;
    
    document.getElementById('confirmDepartment').textContent = department || '-';
    document.getElementById('confirmJabatan').textContent = jabatan || '-';
    document.getElementById('confirmJoinDate').textContent = joinDate || '-';
    document.getElementById('confirmPhone').textContent = phone || '-';
    document.getElementById('confirmAddress').textContent = address || '-';

    openUserModal();
}

// Close modals on ESC
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeUserModal();
        closeDeleteModal();
    }
});

// Close modal when clicking outside
document.getElementById('userModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeUserModal();
});

document.getElementById('deleteModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeDeleteModal();
});

// Search functionality
function searchUser() {
    const input = document.getElementById('searchInput');
    const filter = input.value.toLowerCase();
    const table = document.getElementById('usersTable');
    const tr = table.getElementsByTagName('tbody')[0].getElementsByTagName('tr');

    for (let i = 0; i < tr.length; i++) {
        const nameData = tr[i].getAttribute('data-name');
        const usernameData = tr[i].getAttribute('data-username');

        if (nameData && usernameData) {
            const nameMatch = nameData.includes(filter);
            const usernameMatch = usernameData.includes(filter);

            if (nameMatch || usernameMatch || filter === '') {
                tr[i].style.display = '';
            } else {
                tr[i].style.display = 'none';
            }
        }
    }
}

// Confirm delete
function confirmDelete(id, name) {
    deleteUserId = id;
    document.getElementById('deleteUserName').textContent = name;
    openDeleteModal();
}

let deleteUserId = null;

// Execute delete
document.getElementById('confirmDeleteBtn').addEventListener('click', function() {
    if (deleteUserId) {
        fetch('ajax/user_action.php?action=delete&id=' + deleteUserId)
            .then(res => res.json())
            .then(data => {
                showToast(data.message, data.status);
                if (data.status === 'success') {
                    closeDeleteModal();
                    setTimeout(() => location.reload(), 1000);
                }
            })
            .catch(err => {
                showToast('Terjadi kesalahan server', 'error');
            });
    }
});

// Toast notification
function showToast(message, type) {
    const toastContainer = document.getElementById('toastContainer');
    const toastId = 'toast-' + Date.now();
    const bgClass = type === 'success' ? 'toast-success' : 'toast-error';
    const icon = type === 'success' ? 'check_circle' : 'error';

    const toastHtml = `
        <div id="${toastId}" class="toast-custom ${bgClass} d-flex align-items-center gap-3 mb-2 animate-fade-in-up">
            <span class="material-symbols-outlined">${icon}</span>
            <span class="text-white flex-grow-1">${message}</span>
            <button type="button" class="btn-close btn-close-white" onclick="this.parentElement.remove()"></button>
        </div>
    `;

    toastContainer.insertAdjacentHTML('beforeend', toastHtml);

    setTimeout(() => {
        const toast = document.getElementById(toastId);
        if (toast) {
            toast.style.opacity = '0';
            toast.style.transform = 'translateX(100%)';
            toast.style.transition = 'all 0.3s ease';
            setTimeout(() => toast.remove(), 300);
        }
    }, 3000);
}
</script>
