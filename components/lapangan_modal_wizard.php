<!-- Lapangan Modal Wizard -->
<div id="lapanganModal" class="modal-modern-backdrop" style="display: none; opacity: 0; z-index: 999995; position: fixed; inset: 0; overflow-y: auto; align-items: center; justify-content: center;">
    <div class="modal-modern">
        <!-- Header -->
        <div class="modal-modern-header">
            <div class="modal-modern-title">
                <div class="modal-modern-icon" style="background: rgba(16,185,129,0.2);">
                    <span class="material-symbols-outlined" style="color: #10b981;">work</span>
                </div>
                <div class="modal-modern-text">
                    <h5 id="lapanganModalTitle">Laporan Dinas Lapangan</h5>
                    <p id="lapanganModalSubtitle">Step 1 dari 3: Periode Dinas</p>
                </div>
            </div>
            <button type="button" class="modal-modern-close" onclick="closeLapanganModal()">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <!-- Progress Bar -->
        <div class="modal-progress" id="lapanganProgressContainer">
            <div class="progress-container">
                <div class="progress-line-bg"></div>
                <div id="lapanganProgressLine" class="progress-line-fill"></div>

                <div class="progress-step">
                    <div id="lapanganStep1Indicator" class="progress-step-indicator active">
                        <span class="material-symbols-outlined">calendar_month</span>
                    </div>
                    <span id="lapanganStep1Label" class="progress-step-label active">Periode</span>
                </div>

                <div class="progress-step">
                    <div id="lapanganStep2Indicator" class="progress-step-indicator pending">
                        <span class="material-symbols-outlined">description</span>
                    </div>
                    <span id="lapanganStep2Label" class="progress-step-label pending">Detail</span>
                </div>

                <div class="progress-step">
                    <div id="lapanganStep3Indicator" class="progress-step-indicator pending">
                        <span class="material-symbols-outlined">fact_check</span>
                    </div>
                    <span id="lapanganStep3Label" class="progress-step-label pending">Review</span>
                </div>
            </div>
        </div>

        <!-- Body -->
        <div class="modal-modern-body">
            <form id="lapanganForm" method="POST">
                <input type="hidden" name="save" value="1">
                <input type="hidden" id="lapangan_edit_id" name="edit_id" value="0">

                <!-- STEP 1: Periode Dinas -->
                <div id="lapanganStep1" class="lapangan-form-step">
                    <h6 class="text-white fw-bold mb-3" style="font-size: 1rem;">
                        <span class="material-symbols-outlined align-middle text-success">calendar_month</span>
                        Pilih Periode Dinas
                    </h6>

                    <!-- Member Selection (Admin Only) -->
                    <div class="modal-form-group" id="adminMemberSelectGroup" style="display: none;">
                        <label class="modal-form-label">
                            <span class="material-symbols-outlined align-middle fs-6">person_add</span>
                            Pilih Member <span class="required">*</span>
                        </label>
                        <select id="lapangan_member_id" name="member_id" class="modal-form-input" required>
                            <option value="">-- Pilih Member --</option>
                        </select>
                        <small class="text-white-50" style="font-size: 10px;">👤 Member yang akan ditambahkan lapangan</small>
                    </div>

                    <div class="modal-grid-2">
                        <div class="modal-form-group">
                            <label class="modal-form-label">
                                <span class="material-symbols-outlined align-middle fs-6">event</span>
                                Tanggal Mulai <span class="required">*</span>
                            </label>
                            <input type="date"
                                   id="lapangan_tanggal_mulai"
                                   name="tanggal_mulai"
                                   class="modal-form-input"
                                   required>
                            <small class="text-white-50" style="font-size: 10px;">📅 Tanggal mulai dinas</small>
                        </div>

                        <div class="modal-form-group">
                            <label class="modal-form-label">
                                <span class="material-symbols-outlined align-middle fs-6">event_available</span>
                                Tanggal Selesai <span class="required">*</span>
                            </label>
                            <input type="date"
                                   id="lapangan_tanggal_selesai"
                                   name="tanggal_selesai"
                                   class="modal-form-input"
                                   required>
                            <small class="text-white-50" style="font-size: 10px;">📅 Tanggal selesai dinas</small>
                        </div>
                    </div>

                    <div class="modern-card mt-3" style="background: rgba(16,185,129,0.1); border: 1px solid rgba(16,185,129,0.3);">
                        <p class="text-white-50 small mb-2">📊 Rincian Hari:</p>
                        <div class="row g-2">
                            <!-- Baris 1: Total dan Cuti -->
                            <div class="col-6 col-md-3">
                                <div style="background: rgba(255,255,255,0.05); padding: 8px; border-radius: 8px;">
                                    <p class="text-white-50 mb-1 small">Total Hari</p>
                                    <p class="text-white fw-bold mb-0" id="lapanganTotalPreview">0 hari</p>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div style="background: rgba(255,255,255,0.05); padding: 8px; border-radius: 8px;">
                                    <p class="text-white-50 mb-1 small">Cuti Didapat</p>
                                    <p class="text-success fw-bold mb-0" id="lapanganCutiPreview">+0 hari</p>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div style="background: rgba(255,255,255,0.05); padding: 8px; border-radius: 8px;">
                                    <p class="text-white-50 mb-1 small">Hari Kerja</p>
                                    <p class="text-info fw-bold mb-0" id="lapanganWeekdayPreview">0 hari</p>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div style="background: rgba(255,255,255,0.05); padding: 8px; border-radius: 8px;">
                                    <p class="text-white-50 mb-1 small">Weekend</p>
                                    <p class="text-warning fw-bold mb-0" id="lapanganWeekendPreview">0 hari</p>
                                </div>
                            </div>
                            <!-- Baris 2: Libur dan Pendapatan -->
                            <div class="col-6 col-md-3">
                                <div style="background: rgba(255,255,255,0.05); padding: 8px; border-radius: 8px;">
                                    <p class="text-white-50 mb-1 small">Libur Nasional</p>
                                    <p class="text-danger fw-bold mb-0" id="lapanganHolidayPreview">0 hari</p>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div style="background: rgba(255,255,255,0.05); padding: 8px; border-radius: 8px;">
                                    <p class="text-white-50 mb-1 small">Pendapatan Weekday</p>
                                    <p class="text-info fw-bold mb-0" id="lapanganWeekdayFeePreview">Rp 0</p>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div style="background: rgba(255,255,255,0.05); padding: 8px; border-radius: 8px;">
                                    <p class="text-white-50 mb-1 small">Pendapatan Weekend</p>
                                    <p class="text-warning fw-bold mb-0" id="lapanganWeekendFeePreview">Rp 0</p>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div style="background: rgba(255,255,255,0.05); padding: 8px; border-radius: 8px;">
                                    <p class="text-white-50 mb-1 small">Pendapatan Libur</p>
                                    <p class="text-danger fw-bold mb-0" id="lapanganHolidayFeePreview">Rp 0</p>
                                </div>
                            </div>
                        </div>
                        <!-- Total Pendapatan -->
                        <div class="mt-2 pt-2" style="border-top: 1px dashed rgba(255,255,255,0.2);">
                            <div class="d-flex justify-content-between align-items-center">
                                <p class="text-white-50 small mb-0">Total Estimasi Pendapatan:</p>
                                <p class="text-success fw-bold mb-0" id="lapanganTotalFeePreview" style="font-size: 1.1rem;">Rp 0</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- STEP 2: Detail Dinas -->
                <div id="lapanganStep2" class="lapangan-form-step" style="display: none;">
                    <h6 class="text-white fw-bold mb-3" style="font-size: 1rem;">
                        <span class="material-symbols-outlined align-middle text-success">description</span>
                        Detail Dinas Lapangan
                    </h6>

                    <div class="modal-form-group">
                        <label class="modal-form-label">
                            <span class="material-symbols-outlined align-middle fs-6">confirmation_number</span>
                            Keterangan / Project <span class="required">*</span>
                        </label>
                        <textarea id="lapangan_keterangan"
                                  name="keterangan"
                                  class="modal-form-input"
                                  rows="3"
                                  required
                                  placeholder="Contoh: Instalasi jaringan, Maintenance router, dll"></textarea>
                        <small class="text-white-50" style="font-size: 10px;">Jelaskan pekerjaan yang akan dilakukan</small>
                    </div>

                    <div class="modal-form-group">
                        <label class="modal-form-label">
                            <span class="material-symbols-outlined align-middle fs-6">note_add</span>
                            Catatan Tambahan (Opsional)
                        </label>
                        <textarea id="lapangan_notes"
                                  name="notes"
                                  class="modal-form-input"
                                  rows="2"
                                  placeholder="Catatan atau informasi tambahan"></textarea>
                        <small class="text-white-50" style="font-size: 10px;">Informasi tambahan tentang pekerjaan</small>
                    </div>

                    <div class="modern-card mt-3" style="background: rgba(16,185,129,0.1); border-left: 4px solid #10b981;">
                        <div class="d-flex align-items-start gap-3">
                            <span class="material-symbols-outlined text-success" style="font-size: 24px;">info</span>
                            <div>
                                <p class="text-white fw-bold mb-1 small">Info Cuti Lapangan</p>
                                <ul class="text-white-50 small mb-0" style="padding-left: 16px;">
                                    <li>Setiap 10 hari lapangan = +1 hari cuti</li>
                                    <li>Semua hari dihitung (termasuk weekend & libur)</li>
                                    <li>Lapangan langsung approved</li>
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
                                    Member akan menerima pesan WhatsApp tentang dinas lapangan dan kredit cuti yang didapat
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- STEP 3: Review & Confirm -->
                <div id="lapanganStep3" class="lapangan-form-step" style="display: none;">
                    <h6 class="text-white fw-bold mb-3" style="font-size: 1rem;">
                        <span class="material-symbols-outlined align-middle text-success">fact_check</span>
                        Review Laporan
                    </h6>

                    <div class="modern-card mb-3" style="background: rgba(255,255,255,0.03);">
                        <div class="d-flex align-items-center gap-3 mb-3 pb-3" style="border-bottom: 1px solid rgba(255,255,255,0.1);">
                            <div class="stat-icon" style="background: rgba(16,185,129,0.2);">
                                <span class="material-symbols-outlined" style="color: #10b981;">work</span>
                            </div>
                            <div>
                                <p class="text-white-50 small mb-1">Periode Dinas</p>
                                <p class="text-white fw-bold mb-0" id="lapanganReviewPeriode">-</p>
                            </div>
                        </div>

                        <!-- Rincian Hari -->
                        <p class="text-white-50 small mb-2">📊 Rincian Hari:</p>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <div style="background: rgba(255,255,255,0.05); padding: 8px; border-radius: 8px;">
                                    <p class="text-white-50 mb-1 small">Total Hari</p>
                                    <p class="text-white fw-bold mb-0" id="lapanganReviewTotalHari">0 hari</p>
                                </div>
                            </div>
                            <div class="col-6">
                                <div style="background: rgba(255,255,255,0.05); padding: 8px; border-radius: 8px;">
                                    <p class="text-white-50 mb-1 small">Cuti Didapat</p>
                                    <p class="text-success fw-bold mb-0" id="lapanganReviewCuti">+0 hari</p>
                                </div>
                            </div>
                            <div class="col-4">
                                <div style="background: rgba(255,255,255,0.05); padding: 8px; border-radius: 8px;">
                                    <p class="text-white-50 mb-1 small">Hari Kerja</p>
                                    <p class="text-info fw-bold mb-0" id="lapanganReviewWeekday">0 hari</p>
                                </div>
                            </div>
                            <div class="col-4">
                                <div style="background: rgba(255,255,255,0.05); padding: 8px; border-radius: 8px;">
                                    <p class="text-white-50 mb-1 small">Weekend</p>
                                    <p class="text-warning fw-bold mb-0" id="lapanganReviewWeekend">0 hari</p>
                                </div>
                            </div>
                            <div class="col-4">
                                <div style="background: rgba(255,255,255,0.05); padding: 8px; border-radius: 8px;">
                                    <p class="text-white-50 mb-1 small">Libur Nasional</p>
                                    <p class="text-danger fw-bold mb-0" id="lapanganReviewHoliday">0 hari</p>
                                </div>
                            </div>
                        </div>

                        <!-- Rincian Pendapatan -->
                        <p class="text-white-50 small mb-2">💰 Rincian Pendapatan:</p>
                        <div class="row g-2 mb-3">
                            <div class="col-4">
                                <div style="background: rgba(255,255,255,0.05); padding: 8px; border-radius: 8px;">
                                    <p class="text-white-50 mb-1 small">Pend. Weekday</p>
                                    <p class="text-info fw-bold mb-0" id="lapanganReviewWeekdayFee">Rp 0</p>
                                </div>
                            </div>
                            <div class="col-4">
                                <div style="background: rgba(255,255,255,0.05); padding: 8px; border-radius: 8px;">
                                    <p class="text-white-50 mb-1 small">Pend. Weekend</p>
                                    <p class="text-warning fw-bold mb-0" id="lapanganReviewWeekendFee">Rp 0</p>
                                </div>
                            </div>
                            <div class="col-4">
                                <div style="background: rgba(255,255,255,0.05); padding: 8px; border-radius: 8px;">
                                    <p class="text-white-50 mb-1 small">Pend. Libur</p>
                                    <p class="text-danger fw-bold mb-0" id="lapanganReviewHolidayFee">Rp 0</p>
                                </div>
                            </div>
                        </div>

                        <!-- Total Pendapatan -->
                        <div class="mt-2 pt-2" style="border-top: 1px dashed rgba(255,255,255,0.2);">
                            <div class="d-flex justify-content-between align-items-center">
                                <p class="text-white-50 small mb-0">Total Estimasi Pendapatan:</p>
                                <p class="text-success fw-bold mb-0" id="lapanganReviewTotalFee" style="font-size: 1.1rem;">Rp 0</p>
                            </div>
                        </div>

                        <div class="row g-3 mt-3">
                            <div class="col-6">
                                <p class="text-white-50 small mb-1">Status</p>
                                <span class="badge badge-modern badge-warning" id="lapanganReviewStatus">Pending</span>
                            </div>
                        </div>
                    </div>

                    <div class="modal-form-group">
                        <label class="modal-form-label">Keterangan</label>
                        <p class="text-white" id="lapanganReviewKeterangan">-</p>
                    </div>

                    <div class="modal-form-group" id="lapanganReviewNotesGroup" style="display: none;">
                        <label class="modal-form-label">Catatan Tambahan</label>
                        <p class="text-white-50 small" id="lapanganReviewNotes">-</p>
                    </div>

                    <div class="modern-card mt-3" style="background: rgba(245,158,11,0.1); border-left: 4px solid #f59e0b;">
                        <div class="d-flex align-items-start gap-3">
                            <span class="material-symbols-outlined text-warning" style="font-size: 24px;">pending_actions</span>
                            <div>
                                <p class="text-white fw-bold mb-1 small" id="lapanganReadyTitle">Laporan Siap Disubmit!</p>
                                <p class="text-white-50 small mb-0" id="lapanganReadyText">
                                    Laporan lapangan akan menunggu persetujuan dari atasan.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <!-- Footer -->
        <div class="modal-modern-footer">
            <button type="button" class="modal-btn modal-btn-secondary" onclick="closeLapanganModal()">
                Batal
            </button>
            <button type="button" class="modal-btn modal-btn-secondary" id="lapanganPrevBtn" onclick="lapanganPreviousStep()" style="display: none;">
                <span class="material-symbols-outlined">arrow_back</span>
                Kembali
            </button>
            <button type="button" class="modal-btn modal-btn-primary" id="lapanganNextBtn" onclick="lapanganNextStep()" style="display: none; background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                Selanjutnya
                <span class="material-symbols-outlined">arrow_forward</span>
            </button>
            <button type="button" class="modal-btn modal-btn-success" id="lapanganSubmitBtn" onclick="submitLapanganForm()" style="display: none;">
                <span class="material-symbols-outlined">check_circle</span>
                Submit Laporan
            </button>
        </div>
    </div>
