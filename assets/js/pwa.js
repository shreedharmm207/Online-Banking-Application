/**
 * WEBANK Progressive Web App (PWA) Installer & Service Worker Manager
 */
const WEBANK_PWA = (() => {
    let deferredPrompt = null;

    const isStandalone = () =>
        window.matchMedia('(display-mode: standalone)').matches ||
        window.navigator.standalone === true;

    const isIOS = () => /iphone|ipad|ipod/i.test(window.navigator.userAgent);

    const registerSW = () => {
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/service-worker.js').catch((err) => {
                    console.warn('Service worker registration skipped:', err);
                });
            });
        }
    };

    const showInstallButtons = (visible) => {
        document.querySelectorAll('[data-pwa-install]').forEach((el) => {
            el.style.display = visible ? 'inline-flex' : 'none';
        });
    };

    const initInstallPrompt = () => {
        if (isStandalone()) {
            showInstallButtons(false);
            return;
        }

        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredPrompt = e;
            showInstallButtons(true);
        });

        window.addEventListener('appinstalled', () => {
            deferredPrompt = null;
            showInstallButtons(false);
            if (window.UI && UI.showToast) {
                UI.showToast('WEBANK app has been installed on your device.', 'success', 'App Installed');
            }
        });

        // On iOS Safari, show install button so users get guided Add-to-Home-Screen steps
        if (isIOS()) {
            showInstallButtons(true);
        }
    };

    const triggerInstall = async () => {
        if (deferredPrompt) {
            deferredPrompt.prompt();
            const choice = await deferredPrompt.userChoice;
            deferredPrompt = null;
            if (choice.outcome === 'accepted') {
                showInstallButtons(false);
            }
            return;
        }

        if (isIOS()) {
            const msg = 'Tap the Share button in Safari, then select "Add to Home Screen" to install the WEBANK app.';
            if (window.UI && UI.showToast) {
                UI.showToast(msg, 'info', 'Install WEBANK');
            } else {
                alert(msg);
            }
            return;
        }

        const fallbackMsg = 'Open your browser menu and choose "Install app" or "Add to Home screen".';
        if (window.UI && UI.showToast) {
            UI.showToast(fallbackMsg, 'info', 'Install WEBANK');
        }
    };

    registerSW();
    initInstallPrompt();

    return {
        install: triggerInstall,
        isStandalone
    };
})();
