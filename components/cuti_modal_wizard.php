<!-- Cuti Modal Wizard -->
<div id="cutiModal" class="modal-modern-backdrop">
    <div class="modal-modern">
        <!-- Header -->
        <div class="modal-modern-header">
            <div class="modal-modern-title">
                <div class="modal-modern-icon" style="background: rgba(245,158,11,0.2);">
                    <span class="material-symbols-outlined" style="color: #f59e0b;">event_available</span>
                </div>
                <div class="modal-modern-text">
                    <h5 id="cutiModalTitle">Ajukan Cuti</h5>
                    <p id="cutiModalSubtitle">Step 1 dari 3: Periode Cuti</p>
                </div>
            </div>
            <button type="button" class="modal-modern-close" onclick="closeModal()">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <!-- Progress Bar -->
        <div class="modal-progress" id="cutiProgressContainer">
            <div class="progress-container">
                <div class="progress-line-bg"></div>
                <div id="cutiProgressLine" class="progress-line-fill"></div>

                <!-- Step 1 -->
                <div class="progress-step">
                    <div id="cutiStep1Indicator" class="progress-step-indicator active">
                        <span class="material-symbols-outlined">calendar_month</span>
                    </div>
                    <span id="cutiStep1Label" class="progress-step-label active">Periode</span>
                </div>

                <!-- Step 2 -->
                <div class="progress-step">
                    <div id="cutiStep2Indicator" class="progress-step-indicator pending">
                        <span class="material-symbols-outlined">description</span>
                    </div>
                    <span id="cutiStep2Label" class="progress-step-label pending">Detail</span>
                </div>

                <!-- Step 3 -->
                <div class="progress-step">
                    <div id="cutiStep3Indicator" class="progress-step-indicator pending">
                        <span class="material-symbols-outlined">fact_check</span>
                    </div>
                    <span id="cutiStep3Label" class="progress-step-label pending">Review</span>
                </div>
            </div>
        </div>

        <!-- Body -->
        <div class="modal-modern-body">
            <form id="cutiForm" method="POST">
                <input type="hidden" name="save" value="1">
                <input type="hidden" id="edit_id" name="edit_id" value="0">
                <input type="hidden" id="user_signature" name="user_signature" value="">

                <!-- STEP 1: Periode Cuti (Member Mode) -->
                <div id="cutiStep1" class="cuti-form-step">
                    <h6 class="text-white fw-bold mb-3" style="font-size: 1rem;">
                        <span class="material-symbols-outlined align-middle text-warning">calendar_month</span>
                        Pilih Periode Cuti
                    </h6>

                    <!-- Member Selection (Admin Only) -->
                    <div class="modal-form-group" id="adminMemberSelectGroup" style="display: none;">
                        <label class="modal-form-label">
                            <span class="material-symbols-outlined align-middle fs-6">person_add</span>
                            Pilih Member <span class="required">*</span>
                        </label>
                        <select id="member_id" name="member_id" class="modal-form-input" required>
                            <option value="">-- Pilih Member --</option>
                        </select>
                        <small class="text-white-50" style="font-size: 10px;">👤 Member yang akan ditambahkan cuti</small>
                    </div>

                    <!-- Admin Mode: Debit/Kredit Radio Selection -->
                    <div id="adminDebitKreditGroup" style="display: none;">
                        <div class="modal-form-group">
                            <label class="modal-form-label">
                                <span class="material-symbols-outlined align-middle fs-6">swap_horiz</span>
                                Jenis Transaksi <span class="required">*</span>
                            </label>
                            <div class="d-flex gap-3 mt-2">
                                <label class="flex-grow-1" style="cursor: pointer;">
                                    <input type="radio" 
                                           id="admin_transaksi_debit" 
                                           name="admin_transaksi_jenis" 
                                           value="debit" 
                                           class="form-check-input" 
                                           checked
                                           onchange="toggleAdminDebitKreditInput()">
                                    <span class="ms-2 text-white fw-bold">Debit</span>
                                    <small class="text-white-50 d-block" style="font-size: 10px;">📉 Kurangi saldo (pakai tanggal)</small>
                                </label>
                                <label class="flex-grow-1" style="cursor: pointer;">
                                    <input type="radio" 
                                           id="admin_transaksi_kredit" 
                                           name="admin_transaksi_jenis" 
                                           value="kredit" 
                                           class="form-check-input"
                                           onchange="toggleAdminDebitKreditInput()">
                                    <span class="ms-2 text-white fw-bold">Kredit</span>
                                    <small class="text-white-50 d-block" style="font-size: 10px;">📈 Tambah saldo (input manual)</small>
                                </label>
                            </div>
                        </div>

                        <!-- Debit Input (with date picker) -->
                        <div id="adminDebitDateGroup" style="display: block;">
                            <div class="modal-grid-2 mt-3">
                                <div class="modal-form-group">
                                    <label class="modal-form-label">
                                        <span class="material-symbols-outlined align-middle fs-6">event</span>
                                        Tanggal Mulai <span class="required">*</span>
                                    </label>
                                    <input type="date"
                                           id="admin_tanggal_mulai"
                                           name="admin_tanggal_mulai"
                                           class="modal-form-input"
                                           onchange="calculateAdminDebitDays()"
                                           onblur="calculateAdminDebitDays()">
                                    <small class="text-white-50" style="font-size: 10px;">📅 Tanggal mulai</small>
                                </div>

                                <div class="modal-form-group">
                                    <label class="modal-form-label">
                                        <span class="material-symbols-outlined align-middle fs-6">event_available</span>
                                        Tanggal Selesai <span class="required">*</span>
                                    </label>
                                    <input type="date"
                                           id="admin_tanggal_selesai"
                                           name="admin_tanggal_selesai"
                                           class="modal-form-input"
                                           onchange="calculateAdminDebitDays()"
                                           onblur="calculateAdminDebitDays()">
                                    <small class="text-white-50" style="font-size: 10px;">📅 Tanggal selesai</small>
                                </div>
                            </div>

                            <!-- Days Preview for Debit -->
                            <div class="modern-card mt-3" style="background: rgba(239,68,68,0.1); border: 1px solid rgba(239,68,68,0.3);">
                                <p class="text-white-50 small mb-2">📊 Rincian Hari Debit:</p>
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <div>
                                        <p class="text-white-50 mb-1 small">Total Kalender</p>
                                        <p class="text-white fw-bold mb-0" id="adminTotalCalendarPreview">0 hari</p>
                                    </div>
                                    <div>
                                        <p class="text-white-50 mb-1 small">Hari Kerja</p>
                                        <p class="text-danger fw-bold mb-0" id="adminTotalWorkingPreview">0 hari</p>
                                    </div>
                                    <div>
                                        <p class="text-white-50 mb-1 small">Weekend</p>
                                        <p class="text-warning fw-bold mb-0" id="adminWeekendPreview">0 hari</p>
                                    </div>
                                    <div>
                                        <p class="text-white-50 mb-1 small">Libur Nasional</p>
                                        <p class="text-info fw-bold mb-0" id="adminHolidayPreview">0 hari</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Kredit Input (manual input only) -->
                        <div id="adminKreditManualGroup" style="display: none;">
                            <div class="modal-form-group mt-3">
                                <label class="modal-form-label">
                                    <span class="material-symbols-outlined align-middle fs-6">add</span>
                                    Jumlah Kredit (Hari) <span class="required">*</span>
                                </label>
                                <input type="number"
                                       id="admin_kredit_manual"
                                       name="admin_kredit_manual"
                                       class="modal-form-input"
                                       min="0"
                                       value="0"
                                       onchange="calculateAdminKreditSaldo()"
                                       oninput="calculateAdminKreditSaldo()">
                                <small class="text-white-50" style="font-size: 10px;">📈 Masukkan jumlah hari cuti yang ditambahkan</small>
                            </div>

                            <!-- Saldo Preview for Kredit -->
                            <div class="modern-card mt-3" style="background: rgba(16,185,129,0.1); border: 1px solid rgba(16,185,129,0.3);">
                                <p class="text-white-50 small mb-2">📊 Preview Kredit:</p>
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <div>
                                        <p class="text-white-50 mb-1 small">Kredit</p>
                                        <p class="text-success fw-bold mb-0" id="adminKreditManualPreview">0 hari</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Member Mode: Date Input -->
                    <div id="memberDateGroup">
                        <div class="modal-grid-2">
                            <div class="modal-form-group">
                                <label class="modal-form-label">
                                    <span class="material-symbols-outlined align-middle fs-6">event</span>
                                    Tanggal Mulai <span class="required">*</span>
                                </label>
                                <input type="date"
                                       id="tanggal_mulai"
                                       name="tanggal_mulai"
                                       class="modal-form-input"
                                       required
                                       onchange="calculateCutiDays()"
                                       onblur="calculateCutiDays()">
                                <small class="text-white-50" style="font-size: 10px;">📅 Tanggal mulai cuti</small>
                            </div>

                            <div class="modal-form-group">
                                <label class="modal-form-label">
                                    <span class="material-symbols-outlined align-middle fs-6">event_available</span>
                                    Tanggal Selesai <span class="required">*</span>
                                </label>
                                <input type="date"
                                       id="tanggal_selesai"
                                       name="tanggal_selesai"
                                       class="modal-form-input"
                                       required
                                       onchange="calculateCutiDays()"
                                       onblur="calculateCutiDays()">
                                <small class="text-white-50" style="font-size: 10px;">📅 Tanggal selesai cuti</small>
                            </div>
                        </div>

                        <!-- Days Preview -->
                        <div class="modern-card mt-3" style="background: rgba(245,158,11,0.1); border: 1px solid rgba(245,158,11,0.3);">
                            <p class="text-white-50 small mb-2">📊 Rincian Hari:</p>
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div>
                                    <p class="text-white-50 mb-1 small">Total Kalender</p>
                                    <p class="text-white fw-bold mb-0" id="totalCalendarPreview">0 hari</p>
                                </div>
                                <div>
                                    <p class="text-white-50 mb-1 small">Hari Kerja</p>
                                    <p class="text-danger fw-bold mb-0" id="totalWorkingPreview">0 hari</p>
                                </div>
                                <div>
                                    <p class="text-white-50 mb-1 small">Weekend</p>
                                    <p class="text-warning fw-bold mb-0" id="weekendPreview">0 hari</p>
                                </div>
                                <div>
                                    <p class="text-white-50 mb-1 small">Libur Nasional</p>
                                    <p class="text-info fw-bold mb-0" id="holidayPreview">0 hari</p>
                                </div>
                                <div>
                                    <p class="text-white-50 mb-1 small">Cuti Digunakan</p>
                                    <p class="text-warning fw-bold mb-0" id="cutiUsedPreview">0 hari</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- STEP 2: Detail Cuti -->
                <div id="cutiStep2" class="cuti-form-step" style="display: none;">
                    <h6 class="text-white fw-bold mb-3" style="font-size: 1rem;">
                        <span class="material-symbols-outlined align-middle text-warning">description</span>
                        Detail Pengajuan
                    </h6>

                    <!-- Admin Mode: Keterangan Only -->
                    <div id="adminKeteranganGroup" style="display: none;">
                        <div class="modal-form-group">
                            <label class="modal-form-label">
                                <span class="material-symbols-outlined align-middle fs-6">confirmation_number</span>
                                Keterangan <span class="required">*</span>
                            </label>
                            <textarea id="admin_keterangan"
                                      name="admin_keterangan"
                                      class="modal-form-input"
                                      rows="3"
                                      required
                                      placeholder="Contoh: Penyesuaian saldo cuti, Cuti tahunan, dll"></textarea>
                            <small class="text-white-50" style="font-size: 10px;">Jelaskan keperluan penyesuaian saldo</small>
                        </div>

                        <div class="modal-form-group">
                            <label class="modal-form-label">
                                <span class="material-symbols-outlined align-middle fs-6">note_add</span>
                                Catatan Tambahan (Opsional)
                            </label>
                            <textarea id="admin_notes"
                                      name="admin_notes"
                                      class="modal-form-input"
                                      rows="2"
                                      placeholder="Catatan atau informasi tambahan"></textarea>
                            <small class="text-white-50" style="font-size: 10px;">Informasi tambahan yang ingin disampaikan</small>
                        </div>

                        <!-- Info Box -->
                        <div class="modern-card mt-3" style="background: rgba(245,158,11,0.1); border-left: 4px solid #f59e0b;">
                            <div class="d-flex align-items-start gap-3">
                                <span class="material-symbols-outlined text-warning" style="font-size: 24px;">info</span>
                                <div>
                                    <p class="text-white fw-bold mb-1 small">Informasi Penting</p>
                                    <ul class="text-white-50 small mb-0" style="padding-left: 16px;">
                                        <li>Debit: mengurangi saldo cuti member</li>
                                        <li>Kredit: menambah saldo cuti member</li>
                                        <li>Pastikan nilai yang diisi sudah benar</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        
                        <!-- WhatsApp Notification Option -->
                        <div class="modern-card mt-3" style="background: rgba(37,211,102,0.1); border-left: 4px solid #25D366;">
                            <div class="d-flex align-items-start gap-3">
                                <span class="material-symbols-outlined" style="color: #25D366; font-size: 24px;">sms</span>
                                <div class="flex-grow-1">
                                    <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                                        <input type="checkbox" 
                                               id="admin_send_whatsapp" 
                                               name="admin_send_whatsapp" 
                                               value="1" 
                                               style="width: 18px; height: 18px; cursor: pointer;">
                                        <span style="color: rgba(255,255,255,0.9); font-size: 0.875rem; cursor: pointer;">
                                            📱 Kirim notifikasi WhatsApp ke member
                                        </span>
                                    </label>
                                    <p class="text-white-50 small mb-0" style="font-size: 10px; margin-top: 5px; padding-left: 28px;">
                                        Member akan menerima pesan WhatsApp tentang perubahan saldo cuti mereka
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Member Mode: Full Form -->
                    <div id="memberKeteranganGroup">
                        <div class="modal-form-group">
                            <label class="modal-form-label">
                                <span class="material-symbols-outlined align-middle fs-6">confirmation_number</span>
                                Keterangan / Tujuan Cuti <span class="required">*</span>
                            </label>
                            <textarea id="keterangan"
                                      name="keterangan"
                                      class="modal-form-input"
                                      rows="3"
                                      required
                                      placeholder="Contoh: Cuti tahunan, Keperluan keluarga, dll"></textarea>
                            <small class="text-white-50" style="font-size: 10px;">Jelaskan tujuan atau keperluan cuti</small>
                        </div>

                        <div class="modal-form-group">
                            <label class="modal-form-label">
                                <span class="material-symbols-outlined align-middle fs-6">note_add</span>
                                Catatan Tambahan (Opsional)
                            </label>
                            <textarea id="notes"
                                      name="notes"
                                      class="modal-form-input"
                                      rows="2"
                                      placeholder="Catatan atau informasi tambahan"></textarea>
                            <small class="text-white-50" style="font-size: 10px;">Informasi tambahan yang ingin disampaikan</small>
                        </div>

                        <!-- Info Box -->
                        <div class="modern-card mt-3" style="background: rgba(245,158,11,0.1); border-left: 4px solid #f59e0b;">
                            <div class="d-flex align-items-start gap-3">
                                <span class="material-symbols-outlined text-warning" style="font-size: 24px;">info</span>
                                <div>
                                    <p class="text-white fw-bold mb-1 small">Informasi Penting</p>
                                    <ul class="text-white-50 small mb-0" style="padding-left: 16px;">
                                        <li>Debit dihitung dari hari kerja (skip weekend & libur)</li>
                                        <li>Cuti yang sudah disetujui tidak dapat diedit</li>
                                        <li>Pastikan tanggal yang dipilih sudah benar</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- STEP 3: Review & Confirm -->
                <div id="cutiStep3" class="cuti-form-step" style="display: none;">
                    <h6 class="text-white fw-bold mb-3" style="font-size: 1rem;">
                        <span class="material-symbols-outlined align-middle text-warning">fact_check</span>
                        Review Pengajuan
                    </h6>

                    <!-- Admin Review -->
                    <div id="adminReviewGroup" style="display: none;">
                        <div class="modern-card mb-3" style="background: rgba(255,255,255,0.03);">
                            <div class="row g-3">
                                <div class="col-6">
                                    <p class="text-white-50 small mb-1">Debit</p>
                                    <p class="text-danger fw-bold mb-0" id="reviewAdminDebit">0 hari</p>
                                </div>
                                <div class="col-6">
                                    <p class="text-white-50 small mb-1">Kredit</p>
                                    <p class="text-info fw-bold mb-0" id="reviewAdminKredit">0 hari</p>
                                </div>
                                <div class="col-12">
                                    <p class="text-white-50 small mb-1">Perubahan Saldo</p>
                                    <p class="text-warning fw-bold mb-0" id="reviewAdminSaldo">0 hari</p>
                                </div>
                                <!-- Periode for Debit mode -->
                                <div class="col-12" id="reviewAdminPeriod" style="display: none;">
                                    <p class="text-white-50 small mb-1">Periode</p>
                                    <p class="text-white fw-bold mb-0" id="reviewAdminPeriodText">-</p>
                                </div>
                                <div class="col-6">
                                    <p class="text-white-50 small mb-1">Status</p>
                                    <span class="badge badge-modern badge-success" id="reviewAdminStatus">Approved</span>
                                </div>
                            </div>
                        </div>

                        <div class="modal-form-group">
                            <label class="modal-form-label">Keterangan</label>
                            <p class="text-white" id="reviewAdminKeterangan">-</p>
                        </div>

                        <div class="modal-form-group" id="reviewAdminNotesGroup" style="display: none;">
                            <label class="modal-form-label">Catatan Tambahan</label>
                            <p class="text-white-50 small" id="reviewAdminNotes">-</p>
                        </div>
                    </div>

                    <!-- Member Review -->
                    <div id="memberReviewGroup">
                        <div class="modern-card mb-3" style="background: rgba(255,255,255,0.03);">
                            <div class="d-flex align-items-center gap-3 mb-3 pb-3" style="border-bottom: 1px solid rgba(255,255,255,0.1);">
                                <div class="stat-icon" style="background: rgba(245,158,11,0.2);">
                                    <span class="material-symbols-outlined" style="color: #f59e0b;">calendar_month</span>
                                </div>
                                <div>
                                    <p class="text-white-50 small mb-1">Periode Cuti</p>
                                    <p class="text-white fw-bold mb-0" id="reviewPeriode">-</p>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-6">
                                    <p class="text-white-50 small mb-1">Total Hari</p>
                                    <p class="text-white fw-bold mb-0" id="reviewTotalHari">0 hari</p>
                                </div>
                                <div class="col-6">
                                    <p class="text-white-50 small mb-1">Hari Kerja</p>
                                    <p class="text-danger fw-bold mb-0" id="reviewHariKerja">0 hari</p>
                                </div>
                                <div class="col-6">
                                    <p class="text-white-50 small mb-1">Weekend</p>
                                    <p class="text-warning fw-bold mb-0" id="reviewWeekend">0 hari</p>
                                </div>
                                <div class="col-6">
                                    <p class="text-white-50 small mb-1">Libur Nasional</p>
                                    <p class="text-info fw-bold mb-0" id="reviewLibur">0 hari</p>
                                </div>
                                <div class="col-6">
                                    <p class="text-white-50 small mb-1">Cuti Digunakan</p>
                                    <p class="text-warning fw-bold mb-0" id="reviewCutiUsed">0 hari</p>
                                </div>
                                <div class="col-6">
                                    <p class="text-white-50 small mb-1">Status</p>
                                    <span class="badge badge-modern badge-warning" id="reviewStatus">Pending Approval</span>
                                </div>
                            </div>
                        </div>

                        <div class="modal-form-group">
                            <label class="modal-form-label">Keterangan</label>
                            <p class="text-white" id="reviewKeterangan">-</p>
                        </div>

                        <div class="modal-form-group" id="reviewNotesGroup" style="display: none;">
                            <label class="modal-form-label">Catatan Tambahan</label>
                            <p class="text-white-50 small" id="reviewNotes">-</p>
                        </div>
                    </div>

                    <!-- Warning Box -->
                    <div class="modern-card mt-3" style="background: rgba(239,68,68,0.1); border-left: 4px solid #ef4444;">
                        <div class="d-flex align-items-start gap-3">
                            <span class="material-symbols-outlined text-danger" style="font-size: 24px;">warning</span>
                            <div>
                                <p class="text-white fw-bold mb-1 small">Perhatian!</p>
                                <p class="text-white-50 small mb-0">
                                    Dengan mengirimkan pengajuan ini, Anda menyetujui bahwa data yang diisi adalah benar.
                                    Data yang sudah disimpan tidak dapat diedit, hanya dapat dihapus.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <!-- Footer -->
        <div class="modal-modern-footer">
            <button type="button" class="modal-btn modal-btn-secondary" onclick="closeModal()">
                Batal
            </button>
            <button type="button" class="modal-btn modal-btn-secondary" id="cutiPrevBtn" onclick="cutiPreviousStep()" style="display: none;">
                <span class="material-symbols-outlined">arrow_back</span>
                Kembali
            </button>
            <button type="button" class="modal-btn modal-btn-primary" id="cutiNextBtn" onclick="cutiNextStep()" style="display: none; background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                Selanjutnya
                <span class="material-symbols-outlined">arrow_forward</span>
            </button>
            <button type="button" class="modal-btn modal-btn-warning" id="cutiSubmitBtn" onclick="submitCutiForm()" style="display: none;">
                <span class="material-symbols-outlined">check_circle</span>
                Ajukan Cuti
            </button>
        </div>
    </div>