</div>

<script>
// Prevent duplicate initialization
if (typeof window.lapanganModalInitialized === 'undefined') {
    window.lapanganModalInitialized = true;
    
    let lapanganCurrentStep = 1;
    const lapanganTotalSteps = 3;

function openLapanganModal() {
    console.log('🔍 openLapanganModal called');
    const modal = document.getElementById('lapanganModal');
    console.log('📦 Modal element:', modal);

    if (!modal) {
        console.error('❌ Modal element not found!');
        alert('Error: Modal tidak ditemukan. Silakan refresh halaman.');
        return;
    }

    modal.classList.add('active');
    modal.style.display = 'flex';
    modal.style.opacity = '1';
    document.body.style.overflow = 'hidden';
    lapanganCurrentStep = 1;
    updateLapanganStepUI();
    resetLapanganForm();
    
    // Setup event listeners for date inputs
    setupLapanganDateListeners();
    
    console.log('✅ Modal opened successfully');
}

// Setup date input listeners
function setupLapanganDateListeners() {
    const startDateInput = document.getElementById('lapangan_tanggal_mulai');
    const endDateInput = document.getElementById('lapangan_tanggal_selesai');
    
    if (startDateInput) {
        startDateInput.addEventListener('input', calculateLapanganDays);
        startDateInput.addEventListener('change', calculateLapanganDays);
        console.log('✅ Start date listeners attached');
    }
    
    if (endDateInput) {
        endDateInput.addEventListener('input', calculateLapanganDays);
        endDateInput.addEventListener('change', calculateLapanganDays);
        console.log('✅ End date listeners attached');
    }
}

function closeLapanganModal() {
    const modal = document.getElementById('lapanganModal');
    modal.classList.remove('active');
    setTimeout(() => {
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }, 300);
}

function resetLapanganForm() {
    document.getElementById('lapanganForm').reset();
    document.getElementById('lapangan_edit_id').value = '0';
    document.getElementById('lapanganModalTitle').textContent = 'Laporan Dinas Lapangan';
    
    // Reset Step 1 Preview
    document.getElementById('lapanganTotalPreview').textContent = '0 hari';
    document.getElementById('lapanganCutiPreview').textContent = '+0 hari';
    document.getElementById('lapanganWeekdayPreview').textContent = '0 hari';
    document.getElementById('lapanganWeekendPreview').textContent = '0 hari';
    document.getElementById('lapanganHolidayPreview').textContent = '0 hari';
    document.getElementById('lapanganWeekdayFeePreview').textContent = 'Rp 0';
    document.getElementById('lapanganWeekendFeePreview').textContent = 'Rp 0';
    document.getElementById('lapanganHolidayFeePreview').textContent = 'Rp 0';
    document.getElementById('lapanganTotalFeePreview').textContent = 'Rp 0';
    
    // Reset Review
    document.getElementById('lapanganReviewPeriode').textContent = '-';
    document.getElementById('lapanganReviewTotalHari').textContent = '0 hari';
    document.getElementById('lapanganReviewCuti').textContent = '+0 hari';
    document.getElementById('lapanganReviewWeekday').textContent = '0 hari';
    document.getElementById('lapanganReviewWeekend').textContent = '0 hari';
    document.getElementById('lapanganReviewHoliday').textContent = '0 hari';
    document.getElementById('lapanganReviewWeekdayFee').textContent = 'Rp 0';
    document.getElementById('lapanganReviewWeekendFee').textContent = 'Rp 0';
    document.getElementById('lapanganReviewHolidayFee').textContent = 'Rp 0';
    document.getElementById('lapanganReviewTotalFee').textContent = 'Rp 0';
}

function updateLapanganStepUI() {
    const progress = ((lapanganCurrentStep - 1) / (lapanganTotalSteps - 1)) * 100;
    document.getElementById('lapanganProgressLine').style.width = progress + '%';

    for (let i = 1; i <= lapanganTotalSteps; i++) {
        const indicator = document.getElementById('lapanganStep' + i + 'Indicator');
        const label = document.getElementById('lapanganStep' + i + 'Label');
        const stepDiv = document.getElementById('lapanganStep' + i);

        if (i < lapanganCurrentStep) {
            indicator.className = 'progress-step-indicator completed';
            label.className = 'progress-step-label completed';
            indicator.innerHTML = '<span class="material-symbols-outlined">check</span>';
        } else if (i === lapanganCurrentStep) {
            indicator.className = 'progress-step-indicator active';
            label.className = 'progress-step-label active';
            if (i === 1) indicator.innerHTML = '<span class="material-symbols-outlined">calendar_month</span>';
            if (i === 2) indicator.innerHTML = '<span class="material-symbols-outlined">description</span>';
            if (i === 3) indicator.innerHTML = '<span class="material-symbols-outlined">fact_check</span>';
        } else {
            indicator.className = 'progress-step-indicator pending';
            label.className = 'progress-step-label pending';
        }

        stepDiv.style.display = (i === lapanganCurrentStep) ? 'block' : 'none';
    }

    const subtitles = ['', 'Periode Dinas', 'Detail Laporan', 'Review & Submit'];
    document.getElementById('lapanganModalSubtitle').textContent = 'Step ' + lapanganCurrentStep + ' dari ' + lapanganTotalSteps + ': ' + subtitles[lapanganCurrentStep];

    document.getElementById('lapanganPrevBtn').style.display = lapanganCurrentStep === 1 ? 'none' : 'flex';
    document.getElementById('lapanganNextBtn').style.display = lapanganCurrentStep === lapanganTotalSteps ? 'none' : 'flex';
    document.getElementById('lapanganSubmitBtn').style.display = lapanganCurrentStep === lapanganTotalSteps ? 'flex' : 'none';

    if (lapanganCurrentStep === 3) {
        updateLapanganReview();
    }
}

function calculateLapanganDays() {
    console.log('🔍 Calculating lapangan days...');
    const startDate = document.getElementById('lapangan_tanggal_mulai').value;
    const endDate = document.getElementById('lapangan_tanggal_selesai').value;

    console.log('Start Date:', startDate, 'End Date:', endDate);

    if (!startDate || !endDate) {
        console.log('⚠️ No dates selected');
        return;
    }

    const start = new Date(startDate);
    const end = new Date(endDate);

    console.log('Start:', start, 'End:', end);

    if (start > end) {
        alert('⚠️ Tanggal selesai harus lebih besar dari tanggal mulai!');
        document.getElementById('lapangan_tanggal_selesai').value = '';
        return;
    }

    // Calculate days breakdown
    const totalDays = Math.floor((end - start) / (1000 * 60 * 60 * 24)) + 1;
    let weekdayDays = 0;
    let weekendDays = 0;
    let holidayDays = 0;

    // Get holiday cache
    let holidayCache = {};
    if (typeof window.holidayCache !== 'undefined' && window.holidayCache) {
        holidayCache = window.holidayCache;
        console.log('✅ Holiday cache loaded:', Object.keys(holidayCache).length, 'holidays');
    } else {
        console.warn('⚠️ Holiday cache not loaded!');
    }

    let current = new Date(start);
    while (current <= end) {
        const day = current.getDay();
        const dateStr = current.toISOString().split('T')[0];

        if (holidayCache[dateStr]) {
            holidayDays++;
            console.log('  → Holiday:', dateStr, holidayCache[dateStr]);
        } else if (day === 0 || day === 6) {
            weekendDays++;
            console.log('  → Weekend:', dateStr);
        } else {
            weekdayDays++;
            console.log('  → Weekday:', dateStr);
        }

        current.setDate(current.getDate() + 1);
    }

    console.log('Results - Total:', totalDays, 'Weekday:', weekdayDays, 'Weekend:', weekendDays, 'Holiday:', holidayDays);

    // Calculate cuti earned (1 hari cuti per 10 hari lapangan)
    const cutiEarned = Math.floor(totalDays / 10);

    // Calculate fees (asumsi: Weekday=100k, Weekend=150k, Libur=200k)
    const weekdayFee = weekdayDays * 100000;
    const weekendFee = weekendDays * 150000;
    const holidayFee = holidayDays * 200000;
    const totalFee = weekdayFee + weekendFee + holidayFee;

    console.log('Fees - Weekday:', weekdayFee, 'Weekend:', weekendFee, 'Holiday:', holidayFee, 'Total:', totalFee);

    // Update Step 1 Preview - dengan pengecekan elemen
    const elements = {
        'lapanganTotalPreview': totalDays + ' hari',
        'lapanganCutiPreview': '+' + cutiEarned + ' hari',
        'lapanganWeekdayPreview': weekdayDays + ' hari',
        'lapanganWeekendPreview': weekendDays + ' hari',
        'lapanganHolidayPreview': holidayDays + ' hari',
        'lapanganWeekdayFeePreview': 'Rp ' + weekdayFee.toLocaleString('id-ID'),
        'lapanganWeekendFeePreview': 'Rp ' + weekendFee.toLocaleString('id-ID'),
        'lapanganHolidayFeePreview': 'Rp ' + holidayFee.toLocaleString('id-ID'),
        'lapanganTotalFeePreview': 'Rp ' + totalFee.toLocaleString('id-ID')
    };

    for (const [id, value] of Object.entries(elements)) {
        const el = document.getElementById(id);
        if (el) {
            el.textContent = value;
            console.log('✅ Updated', id, ':', value);
        } else {
            console.error('❌ Element not found:', id);
        }
    }
}

function updateLapanganReview() {
    const startDate = document.getElementById('lapangan_tanggal_mulai').value;
    const endDate = document.getElementById('lapangan_tanggal_selesai').value;
    const keterangan = document.getElementById('lapangan_keterangan').value;
    const notes = document.getElementById('lapangan_notes').value;

    if (startDate && endDate) {
        const start = new Date(startDate);
        const end = new Date(endDate);
        
        // Calculate days breakdown
        const totalDays = Math.floor((end - start) / (1000 * 60 * 60 * 24)) + 1;
        let weekdayDays = 0;
        let weekendDays = 0;
        let holidayDays = 0;

        // Get holiday cache
        let holidayCache = {};
        if (typeof window.holidayCache !== 'undefined' && window.holidayCache) {
            holidayCache = window.holidayCache;
        }

        let current = new Date(start);
        while (current <= end) {
            const day = current.getDay();
            const dateStr = current.toISOString().split('T')[0];

            if (holidayCache[dateStr]) {
                holidayDays++;
            } else if (day === 0 || day === 6) {
                weekendDays++;
            } else {
                weekdayDays++;
            }

            current.setDate(current.getDate() + 1);
        }

        const cutiEarned = Math.floor(totalDays / 10);

        // Calculate fees
        const weekdayFee = weekdayDays * 100000;
        const weekendFee = weekendDays * 150000;
        const holidayFee = holidayDays * 200000;
        const totalFee = weekdayFee + weekendFee + holidayFee;

        // Update Review UI
        document.getElementById('lapanganReviewPeriode').textContent =
            start.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) +
            ' - ' +
            end.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
        
        document.getElementById('lapanganReviewTotalHari').textContent = totalDays + ' hari';
        document.getElementById('lapanganReviewCuti').textContent = '+' + cutiEarned + ' hari';
        document.getElementById('lapanganReviewWeekday').textContent = weekdayDays + ' hari';
        document.getElementById('lapanganReviewWeekend').textContent = weekendDays + ' hari';
        document.getElementById('lapanganReviewHoliday').textContent = holidayDays + ' hari';
        
        document.getElementById('lapanganReviewWeekdayFee').textContent = 'Rp ' + weekdayFee.toLocaleString('id-ID');
        document.getElementById('lapanganReviewWeekendFee').textContent = 'Rp ' + weekendFee.toLocaleString('id-ID');
        document.getElementById('lapanganReviewHolidayFee').textContent = 'Rp ' + holidayFee.toLocaleString('id-ID');
        document.getElementById('lapanganReviewTotalFee').textContent = 'Rp ' + totalFee.toLocaleString('id-ID');
    }

    document.getElementById('lapanganReviewKeterangan').textContent = keterangan || '-';

    if (notes) {
        document.getElementById('lapanganReviewNotesGroup').style.display = 'block';
        document.getElementById('lapanganReviewNotes').textContent = notes;
    } else {
        document.getElementById('lapanganReviewNotesGroup').style.display = 'none';
    }

    // Set status based on user role
    const statusBadge = document.getElementById('lapanganReviewStatus');
    const readyTitle = document.getElementById('lapanganReadyTitle');
    const readyText = document.getElementById('lapanganReadyText');
    const infoCard = readyTitle.closest('.modern-card');

    // Check if admin is adding for member (has member_id field)
    const memberIdInput = document.getElementById('lapangan_member_id');
    const isAdminSubmit = memberIdInput && memberIdInput.value !== '';

    if (isAdminSubmit) {
        // Admin adding for member = Approved
        statusBadge.textContent = 'Approved';
        statusBadge.className = 'badge badge-modern badge-success';
        readyTitle.textContent = 'Laporan Siap Disubmit!';
        readyText.textContent = 'Laporan lapangan akan langsung disetujui dan cuti akan otomatis ditambahkan ke saldo member.';
        infoCard.style.background = 'rgba(16,185,129,0.1)';
        infoCard.style.borderLeftColor = '#10b981';
        infoCard.querySelector('.material-symbols-outlined').textContent = 'check_circle';
        infoCard.querySelector('.material-symbols-outlined').className = 'material-symbols-outlined text-success';
    } else {
        // Member submitting = Pending
        statusBadge.textContent = 'Pending';
        statusBadge.className = 'badge badge-modern badge-warning';
        readyTitle.textContent = 'Laporan Siap Disubmit!';
        readyText.textContent = 'Laporan lapangan akan menunggu persetujuan dari atasan.';
        infoCard.style.background = 'rgba(245,158,11,0.1)';
        infoCard.style.borderLeftColor = '#f59e0b';
        infoCard.querySelector('.material-symbols-outlined').textContent = 'pending_actions';
        infoCard.querySelector('.material-symbols-outlined').className = 'material-symbols-outlined text-warning';
    }
}

