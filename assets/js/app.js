/**
 * Cutiku - Main Application JavaScript
 * Bootstrap 5 Enhanced with Animations
 */

// ============================================
// GLOBAL UTILITIES
// ============================================

/**
 * Show toast notification
 * @param {string} message - Message to display
 * @param {string} type - Type: success, error, warning, info
 */
function showToast(message, type = 'info') {
    const toastContainer = document.getElementById('toastContainer') || createToastContainer();
    const toastId = 'toast-' + Date.now();
    const icons = {
        success: 'check_circle',
        error: 'error',
        warning: 'warning',
        info: 'info'
    };
    const bgClasses = {
        success: 'toast-success',
        error: 'toast-error',
        warning: 'toast-warning',
        info: 'toast-info'
    };

    const toastHtml = `
        <div id="${toastId}" class="toast-custom ${bgClasses[type] || 'toast-info'} d-flex align-items-center gap-3 mb-2">
            <span class="material-symbols-outlined">${icons[type] || 'info'}</span>
            <span class="text-white flex-grow-1">${escapeHtml(message)}</span>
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

/**
 * Create toast container if it doesn't exist
 */
function createToastContainer() {
    const container = document.createElement('div');
    container.id = 'toastContainer';
    container.className = 'position-fixed top-0 end-0 p-3';
    container.style.zIndex = '9999';
    document.body.appendChild(container);
    return container;
}

/**
 * Escape HTML to prevent XSS
 */
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

/**
 * Format currency to IDR
 */
function formatIDR(amount) {
    return 'Rp ' + new Intl.NumberFormat('id-ID').format(amount);
}

/**
 * Format date to Indonesian locale
 */
function formatDateID(date) {
    return new Date(date).toLocaleDateString('id-ID', {
        weekday: 'long',
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
}

// ============================================
// LOADING STATES
// ============================================

/**
 * Show loading overlay
 */
function showLoading(message = 'Loading...') {
    let overlay = document.getElementById('loadingOverlay');
    if (!overlay) {
        overlay = document.createElement('div');
        overlay.id = 'loadingOverlay';
        overlay.className = '';
        overlay.style.cssText = 'background: rgba(0,0,0,0.7); backdrop-filter: blur(5px); z-index: 9999;';
        overlay.innerHTML = `
            <div class="text-center">
                <div class="spinner-custom spinner-lg mx-auto mb-3"></div>
                <p class="text-white fw-medium">${message}</p>
            </div>
        `;
        document.body.appendChild(overlay);
    }
    overlay.classList.remove('d-none');
}

/**
 * Hide loading overlay
 */
function hideLoading() {
    const overlay = document.getElementById('loadingOverlay');
    if (overlay) {
        overlay.classList.add('d-none');
    }
}

// ============================================
// CONFIRMATION DIALOGS
// ============================================

/**
 * Show confirmation dialog
 */
function showConfirm(message, onConfirm, onCancel) {
    if (confirm(message)) {
        if (onConfirm) onConfirm();
    } else {
        if (onCancel) onCancel();
    }
}

/**
 * Custom Bootstrap confirmation modal
 */
function showBootstrapConfirm(title, message, confirmCallback) {
    const modalId = 'confirmModal-' + Date.now();
    const modalHtml = `
        <div class="modal fade" id="${modalId}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content modal-custom">
                    <div class="modal-header border-bottom border-white/10">
                        <h5 class="modal-title text-white">${escapeHtml(title)}</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <p class="text-white mb-0">${escapeHtml(message)}</p>
                    </div>
                    <div class="modal-footer border-top border-white/10">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="button" class="btn btn-primary" id="${modalId}-confirm">Konfirmasi</button>
                    </div>
                </div>
            </div>
        </div>
    `;

    document.body.insertAdjacentHTML('beforeend', modalHtml);
    const modal = new bootstrap.Modal(document.getElementById(modalId));
    modal.show();

    document.getElementById(modalId + '-confirm').onclick = function() {
        modal.hide();
        if (confirmCallback) confirmCallback();
        setTimeout(() => document.getElementById(modalId).remove(), 300);
    };

    document.getElementById(modalId).addEventListener('hidden.bs.modal', function() {
        this.remove();
    });
}

// ============================================
// TABLE UTILITIES
// ============================================

/**
 * Add search functionality to table
 */
function initTableSearch(tableId, searchId) {
    const searchInput = document.getElementById(searchId);
    const table = document.getElementById(tableId);

    if (!searchInput || !table) return;

    searchInput.addEventListener('input', function() {
        const filter = this.value.toLowerCase();
        const rows = table.querySelectorAll('tbody tr');

        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(filter) ? '' : 'none';
        });
    });
}

/**
 * Add sorting to table headers
 */
function initTableSort(tableId) {
    const table = document.getElementById(tableId);
    if (!table) return;

    const headers = table.querySelectorAll('thead th');
    headers.forEach((header, index) => {
        header.style.cursor = 'pointer';
        header.innerHTML += ' <span class="material-symbols-outlined fs-6 align-middle">swap_vert</span>';

        header.addEventListener('click', function() {
            sortTable(tableId, index);
        });
    });
}

/**
 * Sort table by column
 */
function sortTable(tableId, column) {
    const table = document.getElementById(tableId);
    const tbody = table.querySelector('tbody');
    const rows = Array.from(tbody.querySelectorAll('tr'));
    const isAscending = !table.dataset.sortAsc || table.dataset.sortAsc === 'false';

    rows.sort((a, b) => {
        const aText = a.cells[column].textContent.trim();
        const bText = b.cells[column].textContent.trim();
        const aNum = parseFloat(aText.replace(/[^0-9.-]/g, ''));
        const bNum = parseFloat(bText.replace(/[^0-9.-]/g, ''));

        if (!isNaN(aNum) && !isNaN(bNum)) {
            return isAscending ? aNum - bNum : bNum - aNum;
        }
        return isAscending ? aText.localeCompare(bText) : bText.localeCompare(aText);
    });

    rows.forEach(row => tbody.appendChild(row));
    table.dataset.sortAsc = isAscending;
}

// ============================================
// ANIMATION UTILITIES
// ============================================

/**
 * Animate elements on scroll
 */
function animateOnScroll() {
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('animate');
            }
        });
    }, { threshold: 0.1 });

    document.querySelectorAll('.stat-card, .card-custom, .glass-panel').forEach(el => {
        observer.observe(el);
    });
}

/**
 * Add stagger animation to list items
 */
function staggerAnimate(selector, delay = 100) {
    const elements = document.querySelectorAll(selector);
    elements.forEach((el, index) => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(20px)';
        setTimeout(() => {
            el.style.transition = 'all 0.4s ease';
            el.style.opacity = '1';
            el.style.transform = 'translateY(0)';
        }, index * delay);
    });
}

// ============================================
// API HELPER
// ============================================

/**
 * Fetch wrapper with error handling
 */
async function apiFetch(url, options = {}) {
    try {
        const response = await fetch(url, {
            ...options,
            headers: {
                'Content-Type': 'application/json',
                ...options.headers
            }
        });

        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }

        return await response.json();
    } catch (error) {
        console.error('API Fetch Error:', error);
        showToast('Terjadi kesalahan saat mengambil data', 'error');
        throw error;
    }
}

// ============================================
// INITIALIZATION
// ============================================

document.addEventListener('DOMContentLoaded', function() {
    // Initialize animations
    animateOnScroll();

    // Add loaded class for entrance animations
    document.body.classList.add('loaded');

    // Initialize tooltips
    const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    tooltipTriggerList.forEach(el => new bootstrap.Tooltip(el));

    // Initialize popovers
    const popoverTriggerList = document.querySelectorAll('[data-bs-toggle="popover"]');
    popoverTriggerList.forEach(el => new bootstrap.Popover(el));

    // Auto-hide alerts after 5 seconds
    document.querySelectorAll('.alert').forEach(alert => {
        setTimeout(() => {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });

    // Add smooth scroll to all anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            const targetId = this.getAttribute('href');
            if (targetId !== '#') {
                e.preventDefault();
                const target = document.querySelector(targetId);
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            }
        });
    });

    // Form validation styles
    const forms = document.querySelectorAll('.needs-validation');
    forms.forEach(form => {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });

    console.log('Cutiku App initialized successfully!');
});

// Export functions for global use
window.CutikuApp = {
    showToast,
    showLoading,
    hideLoading,
    showConfirm,
    showBootstrapConfirm,
    formatIDR,
    formatDateID,
    escapeHtml,
    apiFetch,
    staggerAnimate
};

// ============================================
// EMOJI PICKER FUNCTIONALITY
// ============================================

/**
 * Daftar emoji populer untuk chat
 */
const emojiList = [
    '😀','😃','😄','😁','😆','😅','🤣','😂',
    '🙂','🙃','😉','😊','😇','🥰','😍','🤩',
    '😘','😗','😚','😙','🥲','😋','😛','😜',
    '🤪','😝','🤑','🤗','🤭','🤫','🤔','🤐',
    '🤨','😐','😑','😶','😏','😒','🙄','😬',
    '🤥','😌','😔','😪','🤤','😴','😷','🤒',
    '🤕','🤢','🤮','🤧','🥵','🥶','🥴','😵',
    '🤯','🤠','🥳','🥸','😎','🤓','🧐','😕',
    '👍','👎','👊','✊','🤛','🤜','🤞','✌️',
    '🤟','🤘','👌','🤌','🤏','👈','👉','👆',
    '👇','☝️','✋','🤚','🖐️','🖖','👋','🤙',
    '💪','🦾','🖕','✍️','🙏','🦶','🦵','💋',
    '❤️','🧡','💛','💚','💙','💜','🖤','🤍',
    '🔥','✨','⭐','🌟','💫','💥','💢','💨',
    '👀','👁️','🗨️','💬','💭','💤','🎉','🎊'
];

/**
 * Initialize Emoji Picker
 */
function initEmojiPicker() {
    const emojiBtn = document.getElementById('emojiBtn');
    const emojiPicker = document.getElementById('emojiPicker');
    const closeEmoji = document.getElementById('closeEmoji');
    const chatInput = document.getElementById('chatInput');
    
    if (!emojiBtn || !emojiPicker || !chatInput) return;
    
    // Generate emoji grid
    const emojiGrid = emojiPicker.querySelector('.emoji-grid');
    if (emojiGrid && emojiGrid.innerHTML.trim() === '') {
        emojiList.forEach(emoji => {
            const emojiItem = document.createElement('span');
            emojiItem.className = 'emoji-item';
            emojiItem.textContent = emoji;
            emojiItem.addEventListener('click', function() {
                // Insert emoji at cursor position
                const start = chatInput.selectionStart;
                const end = chatInput.selectionEnd;
                const text = chatInput.value;
                const before = text.substring(0, start);
                const after = text.substring(end, text.length);
                
                chatInput.value = before + emoji + after;
                chatInput.selectionStart = chatInput.selectionEnd = start + emoji.length;
                chatInput.focus();
                
                // Hide picker after select
                emojiPicker.classList.remove('show');
            });
            emojiGrid.appendChild(emojiItem);
        });
    }
    
    // Toggle emoji picker
    emojiBtn.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        emojiPicker.classList.toggle('show');
        chatInput.focus();
    });
    
    // Close emoji picker
    if (closeEmoji) {
        closeEmoji.addEventListener('click', function() {
            emojiPicker.classList.remove('show');
        });
    }
    
    // Close when clicking outside
    document.addEventListener('click', function(e) {
        if (!emojiPicker.contains(e.target) && !emojiBtn.contains(e.target)) {
            emojiPicker.classList.remove('show');
        }
    });
    
    // Close on Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            emojiPicker.classList.remove('show');
        }
    });
}

// ============================================
// UPDATE INIT CHAT INPUT (Existing Function)
// ============================================
// Pastikan Anda memanggil initEmojiPicker() setelah chat di-load
function initChatInput(receiverId) {
    // ... (kode initChatInput yang sudah ada sebelumnya) ...
    
    // ✅ Initialize emoji picker setelah chat input siap
    initEmojiPicker();
}

// ============================================
// GLOBAL INITIALIZATION
// ============================================
document.addEventListener('DOMContentLoaded', function() {
    // ... (kode initialization yang sudah ada) ...
    
    // ✅ Initialize emoji picker on page load if chat exists
    const chatInput = document.getElementById('chatInput');
    if (chatInput) {
        setTimeout(() => initEmojiPicker(), 100);
    }
});