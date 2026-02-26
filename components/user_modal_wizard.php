<!-- User Modal - Multi-Step Wizard (Add) & Edit Form - MODERN VERSION -->
<div id="userModal" class="modal-modern-backdrop">
    <div class="modal-modern">
        <!-- Header -->
        <div class="modal-modern-header">
            <div class="modal-modern-title">
                <div class="modal-modern-icon">
                    <span class="material-symbols-outlined">manage_accounts</span>
                </div>
                <div class="modal-modern-text">
                    <h5 id="modalTitleText">Tambah User Baru</h5>
                    <p id="modalSubtitle">Step 1 dari 3: Informasi Pribadi</p>
                </div>
            </div>
            <button type="button" class="modal-modern-close" onclick="closeUserModal()">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <!-- Progress Bar (Only for Add Mode) -->
        <div class="modal-progress" id="progressContainer">
            <div class="progress-container">
                <div class="progress-line-bg"></div>
                <div id="progressLine" class="progress-line-fill"></div>

                <!-- Step 1 -->
                <div class="progress-step">
                    <div id="step1Indicator" class="progress-step-indicator active">
                        <span class="material-symbols-outlined">person</span>
                    </div>
                    <span id="step1Label" class="progress-step-label active">Data Diri</span>
                </div>

                <!-- Step 2 -->
                <div class="progress-step">
                    <div id="step2Indicator" class="progress-step-indicator pending">
                        <span class="material-symbols-outlined">lock</span>
                    </div>
                    <span id="step2Label" class="progress-step-label pending">Akun & Foto</span>
                </div>

                <!-- Step 3 -->
                <div class="progress-step">
                    <div id="step3Indicator" class="progress-step-indicator pending">
                        <span class="material-symbols-outlined">check_circle</span>
                    </div>
                    <span id="step3Label" class="progress-step-label pending">Konfirmasi</span>
                </div>
            </div>
        </div>

        <!-- Body - Scrollable Form -->
        <div style="padding:2rem; overflow-y:auto; flex:1;">
            <form id="userForm" enctype="multipart/form-data" method="POST" action="ajax/user_action.php">
                <input type="hidden" name="id" id="user_id">
                <input type="hidden" name="isEditMode" id="isEditMode" value="0">

                <!-- STEP 1: Personal Information -->
                <div id="step1" class="form-step">
                    <h6 style="color:#595cf3; font-weight:600; font-size:1rem; margin-bottom:1.5rem; display:flex; align-items:center; gap:0.5rem;">
                        <span class="material-symbols-outlined" style="font-size:1.25rem;">person</span>
                        Informasi Pribadi
                    </h6>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:1.25rem;">
                        <div>
                            <label for="name" style="display:block; color:rgba(255,255,255,0.8); font-weight:500; margin-bottom:0.5rem; font-size:0.875rem;">Nama Lengkap <span style="color:#ef4444;">*</span></label>
                            <input type="text" class="form-control-custom" id="name" name="name" placeholder="Masukkan nama lengkap" required style="width:100%; padding:0.875rem 1rem; background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.1); border-radius:0.75rem; color:white; outline:none; transition:all 0.3s;">
                        </div>
                        <div>
                            <label for="nik" style="display:block; color:rgba(255,255,255,0.8); font-weight:500; margin-bottom:0.5rem; font-size:0.875rem;">NIK (Nomor Induk Karyawan)</label>
                            <input type="text" class="form-control-custom" id="nik" name="nik" placeholder="Contoh: EMP00001" style="width:100%; padding:0.875rem 1rem; background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.1); border-radius:0.75rem; color:white; outline:none; transition:all 0.3s;">
                        </div>
                        <div>
                            <label for="department" style="display:block; color:rgba(255,255,255,0.8); font-weight:500; margin-bottom:0.5rem; font-size:0.875rem;">Departemen</label>
                            <input type="text" class="form-control-custom" id="department" name="department" placeholder="Contoh: Human Resources" style="width:100%; padding:0.875rem 1rem; background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.1); border-radius:0.75rem; color:white; outline:none; transition:all 0.3s;">
                        </div>
                        <div>
                            <label for="jabatan" style="display:block; color:rgba(255,255,255,0.8); font-weight:500; margin-bottom:0.5rem; font-size:0.875rem;">Jabatan / Posisi</label>
                            <input type="text" class="form-control-custom" id="jabatan" name="jabatan" placeholder="Contoh: HR Manager" style="width:100%; padding:0.875rem 1rem; background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.1); border-radius:0.75rem; color:white; outline:none; transition:all 0.3s;">
                        </div>
                        <div>
                            <label for="role" style="display:block; color:rgba(255,255,255,0.8); font-weight:500; margin-bottom:0.5rem; font-size:0.875rem;">Role / Akses <span style="color:#ef4444;">*</span></label>
                            <select class="form-control-custom" id="role" name="role" required style="width:100%; padding:0.875rem 1rem; background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.1); border-radius:0.75rem; color:white; outline:none; transition:all 0.3s; cursor:pointer;">
                                <option value="" disabled selected>-- Pilih Role --</option>
                                <option value="member" style="color: #000; background: #fff;">👤 Member</option>
                                <option value="atasan" style="color: #000; background: #fff;">👔 Atasan</option>
                                <option value="admin" style="color: #000; background: #fff;">🔧 Admin</option>
                            </select>
                        </div>
                        <div>
                            <label for="join_date" style="display:block; color:rgba(255,255,255,0.8); font-weight:500; margin-bottom:0.5rem; font-size:0.875rem;">Tanggal Bergabung</label>
                            <input type="date" class="form-control-custom" id="join_date" name="join_date" style="width:100%; padding:0.875rem 1rem; background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.1); border-radius:0.75rem; color:white; outline:none; transition:all 0.3s;">
                        </div>
                        <div style="grid-column: 1 / -1;">
                            <label for="phone" style="display:block; color:rgba(255,255,255,0.8); font-weight:500; margin-bottom:0.5rem; font-size:0.875rem;">Nomor Telepon / WhatsApp</label>
                            <input type="text" class="form-control-custom" id="phone" name="phone" placeholder="Contoh: 081234567890" style="width:100%; padding:0.875rem 1rem; background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.1); border-radius:0.75rem; color:white; outline:none; transition:all 0.3s;">
                        </div>
                        <div style="grid-column: 1 / -1;">
                            <label for="address" style="display:block; color:rgba(255,255,255,0.8); font-weight:500; margin-bottom:0.5rem; font-size:0.875rem;">Alamat Lengkap</label>
                            <textarea name="address" id="address" placeholder="Masukkan alamat lengkap karyawan" rows="3" style="width:100%; padding:0.875rem 1rem; background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.1); border-radius:0.75rem; color:white; outline:none; resize:vertical; transition:all 0.3s; font-family:inherit;"></textarea>
                        </div>
                    </div>
                </div>

                <!-- STEP 2: Account & Photo -->
                <div id="step2" class="form-step" style="display:none;">
                    <h6 style="color:#595cf3; font-weight:600; font-size:1rem; margin-bottom:1.5rem; display:flex; align-items:center; gap:0.5rem;">
                        <span class="material-symbols-outlined" style="font-size:1.25rem;">lock</span>
                        Akun & Foto Profil
                    </h6>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:1.25rem;">
                        <div>
                            <label for="username" style="display:block; color:rgba(255,255,255,0.8); font-weight:500; margin-bottom:0.5rem; font-size:0.875rem;">Username <span style="color:#ef4444;">*</span></label>
                            <input type="text" class="form-control-custom" id="username" name="username" placeholder="Username untuk login" required style="width:100%; padding:0.875rem 1rem; background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.1); border-radius:0.75rem; color:white; outline:none; transition:all 0.3s;">
                            <small id="usernameHelp" style="font-size:0.75rem; color:rgba(255,255,255,0.4); margin-top:0.375rem; display:block;">Username harus unik dan tidak boleh sama</small>
                        </div>
                        <div>
                            <label for="password" id="passwordLabel" style="display:block; color:rgba(255,255,255,0.8); font-weight:500; margin-bottom:0.5rem; font-size:0.875rem;">Password <span style="color:#ef4444;" id="passwordAsterisk">*</span></label>
                            <div style="position:relative;">
                                <input type="text" class="form-control-custom" id="password" name="password" placeholder="Masukkan password" required style="width:100%; padding:0.875rem 3rem 0.875rem 1rem; background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.1); border-radius:0.75rem; color:white; outline:none; transition:all 0.3s;">
                                <button type="button" onclick="togglePasswordVisibility()" style="position:absolute; right:0.75rem; top:50%; transform:translateY(-50%); background:none; border:none; color:rgba(255,255,255,0.5); cursor:pointer; padding:0.25rem;" title="Toggle password visibility">
                                    <span id="togglePasswordIcon" class="material-symbols-outlined" style="font-size:1.25rem;">visibility</span>
                                </button>
                            </div>
                            <small id="passwordHelp" style="font-size:0.75rem; color:rgba(255,255,255,0.4); margin-top:0.375rem; display:block;">Minimal 4 karakter</small>
                        </div>
                        <div style="grid-column: 1 / -1;">
                            <label for="profile_photo" style="display:block; color:rgba(255,255,255,0.8); font-weight:500; margin-bottom:0.5rem; font-size:0.875rem;">Foto Profil</label>
                            <div style="display:flex; align-items:center; gap:1.5rem;">
                                <div style="flex:1;">
                                    <input type="file" class="form-control-custom" id="profile_photo" name="profile_photo" accept="image/*" onchange="previewProfilePhoto()" style="width:100%; padding:0.875rem 1rem; background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.1); border-radius:0.75rem; color:white; cursor:pointer;">
                                    <small style="font-size:0.75rem; color:rgba(255,255,255,0.4); margin-top:0.375rem; display:block;">Format: JPG, PNG, WEBP (Max 2MB)</small>
                                </div>
                                <div style="width:120px; height:120px; border-radius:50%; border:3px solid rgba(89,92,243,0.3); overflow:hidden; background:rgba(255,255,255,0.05); display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                                    <img id="previewImage" style="width:100%; height:100%; object-fit:cover; display:none;">
                                    <span id="previewPlaceholder" class="material-symbols-outlined" style="color:rgba(255,255,255,0.3); font-size:3rem;">person</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- STEP 3: Confirmation -->
                <div id="step3" class="form-step" style="display:none;">
                    <h6 style="color:#595cf3; font-weight:600; font-size:1rem; margin-bottom:1.5rem; display:flex; align-items:center; gap:0.5rem;">
                        <span class="material-symbols-outlined" style="font-size:1.25rem;">check_circle</span>
                        Konfirmasi Data
                    </h6>
                    <div style="background:rgba(89,92,243,0.1); border:1px solid rgba(89,92,243,0.2); border-radius:1rem; padding:1.5rem; margin-bottom:1.5rem;">
                        <p style="color:rgba(255,255,255,0.8); font-size:0.875rem; margin-bottom:1rem;">Pastikan semua data sudah benar sebelum menyimpan:</p>
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:1rem;">
                            <div><p style="color:rgba(255,255,255,0.5); font-size:0.75rem; margin-bottom:0.25rem;">Nama Lengkap</p><p id="confirmName" style="color:white; font-weight:500; font-size:0.875rem;">-</p></div>
                            <div><p style="color:rgba(255,255,255,0.5); font-size:0.75rem; margin-bottom:0.25rem;">NIK</p><p id="confirmNik" style="color:white; font-weight:500; font-size:0.875rem;">-</p></div>
                            <div><p style="color:rgba(255,255,255,0.5); font-size:0.75rem; margin-bottom:0.25rem;">Username</p><p id="confirmUsername" style="color:white; font-weight:500; font-size:0.875rem;">-</p></div>
                            <div><p style="color:rgba(255,255,255,0.5); font-size:0.75rem; margin-bottom:0.25rem;">Role</p><p id="confirmRole" style="color:#595cf3; font-weight:600; font-size:0.875rem;">-</p></div>
                            <div><p style="color:rgba(255,255,255,0.5); font-size:0.75rem; margin-bottom:0.25rem;">Departemen</p><p id="confirmDepartment" style="color:white; font-weight:500; font-size:0.875rem;">-</p></div>
                            <div><p style="color:rgba(255,255,255,0.5); font-size:0.75rem; margin-bottom:0.25rem;">Jabatan</p><p id="confirmJabatan" style="color:white; font-weight:500; font-size:0.875rem;">-</p></div>
                            <div><p style="color:rgba(255,255,255,0.5); font-size:0.75rem; margin-bottom:0.25rem;">Join Date</p><p id="confirmJoinDate" style="color:white; font-weight:500; font-size:0.875rem;">-</p></div>
                            <div><p style="color:rgba(255,255,255,0.5); font-size:0.75rem; margin-bottom:0.25rem;">No. Telepon</p><p id="confirmPhone" style="color:white; font-weight:500; font-size:0.875rem;">-</p></div>
                            <div style="grid-column: 1 / -1;"><p style="color:rgba(255,255,255,0.5); font-size:0.75rem; margin-bottom:0.25rem;">Alamat</p><p id="confirmAddress" style="color:white; font-weight:500; font-size:0.875rem;">-</p></div>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div style="display:flex; justify-content:space-between; margin-top:2rem; padding-top:1.5rem; border-top:1px solid rgba(255,255,255,0.1);">
                    <button type="button" id="prevBtn" onclick="prevStep()" style="padding:1rem 1.5rem; background:rgba(255,255,255,0.1); border:1px solid rgba(255,255,255,0.2); border-radius:0.75rem; color:white; font-weight:600; cursor:pointer; font-size:1rem; transition:all 0.3s; display:none; align-items:center; justify-content:center; gap:0.5rem;" onmouseover="this.style.background='rgba(255,255,255,0.2)'" onmouseout="this.style.background='rgba(255,255,255,0.1)'">
                        <span class="material-symbols-outlined">arrow_back</span> Kembali
                    </button>
                    <div style="flex:1;"></div>
                    <button type="button" onclick="closeUserModal()" style="padding:1rem 1.5rem; background:rgba(255,255,255,0.1); border:1px solid rgba(255,255,255,0.2); border-radius:0.75rem; color:white; font-weight:600; cursor:pointer; font-size:1rem; transition:all 0.3s; display:flex; align-items:center; justify-content:center; gap:0.5rem;" onmouseover="this.style.background='rgba(255,255,255,0.2)'" onmouseout="this.style.background='rgba(255,255,255,0.1)'">
                        <span class="material-symbols-outlined">close</span> Batal
                    </button>
                    <button type="button" id="nextBtn" onclick="nextStep()" style="padding:1rem 1.5rem; background:linear-gradient(135deg, #595cf3 0%, #4a4dcf 100%); border:none; border-radius:0.75rem; color:white; font-weight:600; cursor:pointer; font-size:1rem; display:flex; align-items:center; justify-content:center; gap:0.5rem; transition:all 0.3s; box-shadow:0 4px 15px rgba(89,92,243,0.3);" onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 8px 25px rgba(89,92,243,0.4)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 15px rgba(89,92,243,0.3)'">
                        <span class="material-symbols-outlined">arrow_forward</span> Lanjut
                    </button>
                    <button type="submit" name="save" id="saveBtn" style="padding:1rem 1.5rem; background:linear-gradient(135deg, #10b981 0%, #059669 100%); border:none; border-radius:0.75rem; color:white; font-weight:600; cursor:pointer; font-size:1rem; display:none; align-items:center; justify-content:center; gap:0.5rem; transition:all 0.3s; box-shadow:0 4px 15px rgba(16,185,129,0.3);" onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 8px 25px rgba(16,185,129,0.4)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 15px rgba(16,185,129,0.3)'">
                        <span class="material-symbols-outlined">save</span> Simpan User
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let currentStep = 1;
const totalSteps = 3;

