# WEBANK Mobile App (Android / iOS Capacitor Wrapper)

WEBANK now works in **two** mobile app modes:

## 1. Install Immediately as a Mobile App (PWA — Recommended Today)
No Android Studio required. Open WEBANK on your phone's browser:
- **Android (Chrome)**: Open your WEBANK URL → tap the **Install App** button (or browser menu → **Install app**).
- **iPhone (Safari)**: Open your WEBANK URL → tap **Share** → **Add to Home Screen**.
- Launches full-screen with the WEBANK icon, dark mode, bottom tab bar, and offline screen.

> Note: Service workers and Android install prompts work on `http://localhost` / `http://127.0.0.1` or any **HTTPS** domain.

## 2. Build a Native Android APK (Capacitor)
Prerequisites:
- Node.js & npm (already installed on this machine)
- **Android Studio + Android SDK** (not yet installed on this machine)

Steps:
1. Update `server.url` in `capacitor.config.json` to your deployed **HTTPS** WEBANK URL (for local Android Emulator testing, keep `http://10.0.2.2:8000/index.html`; for a real phone on the same Wi-Fi, use `http://<YOUR-PC-LAN-IP>:8000/index.html`).
2. Run:
   ```bash
   cd mobile-app
   npm install
   npx cap add android
   npx cap sync
   npx cap open android
   ```
3. In Android Studio, click **Build → Build Bundle(s) / APK(s) → Build APK(s)** to generate your installable `.apk`.
