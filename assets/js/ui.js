/**
 * WEBANK UI Interaction & Notification Helper Module (INR ₹ Edition)
 */

const UI = (() => {
    let isBalanceVisible = sessionStorage.getItem('webank_balance_visible') !== 'false';

    const showToast = (message, type = 'info', title = '') => {
        let container = document.getElementById('toast-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'toast-container';
            document.body.appendChild(container);
        }

        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;

        const titles = {
            success: 'Success',
            error: 'Notice',
            warning: 'Warning',
            info: 'Information'
        };

        const displayTitle = title || titles[type] || 'Notification';

        toast.innerHTML = `
            <div class="toast-content">
                <div class="toast-title">${displayTitle}</div>
                <div class="toast-message">${message}</div>
            </div>
            <button class="toast-close" aria-label="Dismiss">&times;</button>
        `;

        toast.querySelector('.toast-close').addEventListener('click', () => {
            toast.remove();
        });

        container.appendChild(toast);

        setTimeout(() => {
            if (toast.parentElement) {
                toast.style.opacity = '0';
                toast.style.transform = 'translateX(20px)';
                toast.style.transition = 'all 0.2s ease';
                setTimeout(() => toast.remove(), 200);
            }
        }, 4500);
    };

    const openModal = (modalId) => {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
            if (window.lucide) {
                window.lucide.createIcons();
            }
        }
    };

    const closeModal = (modalId) => {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.remove('active');
            document.body.style.overflow = '';
        }
    };

    const confirmModal = (title, message, onConfirm, confirmBtnText = 'Confirm', confirmBtnClass = 'btn-primary') => {
        let modal = document.getElementById('generic-confirm-modal');
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'generic-confirm-modal';
            modal.className = 'modal-overlay';
            modal.innerHTML = `
                <div class="modal-dialog">
                    <div class="modal-header">
                        <h3 class="modal-title" id="confirm-modal-title">Confirm Action</h3>
                        <button type="button" class="modal-close-btn" onclick="UI.closeModal('generic-confirm-modal')">&times;</button>
                    </div>
                    <div class="modal-body">
                        <p id="confirm-modal-message" style="font-size: 14px; color: var(--text-secondary);"></p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" onclick="UI.closeModal('generic-confirm-modal')">Cancel</button>
                        <button type="button" class="btn" id="confirm-modal-action-btn">Confirm</button>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
        }

        document.getElementById('confirm-modal-title').textContent = title;
        document.getElementById('confirm-modal-message').textContent = message;
        
        const actionBtn = document.getElementById('confirm-modal-action-btn');
        actionBtn.className = `btn ${confirmBtnClass}`;
        actionBtn.textContent = confirmBtnText;

        const newBtn = actionBtn.cloneNode(true);
        actionBtn.parentNode.replaceChild(newBtn, actionBtn);

        newBtn.addEventListener('click', () => {
            closeModal('generic-confirm-modal');
            if (typeof onConfirm === 'function') {
                onConfirm();
            }
        });

        openModal('generic-confirm-modal');
    };

    // Indian Rupee (INR ₹) Formatter
    const formatCurrency = (amount) => {
        const num = parseFloat(amount) || 0;
        const isNegative = num < 0;
        const absVal = Math.abs(num);

        const fixed = absVal.toFixed(2);
        const parts = fixed.split('.');
        let intPart = parts[0];
        const decPart = parts[1];

        if (intPart.length > 3) {
            const lastThree = intPart.substring(intPart.length - 3);
            const otherNumbers = intPart.substring(0, intPart.length - 3);
            const formattedOthers = otherNumbers.replace(/\B(?=(\d{2})+(?!\d))/g, ',');
            intPart = formattedOthers + ',' + lastThree;
        }

        const res = (isNegative ? '-' : '') + '₹ ' + intPart + '.' + decPart;
        return res;
    };

    const maskAccount = (accountNumber) => {
        if (!accountNumber) return '';
        const str = String(accountNumber);
        if (str.length <= 4) return str;
        return '•••• ' + str.slice(-4);
    };

    const copyToClipboard = (text, label = 'Information') => {
        if (!text) return;
        navigator.clipboard.writeText(text).then(() => {
            showToast(`${label} copied to clipboard: ${text}`, 'info', 'Copied');
        }).catch(() => {
            // Fallback for older browsers
            const input = document.createElement('input');
            input.value = text;
            document.body.appendChild(input);
            input.select();
            document.execCommand('copy');
            document.body.removeChild(input);
            showToast(`${label} copied: ${text}`, 'info', 'Copied');
        });
    };

    const toggleBalanceVisibility = () => {
        isBalanceVisible = !isBalanceVisible;
        sessionStorage.setItem('webank_balance_visible', isBalanceVisible);
        updateBalanceDisplays();
        return isBalanceVisible;
    };

    const updateBalanceDisplays = () => {
        document.querySelectorAll('[data-balance-value]').forEach(el => {
            const rawVal = parseFloat(el.getAttribute('data-balance-value')) || 0;
            if (isBalanceVisible) {
                el.textContent = formatCurrency(rawVal);
            } else {
                el.textContent = '••••••••';
            }
        });

        const toggleIcon = document.getElementById('balance-toggle-icon');
        if (toggleIcon) {
            toggleIcon.setAttribute('data-lucide', isBalanceVisible ? 'eye-off' : 'eye');
            if (window.lucide) window.lucide.createIcons();
        }
    };

    const setBtnLoading = (btn, isLoading, loadingText = 'Processing...') => {
        if (!btn) return;
        if (isLoading) {
            btn.dataset.originalText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = `<span class="spinner" style="display:inline-block; width:13px; height:13px; border:2px solid #fff; border-top-color:transparent; border-radius:50%; animation:spin 0.6s linear infinite; vertical-align:middle; margin-right:6px;"></span> ${loadingText}`;
        } else {
            btn.disabled = false;
            if (btn.dataset.originalText) {
                btn.innerHTML = btn.dataset.originalText;
            }
        }
    };

    const setupPasswordToggle = () => {
        document.querySelectorAll('.password-toggle-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                const input = btn.closest('.password-toggle-wrap').querySelector('input');
                if (input) {
                    if (input.type === 'password') {
                        input.type = 'text';
                        btn.innerHTML = '<i data-lucide="eye-off" style="width:16px;height:16px;"></i>';
                    } else {
                        input.type = 'password';
                        btn.innerHTML = '<i data-lucide="eye" style="width:16px;height:16px;"></i>';
                    }
                    if (window.lucide) window.lucide.createIcons();
                }
            });
        });
    };

    const applyThemeIcon = (theme) => {
        document.querySelectorAll('.theme-toggle-icon').forEach(icon => {
            icon.setAttribute('data-lucide', theme === 'dark' ? 'sun' : 'moon');
        });
        document.querySelectorAll('.theme-toggle-btn').forEach(btn => {
            btn.setAttribute('title', theme === 'dark' ? 'Switch to Light Mode' : 'Switch to Dark Mode');
            btn.setAttribute('aria-label', theme === 'dark' ? 'Switch to Light Mode' : 'Switch to Dark Mode');
        });
        if (window.lucide) window.lucide.createIcons();
    };

    const getTheme = () => document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';

    const setTheme = (theme) => {
        const next = theme === 'dark' ? 'dark' : 'light';
        document.documentElement.setAttribute('data-theme', next);
        try {
            localStorage.setItem('webank_theme', next);
        } catch (e) {}
        applyThemeIcon(next);
        window.dispatchEvent(new CustomEvent('webank:themechange', { detail: { theme: next } }));
        return next;
    };

    const toggleTheme = () => setTheme(getTheme() === 'dark' ? 'light' : 'dark');

    const initTheme = () => {
        let saved = 'light';
        try {
            saved = localStorage.getItem('webank_theme') || 'light';
        } catch (e) {}
        document.documentElement.setAttribute('data-theme', saved === 'dark' ? 'dark' : 'light');
        applyThemeIcon(saved);
    };

    // Close modal on click outside
    document.addEventListener('click', (e) => {
        if (e.target.classList && e.target.classList.contains('modal-overlay')) {
            e.target.classList.remove('active');
            document.body.style.overflow = '';
        }
    });

    return {
        showToast,
        openModal,
        closeModal,
        confirmModal,
        formatCurrency,
        maskAccount,
        copyToClipboard,
        toggleBalanceVisibility,
        updateBalanceDisplays,
        isBalanceVisible: () => isBalanceVisible,
        setBtnLoading,
        setupPasswordToggle,
        getTheme,
        setTheme,
        toggleTheme,
        initTheme
    };
})();

const style = document.createElement('style');
style.textContent = `@keyframes spin { to { transform: rotate(360deg); } }`;
document.head.appendChild(style);
