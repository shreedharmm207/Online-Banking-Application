/**
 * WEBANK Customer Profile & Security Settings Controller
 */

document.addEventListener('DOMContentLoaded', () => {
    setupProfileEvents();
});

function setupProfileEvents() {
    UI.setupPasswordToggle();

    // Contact Profile Update Form
    const profileForm = document.getElementById('profile-update-form');
    if (profileForm) {
        profileForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const submitBtn = profileForm.querySelector('button[type="submit"]');
            UI.setBtnLoading(submitBtn, true, 'Saving changes...');

            try {
                const res = await API.postForm('/api/auth.php?action=update-profile', profileForm);
                UI.showToast(res.message, 'success');
            } catch (err) {
                UI.showToast(err.message, 'error');
            } finally {
                UI.setBtnLoading(submitBtn, false);
            }
        });
    }

    // Password Change Form
    const pwdForm = document.getElementById('security-password-form');
    if (pwdForm) {
        pwdForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const submitBtn = pwdForm.querySelector('button[type="submit"]');
            UI.setBtnLoading(submitBtn, true, 'Updating password...');

            try {
                const res = await API.postForm('/api/auth.php?action=change-password', pwdForm);
                UI.showToast(res.message, 'success');
                pwdForm.reset();
            } catch (err) {
                UI.showToast(err.message, 'error');
            } finally {
                UI.setBtnLoading(submitBtn, false);
            }
        });
    }
}
