@extends('layouts.client')

@section('title', 'Privacy Policy — BarberBook')

@section('content')
<article style="max-width: 780px; margin: 0 auto;">
    <div style="font-size: 0.78rem; font-weight: 600; color: var(--fade-ink-muted); letter-spacing: 0.06em; text-transform: uppercase; margin-bottom: 6px;">
        Legal &middot; Last updated {{ date('F j, Y') }}
    </div>
    <h1 class="fade-display" style="margin: 0 0 20px; font-size: clamp(2.4rem, 4.4vw, 3.2rem); font-weight: 800; line-height: 0.96;">
        PRIVACY POLICY
    </h1>
    <div style="display: grid; gap: 18px; color: var(--fade-ink); font-size: 0.95rem; line-height: 1.65;">
        <p><strong>1. Information We Collect.</strong> When you create a BarberBook account or book an appointment, we collect your name, email address, mobile phone number (for SMS confirmations/reminders if opted in), preferred time zone, appointment history, and deposit transaction references. Card numbers are processed exclusively by Stripe and are never stored on BarberBook servers.</p>
        <p><strong>2. How We Use Information.</strong> We use your data strictly to manage barbershop bookings, process deposits/refunds/payouts via Stripe Connect, send transactional email (Amazon SES) and SMS reminders (Twilio, when opted in), prevent fraud, and maintain an immutable deposit ledger for accounting and dispute resolution.</p>
        <p><strong>3. SMS Consent &amp; Opt-Out.</strong> You only receive transactional appointment SMS messages when you opt in (or give explicit consent for manual shop bookings). Reply <code>STOP</code> at any time to opt out immediately, or toggle SMS off in Account Settings.</p>
        <p><strong>4. Account Deletion &amp; Retention.</strong> You can permanently delete your account inside the app or at <a href="{{ route('web.account') }}">Account Settings</a>. Deleting your account revokes active sessions/tokens, anonymizes your user profile, and stops future messaging. Financial ledger records are retained in immutable form to satisfy tax, chargeback, and legal obligations.</p>
        <p><strong>5. Third-Party Processors.</strong> We share only the minimum required data with Stripe (payments &amp; barber payouts), Twilio (transactional SMS), Amazon SES (transactional email), and Amazon S3 (barbershop photos). We do not sell your personal information.</p>
        <p><strong>6. Contact.</strong> Privacy or data-access requests can be sent to your platform operator's support email listed in your app store listing before launch.</p>
    </div>
</article>
@endsection
