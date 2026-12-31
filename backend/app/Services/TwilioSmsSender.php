<?php

namespace App\Services;

use App\Contracts\SmsSenderInterface;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class TwilioSmsSender implements SmsSenderInterface
{
    public function send(string $toE164, string $body): string
    {
        if (! config('barberflow.twilio_enabled', false)) {
            throw new RuntimeException('Live Twilio SMS sending is disabled (TWILIO_ENABLED=false).');
        }

        $sid = (string) config('services.twilio.sid', '');
        $token = (string) config('services.twilio.auth_token', '');
        $from = (string) config('services.twilio.from_number', '');

        if ($sid === '' || $token === '' || $from === '') {
            throw new RuntimeException('Twilio credentials are not fully configured.');
        }

        $response = Http::asForm()
            ->withBasicAuth($sid, $token)
            ->timeout(10)
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", [
                'To' => $toE164,
                'From' => $from,
                'Body' => $body,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Twilio SMS request failed with status '.$response->status().'.');
        }

        return (string) ($response->json('sid') ?? '');
    }
}