function lapanganNextStep() {
    if (lapanganCurrentStep === 1) {
        const startDate = document.getElementById('lapangan_tanggal_mulai').value;
        const endDate = document.getElementById('lapangan_tanggal_selesai').value;

        if (!startDate || !endDate) {
            alert('⚠️ Harap pilih tanggal mulai dan selesai!');
            return;
        }

        if (new Date(startDate) > new Date(endDate)) {
            alert('⚠️ Tanggal selesai harus lebih besar dari tanggal mulai!');
            return;
        }

        calculateLapanganDays();
    }

    if (lapanganCurrentStep === 2) {
        const keterangan = document.getElementById('lapangan_keterangan').value;
        if (!keterangan) {
            alert('⚠️ Harap isi keterangan / project!');
            return;
        }
    }

    lapanganCurrentStep++;
    updateLapanganStepUI();
}

function lapanganPreviousStep() {
    if (lapanganCurrentStep > 1) {
        lapanganCurrentStep--;
        updateLapanganStepUI();
    }
}

function submitLapanganForm() {
    const startDate = document.getElementById('lapangan_tanggal_mulai').value;
    const endDate = document.getElementById('lapangan_tanggal_selesai').value;
    const keterangan = document.getElementById('lapangan_keterangan').value;
    const notes = document.getElementById('lapangan_notes').value;
    const editId = document.getElementById('lapangan_edit_id').value;
    const memberId = document.getElementById('lapangan_member_id') ? document.getElementById('lapangan_member_id').value : null;

    // Check signature before allowing submit
    const pageSignatureInput = document.querySelector('input[name="user_signature_hidden"]');
    const hasSignature = pageSignatureInput && pageSignatureInput.value !== '';
    
    if (!hasSignature) {
        alert('⚠️ Anda harus mengatur tanda tangan digital di halaman Settings sebelum dapat menambah/edit data lapangan!');
        window.location.href = '?page=settings';
        return;
    }

    // Check if admin is submitting (member_id field exists and has value)
    const isAdminSubmit = memberId && memberId !== '';

    if (!startDate || !endDate || !keterangan) {
        alert('⚠️ Harap lengkapi semua field!');
        return;
    }

    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'index.php?page=lapangan';

    const addField = (name, value) => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = name;
        input.value = value;
        form.appendChild(input);
    };

    addField('save', '1');
    addField('edit_id', editId);
    
    // If admin is submitting, add member_id
    if (isAdminSubmit) {
        addField('member_id', memberId);
        addField('is_admin_add', '1'); // Flag to indicate admin is adding
    }
    
    addField('tanggal_mulai', startDate);
    addField('tanggal_selesai', endDate);
    addField('jenis', 'Lapangan');
    addField('keterangan', keterangan);
    addField('notes', notes);
    
    // Add WhatsApp notification option
    const sendWhatsapp = document.getElementById('admin_send_whatsapp')?.checked ? '1' : '0';
    addField('admin_send_whatsapp', sendWhatsapp);

    document.body.appendChild(form);
    console.log('✅ Form submitted!', isAdminSubmit ? 'Admin adding for member' : 'Member submitting');
    form.submit();
}