function updateStepUI() {
    // Hide all steps
    document.querySelectorAll('.form-step').forEach(el => el.style.display = 'none');
    
    // Show current step
    document.getElementById('step' + currentStep).style.display = 'block';
    
    // Update progress indicators
    for (let i = 1; i <= totalSteps; i++) {
        const indicator = document.getElementById('step' + i + 'Indicator');
        const label = document.getElementById('step' + i + 'Label');
        
        if (i < currentStep) {
            indicator.style.background = 'linear-gradient(135deg, #10b981 0%, #059669 100%)';
            indicator.innerHTML = '<span class="material-symbols-outlined" style="font-size:1.25rem;">check</span>';
            label.style.color = '#10b981';
        } else if (i === currentStep) {
            indicator.style.background = 'linear-gradient(135deg, #595cf3 0%, #4a4dcf 100%)';
            indicator.style.boxShadow = '0 4px 15px rgba(89,92,243,0.4)';
            label.style.color = '#595cf3';
        } else {
            indicator.style.background = 'rgba(255,255,255,0.1)';
            indicator.style.boxShadow = 'none';
            label.style.color = 'rgba(255,255,255,0.5)';
        }
    }
    
    // Update progress line
    const progressPercent = ((currentStep - 1) / (totalSteps - 1)) * 100;
    document.getElementById('progressLine').style.width = progressPercent + '%';
    
    // Update subtitle
    const subtitles = ['', 'Informasi Pribadi', 'Akun & Foto', 'Konfirmasi Data'];
    document.getElementById('modalSubtitle').textContent = 'Step ' + currentStep + ' dari ' + totalSteps + ': ' + subtitles[currentStep];
    
    // Update buttons
    document.getElementById('prevBtn').style.display = currentStep === 1 ? 'none' : 'flex';
    document.getElementById('nextBtn').style.display = currentStep === totalSteps ? 'none' : 'flex';
    document.getElementById('saveBtn').style.display = currentStep === totalSteps ? 'flex' : 'none';
    
    // Populate confirmation on step 3
    if (currentStep === 3) {
        document.getElementById('confirmName').textContent = document.getElementById('name').value || '-';
        document.getElementById('confirmNik').textContent = document.getElementById('nik').value || '-';
        document.getElementById('confirmUsername').textContent = document.getElementById('username').value || '-';
        document.getElementById('confirmRole').textContent = document.getElementById('role').options[document.getElementById('role').selectedIndex]?.text || '-';
        document.getElementById('confirmDepartment').textContent = document.getElementById('department').value || '-';
        document.getElementById('confirmJabatan').textContent = document.getElementById('jabatan').value || '-';
        document.getElementById('confirmJoinDate').textContent = document.getElementById('join_date').value || '-';
        document.getElementById('confirmPhone').textContent = document.getElementById('phone').value || '-';
        document.getElementById('confirmAddress').textContent = document.getElementById('address').value || '-';
    }
}

