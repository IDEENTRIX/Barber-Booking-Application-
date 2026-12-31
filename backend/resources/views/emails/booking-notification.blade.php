<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $headline }}</title>
</head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; color: #1a1a1a; line-height: 1.5; max-width: 560px; margin: 0 auto; padding: 24px;">
    <h1 style="font-size: 20px; margin-bottom: 12px;">{{ $headline }}</h1>
    <p>{{ $summary }}</p>

    <table role="presentation" style="width: 100%; border-collapse: collapse; margin: 20px 0; border: 1px solid #e5e7eb;">
        <tr>
            <th scope="row" style="text-align: left; padding: 10px 12px; background: #f9fafb; border-bottom: 1px solid #e5e7eb;">Booking Ref</th>
            <td style="padding: 10px 12px; border-bottom: 1px solid #e5e7eb;">{{ $bookingRef }}</td>
        </tr>
        <tr>
            <th scope="row" style="text-align: left; padding: 10px 12px; background: #f9fafb; border-bottom: 1px solid #e5e7eb;">Shop</th>
            <td style="padding: 10px 12px; border-bottom: 1px solid #e5e7eb;">{{ $shopName }}</td>
        </tr>
        <tr>
            <th scope="row" style="text-align: left; padding: 10px 12px; background: #f9fafb; border-bottom: 1px solid #e5e7eb;">Service</th>
            <td style="padding: 10px 12px; border-bottom: 1px solid #e5e7eb;">{{ $serviceName }}</td>
        </tr>
        <tr>
            <th scope="row" style="text-align: left; padding: 10px 12px; background: #f9fafb;">When</th>
            <td style="padding: 10px 12px;">{{ $localWhen }} ({{ $timezone }})</td>
        </tr>
    </table>

    <p style="font-size: 13px; color: #6b7280;">To stop SMS reminders, reply STOP to any text message or update your notification preferences in your account.</p>
</body>
</html>
