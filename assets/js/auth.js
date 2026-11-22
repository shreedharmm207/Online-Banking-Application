/**
 * SDBANK Authentication Controller
 * Manages Customer Login, Staff Login, Registration, and Forgot/Reset Password workflows.
 */

document.addEventListener('DOMContentLoaded', () => {
    initAuthForms();
});

function initAuthForms() {
    UI.setupPasswordToggle();

    // Login Form
    const loginForm = document.getElementById('login-form');
    if (loginForm) {
        let currentPortal = 'customer';

        // Portal Switch Tabs (Customer vs Staff)
        const tabCustomer = document.getElementById('tab-customer-login');
        const tabStaff = document.getElementById('tab-staff-login');
        const portalInput = document.getElementById('portal-type-input');
        const portalNotice = document.getElementById('portal-notice-badge');

        if (tabCustomer && tabStaff) {
            tabCustomer.addEventListener('click', () => {
                currentPortal = 'customer';
                tabCustomer.classList.add('active');
                tabStaff.classList.remove('active');
                if (portalInput) portalInput.value = 'customer';
                if (portalNotice) {
                    portalNotice.textContent = 'Customer Online Banking';
                    portalNotice.className = 'badge badge-neutral';
                }
            });

            tabStaff.addEventListener('click', () => {
                currentPortal = 'staff';
                tabStaff.classList.add('active');
                tabCustomer.classList.remove('active');
                if (portalInput) portalInput.value = 'staff';
                if (portalNotice) {
                    portalNotice.textContent = 'Staff Portal (Employee / Manager / Admin)';
                    portalNotice.className = 'badge badge-accent';
                }
            });
        }

        loginForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const submitBtn = loginForm.querySelector('button[type="submit"]');
            UI.setBtnLoading(submitBtn, true, 'Authenticating...');

            try {
                const res = await API.postForm('/api/auth.php?action=login', loginForm);
                UI.showToast(res.message, 'success', 'Sign In Approved');
                setTimeout(() => {
                    window.location.href = res.data.redirect;
                }, 800);
            } catch (err) {
                UI.showToast(err.message, 'error', 'Authentication Failed');
                UI.setBtnLoading(submitBtn, false);
            }
        });
    }

    // Customer Registration Form
    const registerForm = document.getElementById('register-form');
    if (registerForm) {
        registerForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const submitBtn = registerForm.querySelector('button[type="submit"]');
            
            const pwd = document.getElementById('reg-password').value;
            const confirm = document.getElementById('reg-confirm-password').value;
            if (pwd !== confirm) {
                UI.showToast('Passwords do not match.', 'warning');
                return;
            }

            UI.setBtnLoading(submitBtn, true, 'Creating Account...');

            try {
                const res = await API.postForm('/api/auth.php?action=register', registerForm);
                UI.showToast(res.message, 'success', 'Account Created');
                setTimeout(() => {
                    window.location.href = '/login.php?registered=1&email=' + encodeURIComponent(res.data.email);
                }, 1500);
            } catch (err) {
                UI.showToast(err.message, 'error', 'Registration Failed');
                UI.setBtnLoading(submitBtn, false);
            }
        });
    }

    // Forgot Password Form
    const forgotForm = document.getElementById('forgot-password-form');
    if (forgotForm) {
        forgotForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const submitBtn = forgotForm.querySelector('button[type="submit"]');
            UI.setBtnLoading(submitBtn, true, 'Generating link...');

            try {
                const res = await API.postForm('/api/auth.php?action=forgot-password', forgotForm);
                UI.showToast(res.message, 'success');

                const alertBox = document.getElementById('forgot-password-success-box');
                if (alertBox && res.data && res.data.reset_url) {
                    alertBox.style.display = 'block';
                    document.getElementById('reset-link-anchor').href = res.data.reset_url;
                    document.getElementById('reset-link-text').textContent = res.data.reset_url;
                }
            } catch (err) {
                UI.showToast(err.message, 'error');
            } finally {
                UI.setBtnLoading(submitBtn, false);
            }
        });
    }

    // Set / Reset Password Form
    const resetForm = document.getElementById('set-password-form');
    if (resetForm) {
        resetForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const submitBtn = resetForm.querySelector('button[type="submit"]');
            UI.setBtnLoading(submitBtn, true, 'Setting password...');

            try {
                const res = await API.postForm('/api/auth.php?action=reset-password', resetForm);
                UI.showToast(res.message, 'success');
                setTimeout(() => {
                    window.location.href = '/login.php?reset=1';
                }, 1500);
            } catch (err) {
                UI.showToast(err.message, 'error');
                UI.setBtnLoading(submitBtn, false);
            }
        });
    }
}