</div>

<script>
// Prevent duplicate initialization
if (typeof window.cutiModalInitialized === 'undefined') {
    window.cutiModalInitialized = true;
    
    let cutiCurrentStep = 1;
    const cutiTotalSteps = 3;
    let cutiModalMode = 'member'; // 'member' atau 'admin'

// Open Modal - Same as user modal
function openModal() {
    console.log('🔍 Opening Cuti Modal...');
    const modal = document.getElementById('cutiModal');
    if (!modal) {
        console.error('❌ Modal element not found!');
        alert('Error: Modal tidak ditemukan!');
        return;
    }

    console.log('✅ Modal found, showing...');
    modal.style.display = 'flex';
    modal.style.zIndex = '99999';
    setTimeout(() => { modal.style.opacity = '1'; }, 10);
    modal.classList.add('active');
    document.body.style.overflow = 'hidden';
    cutiCurrentStep = 1;
    cutiModalMode = 'member';

    // Set status based on who is submitting
    const reviewStatusEl = document.getElementById('reviewStatus');
    if (reviewStatusEl) {
        // Default: Member submitting = Pending Approval
        reviewStatusEl.textContent = 'Pending Approval';
        reviewStatusEl.className = 'badge badge-modern badge-warning';
    }

    // Get fresh signature value from hidden input in page (set by PHP)
    const pageSignatureInput = document.querySelector('input[name="user_signature_hidden"]');
    const signatureInput = document.getElementById('user_signature');
    if (pageSignatureInput && signatureInput) {
        signatureInput.value = pageSignatureInput.value;
        console.log('✅ Signature loaded:', signatureInput.value ? 'HAS signature' : 'NO signature');
    }

    // Setup mode
    setupModalMode('member');
    updateCutiStepUI();
    resetCutiForm();
    console.log('✅✅✅ Modal opened successfully!');
}

// Open Add Cuti Modal (Admin Only)
function openAddCutiModal() {
    console.log('🔍 Opening Add Cuti Modal (Admin)...');
    const modal = document.getElementById('cutiModal');
    if (!modal) {
        console.error('❌ Modal element not found!');
        alert('Error: Modal tidak ditemukan!');
        return;
    }

    console.log('✅ Modal found, showing...');
    modal.style.display = 'flex';
    modal.style.zIndex = '99999';
    setTimeout(() => { modal.style.opacity = '1'; }, 10);
    modal.classList.add('active');
    document.body.style.overflow = 'hidden';
    cutiCurrentStep = 1;
    cutiModalMode = 'admin';

    // Setup mode
    setupModalMode('admin');
    updateCutiStepUI();
    resetCutiForm();
    loadMembersForAdmin();
    console.log('✅✅✅ Admin modal opened successfully!');
}

// Setup Modal Mode (Admin/Member)
function setupModalMode(mode) {
    const adminMemberSelectGroup = document.getElementById('adminMemberSelectGroup');
    const adminDebitKreditGroup = document.getElementById('adminDebitKreditGroup');
    const memberDateGroup = document.getElementById('memberDateGroup');
    const adminKeteranganGroup = document.getElementById('adminKeteranganGroup');
    const memberKeteranganGroup = document.getElementById('memberKeteranganGroup');
    const adminReviewGroup = document.getElementById('adminReviewGroup');
    const memberReviewGroup = document.getElementById('memberReviewGroup');

    if (mode === 'admin') {
        // Admin: show member select, debit/kredit radio
        if (adminMemberSelectGroup) adminMemberSelectGroup.style.display = 'block';
        if (adminDebitKreditGroup) adminDebitKreditGroup.style.display = 'block';
        if (memberDateGroup) memberDateGroup.style.display = 'none';
        if (adminKeteranganGroup) adminKeteranganGroup.style.display = 'block';
        if (memberKeteranganGroup) memberKeteranganGroup.style.display = 'none';
        if (adminReviewGroup) adminReviewGroup.style.display = 'block';
        if (memberReviewGroup) memberReviewGroup.style.display = 'none';

        // Update title
        document.getElementById('cutiModalTitle').textContent = 'Tambah Cuti Member';
        
        // Initialize Debit/Kredit toggle
        toggleAdminDebitKreditInput();
    } else {
        // Member: show date input
        if (adminMemberSelectGroup) adminMemberSelectGroup.style.display = 'none';
        if (adminDebitKreditGroup) adminDebitKreditGroup.style.display = 'none';
        if (memberDateGroup) memberDateGroup.style.display = 'block';
        if (adminKeteranganGroup) adminKeteranganGroup.style.display = 'none';
        if (memberKeteranganGroup) memberKeteranganGroup.style.display = 'block';
        if (adminReviewGroup) adminReviewGroup.style.display = 'none';
        if (memberReviewGroup) memberReviewGroup.style.display = 'block';

        document.getElementById('cutiModalTitle').textContent = 'Ajukan Cuti';
    }
}

// Load Members for Admin
function loadMembersForAdmin() {
    const memberSelect = document.getElementById('member_id');
    if (!memberSelect) return;

    // Clear existing options
    memberSelect.innerHTML = '<option value="">-- Pilih Member --</option>';

    // Fetch members via AJAX
    fetch('ajax/get_members_list.php')
        .then(response => response.json())
        .then(data => {
            if (data.members) {
                data.members.forEach(member => {
                    const option = document.createElement('option');
                    option.value = member.id;
                    option.textContent = member.name;
                    memberSelect.appendChild(option);
                });
                console.log('✅ Members loaded:', data.members.length);
            }
        })
        .catch(error => {
            console.error('❌ Error loading members:', error);
        });
}

// Calculate Admin Saldo Preview
function calculateAdminSaldo() {
    const debit = parseInt(document.getElementById('admin_debit').value) || 0;
    const kredit = parseInt(document.getElementById('admin_kredit').value) || 0;
    const saldo = kredit - debit;

    document.getElementById('adminDebitPreview').textContent = debit + ' hari';
    document.getElementById('adminKreditPreview').textContent = kredit + ' hari';
    document.getElementById('adminSaldoPreview').textContent = saldo + ' hari';

    // Color based on saldo
    const saldoEl = document.getElementById('adminSaldoPreview');
    if (saldo > 0) {
        saldoEl.className = 'text-info fw-bold mb-0';
    } else if (saldo < 0) {
        saldoEl.className = 'text-danger fw-bold mb-0';
    } else {
        saldoEl.className = 'text-white fw-bold mb-0';
    }
}

// Toggle Admin Debit/Kredit Input (NEW - Separate flow)
function toggleAdminDebitKreditInput() {
    const isDebit = document.getElementById('admin_transaksi_debit').checked;
    const debitDateGroup = document.getElementById('adminDebitDateGroup');
    const kreditManualGroup = document.getElementById('adminKreditManualGroup');

    if (isDebit) {
        // Debit mode: show date picker
        debitDateGroup.style.display = 'block';
        kreditManualGroup.style.display = 'none';
        
        // Update subtitle
        document.getElementById('cutiModalSubtitle').textContent = 'Step 1 dari 3: Pilih Periode Debit';
    } else {
        // Kredit mode: show manual input
        debitDateGroup.style.display = 'none';
        kreditManualGroup.style.display = 'block';
        
        // Update subtitle
        document.getElementById('cutiModalSubtitle').textContent = 'Step 1 dari 3: Input Kredit';
    }
}

// Calculate Admin Debit Days (from date range - same as Lapangan)
function calculateAdminDebitDays() {
    const startDate = document.getElementById('admin_tanggal_mulai').value;
    const endDate = document.getElementById('admin_tanggal_selesai').value;

    if (!startDate || !endDate) {
        document.getElementById('adminTotalCalendarPreview').textContent = '0 hari';
        document.getElementById('adminTotalWorkingPreview').textContent = '0 hari';
        document.getElementById('adminWeekendPreview').textContent = '0 hari';
        return;
    }

    const start = new Date(startDate);
    const end = new Date(endDate);

    if (start > end) {
        alert('⚠️ Tanggal selesai harus lebih besar dari tanggal mulai!');
        document.getElementById('admin_tanggal_selesai').value = '';
        return;
    }

    const totalCalendarDays = Math.floor((end - start) / (1000 * 60 * 60 * 24)) + 1;

    // Calculate working days, weekend, and holidays
    let workingDays = 0;
    let weekendDays = 0;
    let holidayDays = 0;
    let current = new Date(start);

    // Get holiday cache
    let holidayCache = {};
    if (typeof window.holidayCache !== 'undefined' && window.holidayCache) {
        holidayCache = window.holidayCache;
    }

    while (current <= end) {
        const day = current.getDay();
        const dateStr = current.toISOString().split('T')[0];

        if (day === 0 || day === 6) {
            weekendDays++;
        } else if (holidayCache[dateStr]) {
            holidayDays++;
        } else {
            workingDays++;
        }

        current.setDate(current.getDate() + 1);
    }

    // Update previews
    document.getElementById('adminTotalCalendarPreview').textContent = totalCalendarDays + ' hari';
    document.getElementById('adminTotalWorkingPreview').textContent = workingDays + ' hari';
    document.getElementById('adminWeekendPreview').textContent = weekendDays + ' hari';
    document.getElementById('adminHolidayPreview').textContent = holidayDays + ' hari';
}

// Calculate Admin Kredit Saldo (manual input)
function calculateAdminKreditSaldo() {
    const kredit = parseInt(document.getElementById('admin_kredit_manual').value) || 0;
    document.getElementById('adminKreditManualPreview').textContent = kredit + ' hari';
}

// Close Modal - Same as user modal
function closeModal() {
    const modal = document.getElementById('cutiModal');
    if (modal) {
        modal.style.opacity = '0';
        setTimeout(() => {
            modal.style.display = 'none';
            modal.style.zIndex = '-1';
            document.body.style.overflow = '';
        }, 300);
    }
}

// Reset Form
function resetCutiForm() {
    document.getElementById('cutiForm').reset();
    document.getElementById('edit_id').value = '0';
    
    // Reset member previews
    document.getElementById('totalCalendarPreview').textContent = '0 hari';
    document.getElementById('totalWorkingPreview').textContent = '0 hari';
    document.getElementById('cutiUsedPreview').textContent = '0 hari';
    
    // Reset admin debit previews
    document.getElementById('adminTotalCalendarPreview').textContent = '0 hari';
    document.getElementById('adminTotalWorkingPreview').textContent = '0 hari';
    document.getElementById('adminWeekendPreview').textContent = '0 hari';
    document.getElementById('adminHolidayPreview').textContent = '0 hari';
    
    // Reset admin kredit previews
    document.getElementById('adminKreditManualPreview').textContent = '0 hari';
    
    // Reset radio to debit (default)
    const debitRadio = document.getElementById('admin_transaksi_debit');
    if (debitRadio) debitRadio.checked = true;

    // Reset title based on mode
    if (cutiModalMode === 'admin') {
        document.getElementById('cutiModalTitle').textContent = 'Tambah Cuti Member';
    } else {
        document.getElementById('cutiModalTitle').textContent = 'Ajukan Cuti';
    }
}

// Update Step UI
function updateCutiStepUI() {
    const progress = ((cutiCurrentStep - 1) / (cutiTotalSteps - 1)) * 100;
    document.getElementById('cutiProgressLine').style.width = progress + '%';

    for (let i = 1; i <= cutiTotalSteps; i++) {
        const indicator = document.getElementById('cutiStep' + i + 'Indicator');
        const label = document.getElementById('cutiStep' + i + 'Label');
        const stepDiv = document.getElementById('cutiStep' + i);

        if (i < cutiCurrentStep) {
            indicator.className = 'progress-step-indicator completed';
            label.className = 'progress-step-label completed';
            indicator.innerHTML = '<span class="material-symbols-outlined">check</span>';
        } else if (i === cutiCurrentStep) {
            indicator.className = 'progress-step-indicator active';
            label.className = 'progress-step-label active';
            if (i === 1) indicator.innerHTML = '<span class="material-symbols-outlined">calendar_month</span>';
            if (i === 2) indicator.innerHTML = '<span class="material-symbols-outlined">description</span>';
            if (i === 3) indicator.innerHTML = '<span class="material-symbols-outlined">fact_check</span>';
        } else {
            indicator.className = 'progress-step-indicator pending';
            label.className = 'progress-step-label pending';
        }

        stepDiv.style.display = (i === cutiCurrentStep) ? 'block' : 'none';
    }

    const subtitles = ['', 'Periode Cuti', 'Detail Pengajuan', 'Review & Konfirmasi'];
    document.getElementById('cutiModalSubtitle').textContent = 'Step ' + cutiCurrentStep + ' dari ' + cutiTotalSteps + ': ' + subtitles[cutiCurrentStep];

    document.getElementById('cutiPrevBtn').style.display = cutiCurrentStep === 1 ? 'none' : 'flex';
    document.getElementById('cutiNextBtn').style.display = cutiCurrentStep === cutiTotalSteps ? 'none' : 'flex';
    document.getElementById('cutiSubmitBtn').style.display = cutiCurrentStep === cutiTotalSteps ? 'flex' : 'none';

    if (cutiCurrentStep === 3) {
        updateCutiReview();
    }
}

// Calculate Cuti Days - FIXED with proper holiday cache (same as Lapangan)
function calculateCutiDays() {
    console.log('🔍 Calculating cuti days...');
    const startDate = document.getElementById('tanggal_mulai').value;
    const endDate = document.getElementById('tanggal_selesai').value;

    if (!startDate || !endDate) {
        console.log('⚠️ No dates selected');
        document.getElementById('totalCalendarPreview').textContent = '0 hari';
        document.getElementById('totalWorkingPreview').textContent = '0 hari';
        document.getElementById('weekendPreview').textContent = '0 hari';
        document.getElementById('holidayPreview').textContent = '0 hari';
        document.getElementById('cutiUsedPreview').textContent = '0 hari';
        return;
    }

    const start = new Date(startDate);
    const end = new Date(endDate);

    if (start > end) {
        alert('⚠️ Tanggal selesai harus lebih besar dari tanggal mulai!');
        document.getElementById('tanggal_selesai').value = '';
        return;
    }

    const totalCalendarDays = Math.floor((end - start) / (1000 * 60 * 60 * 24)) + 1;
    console.log('Total calendar days:', totalCalendarDays);

    // Calculate working days, weekend, and holidays
    let workingDays = 0;
    let weekendDays = 0;
    let holidayDays = 0;
    let current = new Date(start);

    // Get holiday cache - check multiple sources
    let holidayCache = {};
    if (typeof window.holidayCache !== 'undefined' && window.holidayCache) {
        holidayCache = window.holidayCache;
        console.log('✅ Holiday cache loaded:', Object.keys(holidayCache).length, 'holidays');
    } else {
        console.warn('⚠️ Holiday cache not loaded!');
    }

    while (current <= end) {
        const day = current.getDay();
        const dateStr = current.toISOString().split('T')[0];

        console.log('Checking date:', dateStr, 'Day:', day, 'Is holiday:', holidayCache[dateStr] ? 'YES' : 'NO');

        if (day === 0 || day === 6) {
            weekendDays++;
            console.log('  → Weekend');
        } else if (holidayCache[dateStr]) {
            holidayDays++;
            console.log('  → Holiday:', holidayCache[dateStr]);
        } else {
            workingDays++;
            console.log('  → Working day');
        }

        current.setDate(current.getDate() + 1);
    }

    console.log('Results - Working:', workingDays, 'Weekend:', weekendDays, 'Holiday:', holidayDays);

    // Update previews
    document.getElementById('totalCalendarPreview').textContent = totalCalendarDays + ' hari';
    document.getElementById('totalWorkingPreview').textContent = workingDays + ' hari';
    document.getElementById('weekendPreview').textContent = weekendDays + ' hari';
    document.getElementById('holidayPreview').textContent = holidayDays + ' hari';
    document.getElementById('cutiUsedPreview').textContent = workingDays + ' hari';
}

// Update Review
function updateCutiReview() {
    if (cutiModalMode === 'admin') {
        updateAdminReview();
    } else {
        updateMemberReview();
    }
}

// Update Admin Review (UPDATED - Support Debit/Kredit separate flow)
function updateAdminReview() {
    const isDebit = document.getElementById('admin_transaksi_debit').checked;
    const keterangan = document.getElementById('admin_keterangan').value;
    const notes = document.getElementById('admin_notes').value;

    if (isDebit) {
        // Debit mode: get from date range
        const startDate = document.getElementById('admin_tanggal_mulai').value;
        const endDate = document.getElementById('admin_tanggal_selesai').value;
        
        let debit = 0;
        if (startDate && endDate) {
            const start = new Date(startDate);
            const end = new Date(endDate);
            
            if (start <= end) {
                let current = new Date(start);
                while (current <= end) {
                    const day = current.getDay();
                    if (day !== 0 && day !== 6) {
                        debit++;
                    }
                    current.setDate(current.getDate() + 1);
                }
            }
        }
        
        document.getElementById('reviewAdminDebit').textContent = debit + ' hari';
        document.getElementById('reviewAdminKredit').textContent = '0 hari';
        document.getElementById('reviewAdminSaldo').textContent = '-' + debit + ' hari';
        document.getElementById('reviewAdminSaldo').className = 'text-danger fw-bold mb-0';
        
        // Show period info
        document.getElementById('reviewAdminPeriod').style.display = 'block';
        document.getElementById('reviewAdminPeriodText').textContent = 
            (startDate || '-') + ' s/d ' + (endDate || '-');
    } else {
        // Kredit mode: get from manual input
        const kredit = parseInt(document.getElementById('admin_kredit_manual').value) || 0;
        
        document.getElementById('reviewAdminDebit').textContent = '0 hari';
        document.getElementById('reviewAdminKredit').textContent = kredit + ' hari';
        document.getElementById('reviewAdminSaldo').textContent = '+' + kredit + ' hari';
        document.getElementById('reviewAdminSaldo').className = 'text-info fw-bold mb-0';
        
        // Hide period info
        document.getElementById('reviewAdminPeriod').style.display = 'none';
    }

    document.getElementById('reviewAdminKeterangan').textContent = keterangan || '-';

    if (notes) {
        document.getElementById('reviewAdminNotesGroup').style.display = 'block';
        document.getElementById('reviewAdminNotes').textContent = notes;
    } else {
        document.getElementById('reviewAdminNotesGroup').style.display = 'none';
    }
}

// Update Member Review
function updateMemberReview() {
    const startDate = document.getElementById('tanggal_mulai').value;
    const endDate = document.getElementById('tanggal_selesai').value;
    const keterangan = document.getElementById('keterangan').value;
    const notes = document.getElementById('notes').value;

    if (startDate && endDate) {
        const start = new Date(startDate);
        const end = new Date(endDate);
        const totalDays = Math.floor((end - start) / (1000 * 60 * 60 * 24)) + 1;

        let workingDays = 0;
        let weekendDays = 0;
        let holidayDays = 0;
        let current = new Date(start);

        // Load holiday cache
        const holidayFile = 'ajax/holiday_cache.json';
        let holidayData = {};
        try {
            const xhr = new XMLHttpRequest();
            xhr.open('GET', holidayFile, false);
            xhr.send();
            if (xhr.status === 200) {
                holidayData = JSON.parse(xhr.responseText);
            }
        } catch(e) {
            console.log('Holiday cache not available');
        }

        while (current <= end) {
            const dateStr = current.toISOString().split('T')[0];
            const day = current.getDay();

            if (holidayData[dateStr]) {
                holidayDays++;
            } else if (day === 0 || day === 6) {
                weekendDays++;
            } else {
                workingDays++;
            }

            current.setDate(current.getDate() + 1);
        }

        document.getElementById('reviewPeriode').textContent =
            start.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) +
            ' - ' +
            end.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
        document.getElementById('reviewTotalHari').textContent = totalDays + ' hari';
        document.getElementById('reviewHariKerja').textContent = workingDays + ' hari';
        document.getElementById('reviewWeekend').textContent = weekendDays + ' hari';
        document.getElementById('reviewLibur').textContent = holidayDays + ' hari';
        document.getElementById('reviewCutiUsed').textContent = workingDays + ' hari';
    }

    document.getElementById('reviewKeterangan').textContent = keterangan || '-';

    if (notes) {
        document.getElementById('reviewNotesGroup').style.display = 'block';
        document.getElementById('reviewNotes').textContent = notes;
    } else {
        document.getElementById('reviewNotesGroup').style.display = 'none';
    }
}

