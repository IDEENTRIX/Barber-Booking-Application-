<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\SmsOptOut;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class TwilioWebhookController extends Controller
{
    private const STOP_KEYWORDS = ['STOP', 'STOPALL', 'UNSUBSCRIBE', 'CANCEL', 'END', 'QUIT'];

    private const START_KEYWORDS = ['START', 'YES', 'UNSTOP'];

    public function __invoke(Request $request): Response
    {
        $authToken = (string) config('services.twilio.auth_token', '');
        $signature = (string) $request->header('X-Twilio-Signature', '');

        if ($authToken === '' || ! $this->hasValidSignature($request, $authToken, $signature)) {
            return response('Invalid signature', 403);
        }

        $from = trim((string) $request->input('From', ''));
        $body = strtoupper(trim((string) $request->input('Body', '')));

        if ($from !== '' && in_array($body, self::STOP_KEYWORDS, true)) {
            SmsOptOut::query()->updateOrCreate(
                ['phone_e164' => $from],
                ['source' => 'twilio_stop', 'opted_out_at' => now('UTC'), 'opted_in_at' => null],
            );

            User::query()->where('phone_e164', $from)->update([
                'sms_opt_in' => false,
                'sms_opted_out_at' => now('UTC'),
            ]);
        } elseif ($from !== '' && in_array($body, self::START_KEYWORDS, true)) {
            SmsOptOut::query()->updateOrCreate(
                ['phone_e164' => $from],
                ['source' => 'twilio_stop', 'opted_out_at' => null, 'opted_in_at' => now('UTC')],
            );

            User::query()->where('phone_e164', $from)->update([
                'sms_opt_in' => true,
                'sms_opted_out_at' => null,
            ]);
        }

        return response('<?xml version="1.0" encoding="UTF-8"?><Response></Response>', 200)
            ->header('Content-Type', 'text/xml');
    }

    private function hasValidSignature(Request $request, string $authToken, string $signature): bool
    {
        if ($signature === '') {
            return false;
        }

        $url = (string) (config('services.twilio.webhook_url') ?: $request->fullUrl());

        /** @var array<string, mixed> $params */
        $params = $request->post();
        ksort($params);

        $data = $url;
        foreach ($params as $key => $value) {
            $data .= $key.(is_scalar($value) ? (string) $value : '');
        }

        $expected = base64_encode(hash_hmac('sha1', $data, $authToken, true));

        return hash_equals($expected, $signature);
    }
}