function nextStep() {
    // Validate current step
    const currentStepEl = document.getElementById('step' + currentStep);
    const requiredInputs = currentStepEl.querySelectorAll('[required]');
    let valid = true;
    
    requiredInputs.forEach(input => {
        if (!input.value.trim()) {
            input.style.borderColor = '#ef4444';
            valid = false;
        } else {
            input.style.borderColor = 'rgba(255,255,255,0.1)';
        }
    });
    
    if (!valid) {
        alert('Mohon lengkapi semua field yang wajib diisi!');
        return;
    }
    
    if (currentStep < totalSteps) {
        currentStep++;
        updateStepUI();
    }
}

function prevStep() {
    if (currentStep > 1) {
        currentStep--;
        updateStepUI();
    }
}

function togglePasswordVisibility() {
    const passwordInput = document.getElementById('password');
    const icon = document.getElementById('togglePasswordIcon');
    
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        icon.textContent = 'visibility_off';
    } else {
        passwordInput.type = 'password';
        icon.textContent = 'visibility';
    }
}

function previewProfilePhoto() {
    const input = document.getElementById('profile_photo');
    const preview = document.getElementById('previewImage');
    const placeholder = document.getElementById('previewPlaceholder');

    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
            if (placeholder) placeholder.style.display = 'none';
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function closeUserModal() {
    const modal = document.getElementById('userModal');
    modal.style.opacity = '0';
    setTimeout(() => {
        modal.style.display = 'none';
        modal.style.zIndex = '-1';
    }, 300);
    // Reset form
    currentStep = 1;
    document.getElementById('userForm').reset();
    updateStepUI();
}

// Handle form submit with AJAX
document.getElementById('userForm').addEventListener('submit', function(e) {
    e.preventDefault();

    const formData = new FormData(this);
    const saveBtn = document.getElementById('saveBtn');
    
    // Disable button during submit
    saveBtn.disabled = true;
    saveBtn.innerHTML = '<span class="material-symbols-outlined" style="animation: rotate 1s linear infinite;">progress_activity</span> Menyimpan...';
    
    fetch('ajax/user_action.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            // Show success toast
            showToast(data.message, 'success');
            
            // Close modal
            closeUserModal();
            
            // Redirect after delay
            if (data.redirect) {
                setTimeout(() => {
                    window.location.href = data.redirect;
                }, 1000);
            }
        } else {
            // Show error toast
            showToast(data.message || 'Terjadi kesalahan', 'error');
            saveBtn.disabled = false;
            saveBtn.innerHTML = '<span class="material-symbols-outlined">save</span> Simpan User';
        }
    })
    .catch(err => {
        showToast('Terjadi kesalahan server', 'error');
        saveBtn.disabled = false;
        saveBtn.innerHTML = '<span class="material-symbols-outlined">save</span> Simpan User';
    });
});

// Toast notification helper
function showToast(message, type) {
    const toastContainer = document.getElementById('toastContainer') || createToastContainer();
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

// Create toast container if not exists
function createToastContainer() {
    const container = document.createElement('div');
    container.id = 'toastContainer';
    container.className = 'position-fixed top-0 end-0 p-3';
    container.style.zIndex = '9999';
    document.body.appendChild(container);
    return container;
}

// Add CSS animation for loading spinner
const style = document.createElement('style');
style.textContent = `
    @keyframes rotate {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }
`;
document.head.appendChild(style);

// Initialize
updateStepUI();
</script>