// Next Step
function cutiNextStep() {
    if (cutiModalMode === 'admin') {
        // Admin mode validation
        if (cutiCurrentStep === 1) {
            const memberId = document.getElementById('member_id').value;
            const isDebit = document.getElementById('admin_transaksi_debit').checked;

            if (!memberId) {
                alert('⚠️ Harap pilih member!');
                return;
            }

            if (isDebit) {
                // Debit mode: check dates
                const startDate = document.getElementById('admin_tanggal_mulai').value;
                const endDate = document.getElementById('admin_tanggal_selesai').value;

                if (!startDate || !endDate) {
                    alert('⚠️ Harap pilih tanggal mulai dan selesai!');
                    return;
                }

                if (new Date(startDate) > new Date(endDate)) {
                    alert('⚠️ Tanggal selesai harus lebih besar dari tanggal mulai!');
                    return;
                }
            } else {
                // Kredit mode: check manual input
                const kredit = parseInt(document.getElementById('admin_kredit_manual').value) || 0;

                if (kredit === 0) {
                    alert('⚠️ Kredit harus diisi!');
                    return;
                }
            }
        }

        if (cutiCurrentStep === 2) {
            const keterangan = document.getElementById('admin_keterangan').value;
            if (!keterangan) {
                alert('⚠️ Harap isi keterangan!');
                return;
            }
        }
    } else {
        // Member mode validation
        if (cutiCurrentStep === 1) {
            const startDate = document.getElementById('tanggal_mulai').value;
            const endDate = document.getElementById('tanggal_selesai').value;

            if (!startDate || !endDate) {
                alert('⚠️ Harap pilih tanggal mulai dan selesai!');
                return;
            }

            if (new Date(startDate) > new Date(endDate)) {
                alert('⚠️ Tanggal selesai harus lebih besar dari tanggal mulai!');
                return;
            }
        }

        if (cutiCurrentStep === 2) {
            const keterangan = document.getElementById('keterangan').value;
            if (!keterangan) {
                alert('⚠️ Harap isi keterangan / tujuan cuti!');
                return;
            }
        }
    }

    cutiCurrentStep++;
    updateCutiStepUI();
}

