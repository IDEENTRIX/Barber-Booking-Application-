<?php

namespace App\Http\Controllers\Webhooks;

use App\Contracts\StripeGatewayInterface;
use App\Http\Controllers\Controller;
use App\Services\StripeWebhookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Stripe\Exception\SignatureVerificationException;
use UnexpectedValueException;

class StripeConnectWebhookController extends Controller
{
    public function __invoke(
        Request $request,
        StripeGatewayInterface $stripe,
        StripeWebhookService $webhookService,
    ): JsonResponse {
        $secret = (string) config('services.stripe.webhook_secret', '');

        if ($secret === '') {
            return response()->json(['message' => 'Webhook secret not configured.'], 500);
        }

        $rawPayload = $request->getContent();
        $signatureHeader = (string) $request->header('Stripe-Signature', '');

        try {
            $event = $stripe->constructWebhookEvent($rawPayload, $signatureHeader, $secret);
        } catch (UnexpectedValueException|SignatureVerificationException) {
            return response()->json(['message' => 'Invalid webhook signature or payload.'], 400);
        }

        $outcome = $webhookService->handle($event, 'connect');

        return response()->json(['status' => $outcome]);
    }
}
