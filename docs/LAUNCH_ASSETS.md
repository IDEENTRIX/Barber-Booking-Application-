# Launch Assets & Credentials Handoff Guide — BarberBook

Everything that can be created safely inside the repository is now complete:

## Ready in Repo
- **Live Legal Pages (App Store / Google Play required URLs):**
  - `/privacy` — [privacy.blade.php](../backend/resources/views/legal/privacy.blade.php)
  - `/terms` — [terms.blade.php](../backend/resources/views/legal/terms.blade.php)
  - `/refund-policy` — [refund.blade.php](../backend/resources/views/legal/refund.blade.php)
- **Brand Icon & Splash Assets ("The Fade"):**
  - `mobile/assets/icon/barberbook_icon.svg` (1024×1024 rounded master mark)
  - `mobile/assets/splash/barberbook_splash.svg` (1284×2778 portrait master splash)
  - *Tip:* Export PNG sizes into `mobile/ios/Runner/Assets.xcassets/` and `mobile/android/app/src/main/res/mipmap-*` using `flutter_launcher_icons` and `flutter_native_splash` or Xcode/Android Studio Image Asset tool.
- **Production Environment Template:** [`.env.production.example`](../.env.production.example)
- **Mobile Release Build Workflow:** [`.github/workflows/mobile-release-build.yml`](../.github/workflows/mobile-release-build.yml) (builds Android `.aab` on `ubuntu-latest` and verifies iOS release archive on `macos-latest` — no local Mac required!).

## Actions Only You Can Perform (External Accounts & Secrets)
1. **Stripe (US / USD):** Create TEST keys (`pk_test_`, `sk_test_`), webhook secrets (`STRIPE_WEBHOOK_SECRET`, `STRIPE_CASHIER_WEBHOOK_SECRET`), and monthly Prices (`STRIPE_PRICE_PER_CHAIR`, `STRIPE_PRICE_WHOLE_SHOP`).
2. **Twilio (SMS):** Create account, US phone number, complete A2P 10DLC approval, and set `TWILIO_SID`, `TWILIO_AUTH_TOKEN`, `TWILIO_FROM_NUMBER`, `TWILIO_WEBHOOK_URL` before switching `TWILIO_ENABLED=true`.
3. **Amazon SES & S3:** Verify sending domain (`SPF`/`DKIM`/`DMARC`), exit SES sandbox, create S3 bucket for shop photos, and configure AWS keys/IAM role.
4. **App Signing & Store Accounts:** Create your private Android upload keystore (keep outside Git!) and Apple Developer distribution certificate/provisioning profile for TestFlight/App Store submission.
5. **Review Legal Text:** Have legal counsel review `/privacy`, `/terms`, and `/refund-policy` and insert your official company support email before going live.
