# Store Submission Checklist & Billing Policy Risk Report (Phase 9)

Review date: 2026-12-31 · Target storefront: **United States (US) / USD**

## Apple App Store & Google Play Billing Rules — Risk Report (Web-Only Barber Subscriptions)

Your MVP sells **barber/shop SaaS subscriptions on the web dashboard (`/barber`) only**, while the Flutter app includes a barber role showing read-only subscription status with **no in-app purchase UI**. Client deposits for **physical barbershop haircuts** are exempt from IAP/Play Billing because they pay for real-world, in-person services.

### Risks Identified

1. **Apple App Store (Guideline 3.1.1 & 3.1.3(b)/(c) — Medium/High Review Risk):**
   - **Guideline 3.1.3(b) (Multiplatform Services):** Users can log in and use web-purchased subscriptions, *provided those subscriptions are also available via In-App Purchase* unless an exception applies.
   - **Guideline 3.1.3(c) (Enterprise Services):** Exempts subscriptions sold directly to organizations/businesses (not self-serve consumer accounts). Because barbershops can self-serve sign up, reviewers occasionally question whether 3.1.3(c) covers solo barbers.
   - **US Storefront Update (Guidelines 3.1.1(a) / 3.1.3):** On the **US App Store storefront**, Apple allows apps to include external links/calls-to-action directing users to web checkout without the old external-link entitlement—reducing rejection risk in the US, though **outside the US** stricter IAP rules still apply.
   - **Recommendation:**
     - Keep zero pricing tables or purchase buttons inside the Flutter barber screen (already enforced in `barber_shop_settings_screen.dart`).
     - In **App Review Notes**, clearly state that BarberBook is a B2B multiplatform booking platform for physical barbershops, deposits are for real-world services, and organization subscriptions are managed on the web dashboard.
     - Have a contingency plan to add StoreKit IAP tiers (or remove non-US storefronts) if App Review requests IAP parity for solo barbers.

2. **Google Play (Payments Policy — US External Content Links / SaaS — Medium Risk):**
   - Following US antitrust remedies (effective through late 2027), Google permits **developer steering and external web subscription links** via its compliance programs (**External Content Links Program** / **Alternative Billing Program**).
   - **Important Catch:** If you link directly from inside the Android app to an external web checkout page, you may be required to enroll in Google's program, use the designated Play Billing Library reporting APIs, and pay an **unbundled service fee** (reduced compared to standard Play Billing, not necessarily 0%).
   - **Recommendation:**
     - If your Android app keeps **no clickable checkout link** (purely read-only status text, as currently implemented), confirm with Play Console policy review whether companion SaaS login-only qualifies without program enrollment.
     - Re-verify Play policy immediately before launch and consult counsel before adding any direct billing link inside Android.

> **Disclaimer:** App Store and Google Play enforcement evolves frequently. Confirm final compliance with legal counsel and official store documentation immediately prior to submission.

---

## Submission Checklist

### Both Stores
- [ ] Run `flutter create . --platforms=ios,android` and commit generated native runners
- [ ] Replace placeholder app icons, splash screens, and display names (`BarberBook`)
- [ ] Configure `--dart-define=API_BASE_URL=https://<api-domain>/api/v1` and `--dart-define=STRIPE_PUBLISHABLE_KEY=pk_...`
- [ ] Publish live **Privacy Policy**, **Terms of Service**, and **Cancellation/Deposit Refund Policy** URLs
- [ ] Confirm **in-app account deletion** works end-to-end (Apple Guideline 5.1.1(v) & Google Play requirement — implemented via `DELETE /api/v1/me`)
- [ ] Supply **non-expiring demo accounts** for BOTH `client` and `shop_owner` roles in review notes (do not charge real cards in review; use test/sandbox setup)
- [ ] Complete accessibility pass with VoiceOver (iOS) and TalkBack (Android)
- [ ] Confirm `flutter analyze`, `dart format --output=none --set-exit-if-changed .`, and `flutter test` pass in CI

### Apple App Store (iOS)
- [ ] Configure Apple Pay Merchant ID (if enabling Apple Pay in `flutter_stripe`)
- [ ] Complete App Privacy Nutrition Labels (name, email, phone, location, booking/payment history)
- [ ] Upload screenshots for required iPhone/iPad sizes
- [ ] Document B2B web-only subscription model + physical-service deposits in **App Review Notes**
- [ ] Verify age rating, export compliance (`ITSAppUsesNonExemptEncryption`), and US storefront selection

### Google Play (Android)
- [ ] Set `MainActivity` to extend `FlutterFragmentActivity` (required by `flutter_stripe` `PaymentSheet`)
- [ ] Configure release signing keystore (stored securely outside repo) and generate signed `.aab`
- [ ] Complete Data Safety form (matching Privacy Policy & Stripe/Twilio/SES disclosures)
- [ ] Check `android:allowBackup="false"` and minimum/target SDK requirements for Play submission
- [ ] Confirm External Content Links / billing status for barber companion screen
- [ ] Run internal testing track smoke test with Stripe TEST mode before production rollout