// Previous Step
function cutiPreviousStep() {
    if (cutiCurrentStep > 1) {
        cutiCurrentStep--;
        updateCutiStepUI();
    }
}

// Submit Form
function submitCutiForm() {
    const editId = document.getElementById('edit_id').value;
    const signature = document.getElementById('user_signature').value;
    const memberId = document.getElementById('member_id') ? document.getElementById('member_id').value : null;

    if (cutiModalMode === 'admin') {
        // Admin mode: submit debit/kredit
        submitAdminForm(memberId, editId, signature);
    } else {
        // Member mode: submit dates
        submitMemberForm(editId, signature);
    }
}

// Submit Admin Form (Debit/Kredit - UPDATED for separate flow)
function submitAdminForm(memberId, editId, signature) {
    const isDebit = document.getElementById('admin_transaksi_debit').checked;
    const keterangan = document.getElementById('admin_keterangan').value;
    const notes = document.getElementById('admin_notes').value;

    if (!memberId) {
        alert('⚠️ Harap pilih member!');
        return;
    }

    if (!keterangan) {
        alert('⚠️ Harap isi keterangan!');
        return;
    }

    let debit = 0;
    let kredit = 0;
    let tanggalMulai = '';
    let tanggalSelesai = '';

    if (isDebit) {
        // Debit mode: calculate from date range
        tanggalMulai = document.getElementById('admin_tanggal_mulai').value;
        tanggalSelesai = document.getElementById('admin_tanggal_selesai').value;

        if (!tanggalMulai || !tanggalSelesai) {
            alert('⚠️ Harap pilih tanggal mulai dan selesai!');
            return;
        }

        const start = new Date(tanggalMulai);
        const end = new Date(tanggalSelesai);

        if (start > end) {
            alert('⚠️ Tanggal selesai harus lebih besar dari tanggal mulai!');
            return;
        }

        // Calculate working days (skip weekend & libur nasional)
        let holidayCache = {};
        if (typeof window.holidayCache !== 'undefined' && window.holidayCache) {
            holidayCache = window.holidayCache;
        }
        
        let current = new Date(start);
        while (current <= end) {
            const day = current.getDay();
            const dateStr = current.toISOString().split('T')[0];
            
            // Skip weekend (0 = Minggu, 6 = Sabtu)
            if (day === 0 || day === 6) {
                current.setDate(current.getDate() + 1);
                continue;
            }
            
            // Skip libur nasional
            if (holidayCache[dateStr]) {
                current.setDate(current.getDate() + 1);
                continue;
            }
            
            // Hari kerja
            debit++;
            current.setDate(current.getDate() + 1);
        }

        if (debit === 0) {
            alert('⚠️ Tidak ada hari kerja dalam periode yang dipilih!');
            return;
        }
    } else {
        // Kredit mode: get from manual input
        kredit = parseInt(document.getElementById('admin_kredit_manual').value) || 0;

        if (kredit === 0) {
            alert('⚠️ Kredit harus diisi!');
            return;
        }
    }

    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'index.php?page=cuti';

    const addField = (name, value) => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = name;
        input.value = value;
        form.appendChild(input);
    };

    addField('save', '1');
    addField('edit_id', editId);
    addField('member_id', memberId);
    addField('is_admin_add', '1');
    addField('admin_debit', debit);
    addField('admin_kredit', kredit);
    addField('admin_transaksi_jenis', isDebit ? 'debit' : 'kredit');
    
    // Add dates for debit mode
    if (isDebit) {
        addField('admin_tanggal_mulai', tanggalMulai);
        addField('admin_tanggal_selesai', tanggalSelesai);
    }
    
    addField('jenis', 'Cuti');
    addField('keterangan', keterangan);
    addField('notes', notes);
    
    // Add WhatsApp notification option
    const sendWhatsapp = document.getElementById('admin_send_whatsapp')?.checked ? '1' : '0';
    addField('admin_send_whatsapp', sendWhatsapp);
    
    // Don't send status from JS - let backend determine based on is_admin_add

    document.body.appendChild(form);
    console.log('✅ Admin form submitted!', isDebit ? 'Debit: ' + debit : 'Kredit: ' + kredit);
    form.submit();
}

