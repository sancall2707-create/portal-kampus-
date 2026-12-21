# PWA platform minimums and native packaging (advice given for portal-kampus)

## Minimum OS for PWA + web push
- Android: technical min 5.0 + Chrome 80; recommended Android 8+ (notification channels), Chrome 100+. Battery optimization on Xiaomi/Oppo/Vivo/Realme delays or kills push. Brave needs "Use Google Services for Push Messaging" enabled.
- iOS: min 16.4 (no web push below), recommended 17+. Must be installed to Home Screen via Safari; push only from the installed icon; permission must be requested from a user tap. iOS ignores `vibrate` and `requireInteraction`, has no Critical Alert for web, Focus/DND still blocks.
- So a PWA cannot guarantee delivery of emergency alerts (panic) on iOS -> native app with FCM/APNs (Time-Sensitive; Critical Alert needs Apple entitlement).

## Options without TWA
1. Capacitor (WebView + native plugins): keeps Blade/backend, gets FCM/APNs, GPS, biometrics. Least effort. Recommended. Not a TWA.
2. Flutter/React Native: Laravel becomes JSON API (Sanctum), all screens rewritten. Large effort.
3. Native Kotlin+Swift: not worth it for an internal campus portal.
- Apple guideline 4.2 rejects pure website wrappers; Capacitor passes if real native features exist (push, GPS panic, biometrics).
- Distribution: Android APK / Play internal testing; iOS TestFlight or Apple Business. Costs: Play $25 once, Apple $99/yr. iOS builds need a Mac or CI (Codemagic, GitHub Actions macOS).
- Backend work for Capacitor: `device_tokens` table + register endpoint, FCM HTTP v1 sender alongside Web Push, panic = high priority + dedicated Android channel + iOS Time-Sensitive.
