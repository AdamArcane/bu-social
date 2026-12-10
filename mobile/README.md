# BeU Social mobile app

The iOS and Android apps are a thin native shell (Capacitor) around https://busocial.net. The website stays the single source of truth; nothing here duplicates it. The shell adds what the store needs and what a website cannot do: native push, share sheet, camera and photo picker, status bar and safe areas.

- `capacitor.config.json`: app id `com.beusocial.app` (permanent once published), loads the live site, starting at `/dashboard`: sign-in for a guest, Home for a member.
- `www/`: placeholder page Capacitor requires; never shown.
- `android/`, `ios/`: the native projects. iOS is iPhone only, portrait, using Swift Package Manager (no CocoaPods).
- Push entitlement and token forwarding are already set up on iOS. Android push needs `google-services.json` (below).

Nothing builds on your laptop. Both apps build in GitHub Actions: `.github/workflows/mobile-android.yml` and `mobile-ios.yml`, run by hand from the Actions tab (they never run on pull requests).

## What you have to do yourself

### 1. Accounts (start now: approval takes days)
- Apple Developer Program, $99/year: https://developer.apple.com/programs/enroll/ . As an individual it is quick. As an organization it needs a D-U-N-S number.
- Google Play Console, $25 once: https://play.google.com/console . New personal accounts must run a closed test with 12 testers for 14 days before production, so recruit testers early.

### 2. Firebase (free, for push)
Create a Firebase project. Add an Android app `com.beusocial.app` and an iOS app `com.beusocial.app`. Download `google-services.json` and `GoogleService-Info.plist`. Under Project settings > Cloud Messaging, upload an APNs key (step 4). Create a service account key for sending (used by the Laravel side later).

### 3. Android signing
Create an upload keystore once and keep it safe (1Password). Losing it is recoverable through Play, but painful:

    keytool -genkeypair -v -storetype PKCS12 -keystore upload.keystore -alias upload -keyalg RSA -keysize 2048 -validity 10000

### 4. Apple signing and keys (in the Apple Developer site and App Store Connect)
- Register the App ID `com.beusocial.app` with the Push Notifications capability.
- Create an Apple Distribution certificate; export it as a `.p12` with a password (you need a Mac or the Keychain-free route: create the CSR with `openssl` and convert the downloaded `.cer` with `openssl pkcs12`; I can give exact commands).
- Create an App Store provisioning profile for that App ID.
- Create an APNs auth key (`.p8`) and an App Store Connect API key (`.p8`, role App Manager); note both key IDs and the issuer ID.
- Create the app record in App Store Connect with bundle id `com.beusocial.app`.

### 5. GitHub secrets (repo Settings > Secrets and variables > Actions)
Binary files are stored as base64 (`base64 -w0 file`).

| Secret | What |
|---|---|
| `ANDROID_KEYSTORE_BASE64` | the upload keystore |
| `ANDROID_KEYSTORE_PASSWORD`, `ANDROID_KEY_ALIAS`, `ANDROID_KEY_PASSWORD` | its passwords and alias |
| `GOOGLE_SERVICES_JSON_BASE64` | Firebase Android config (push) |
| `GOOGLE_SERVICE_INFO_PLIST_BASE64` | Firebase iOS config (push) |
| `APPLE_TEAM_ID` | 10 character team id |
| `IOS_CERTIFICATE_P12_BASE64`, `IOS_CERTIFICATE_PASSWORD` | Apple Distribution certificate |
| `IOS_PROVISIONING_PROFILE_BASE64` | App Store provisioning profile |
| `APP_STORE_KEY_ID`, `APP_STORE_ISSUER_ID`, `APP_STORE_KEY_P8` | App Store Connect API key (the `.p8` text itself) |

### 6. Store listing
Copy and answers are drafted in `store-listing.md` (project files). You supply: screenshots, a high resolution app icon (1024x1024 for Apple, 512x512 for Google), a reviewer demo login, and the final age rating answers. The Terms and Privacy Policy pages must be deployed first.

## Not done yet
- The icon and splash are the lighthouse on cream, scaled up from the 256px mark, so they are slightly soft. Replace the files under `ios/App/App/Assets.xcassets` and `android/app/src/main/res` if a sharper original turns up. The App Store and Play Console also want a 1024px / 512px copy uploaded by hand.
- The website does not call the native features yet (share, push registration, status bar style). That is the next PR and needs a deployed site.
- Push sending from Laravel (device tokens, FCM), once the notifications work lands its preferences.
- The workflows have not run yet; expect a fix or two on the first run of each.