// Submit Member Form (Dates)
function submitMemberForm(editId, signature) {
    const startDate = document.getElementById('tanggal_mulai').value;
    const endDate = document.getElementById('tanggal_selesai').value;
    const keterangan = document.getElementById('keterangan').value;
    const notes = document.getElementById('notes').value;

    if (!startDate || !endDate || !keterangan) {
        alert('⚠️ Harap lengkapi semua field yang wajib diisi!');
        return;
    }

    if (!signature) {
        alert('⚠️ Anda harus mengatur tanda tangan digital di halaman Settings sebelum mengajukan cuti!');
        return;
    }

    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'index.php?page=cuti';

    const addField = (name, value) => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = name;
        input.value = value;
        form.appendChild(input);
    };

    addField('save', '1');
    addField('edit_id', editId);
    addField('tanggal_mulai', startDate);
    addField('tanggal_selesai', endDate);
    addField('jenis', 'Cuti');
    addField('keterangan', keterangan);
    addField('notes', notes);
    addField('user_signature', signature);

    document.body.appendChild(form);
    console.log('✅ Member form submitted!');
    form.submit();
}

// Edit Modal
function openEditModal(id, tglMulai, tglSelesai, keterangan, debit, kredit) {
    // Check signature before allowing edit
    const pageSignatureInput = document.querySelector('input[name="user_signature_hidden"]');
    const hasSignature = pageSignatureInput && pageSignatureInput.value !== '';
    
    if (!hasSignature) {
        alert('⚠️ Anda harus mengatur tanda tangan digital di halaman Settings sebelum dapat mengedit data cuti!');
        window.location.href = '?page=settings';
        return;
    }
    
    openModal();

    document.getElementById('cutiModalTitle').textContent = 'Edit Pengajuan Cuti';
    document.getElementById('edit_id').value = id;
    document.getElementById('tanggal_mulai').value = tglMulai;
    document.getElementById('tanggal_selesai').value = tglSelesai;
    document.getElementById('keterangan').value = keterangan;

    calculateCutiDays();
    cutiNextStep();
}

} // End of initialization check
</script>