// Add Lapangan Modal for Admin
function openAddLapanganModal() {
    console.log('🔍 Opening Add Lapangan Modal for Admin...');
    openLapanganModal(); // Use the same modal
    
    // Change title to indicate admin is adding for member
    document.getElementById('lapanganModalTitle').textContent = 'Tambah Lapangan untuk Member';
    document.getElementById('lapanganModalSubtitle').textContent = 'Step 1 dari 3: Pilih Member';
    
    // Show member selection dropdown
    const memberSelectGroup = document.getElementById('adminMemberSelectGroup');
    if (memberSelectGroup) {
        memberSelectGroup.style.display = 'block';
    }
    
    // Load members list via AJAX
    loadMembersForLapangan();
}

// Load Members List for Admin
function loadMembersForLapangan() {
    console.log('📋 Loading members list...');
    fetch('ajax/get_members_list.php')
        .then(res => res.json())
        .then(data => {
            console.log('✅ Members loaded:', data);
            const memberSelect = document.getElementById('lapangan_member_id');
            if (memberSelect && data.members) {
                memberSelect.innerHTML = '<option value="">-- Pilih Member --</option>';
                data.members.forEach(member => {
                    const option = document.createElement('option');
                    option.value = member.id;
                    option.textContent = member.name;
                    memberSelect.appendChild(option);
                });
            }
        })
        .catch(err => {
            console.error('❌ Error loading members:', err);
        });
}

} // End of initialization check
</script>
