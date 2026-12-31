<?php

namespace App\Services;

use App\Contracts\StripeGatewayInterface;
use RuntimeException;
use Stripe\StripeClient;
use Stripe\Webhook;

class StripeGateway implements StripeGatewayInterface
{
    private ?StripeClient $client = null;

    public function createPaymentIntent(array $params, string $idempotencyKey): array
    {
        $intent = $this->client()->paymentIntents->create(
            $params,
            ['idempotency_key' => $idempotencyKey],
        );

        return [
            'id' => (string) $intent->id,
            'client_secret' => (string) $intent->client_secret,
            'status' => (string) $intent->status,
        ];
    }

    public function createRefund(array $params, string $idempotencyKey): array
    {
        $refund = $this->client()->refunds->create(
            $params,
            ['idempotency_key' => $idempotencyKey],
        );

        return [
            'id' => (string) $refund->id,
            'status' => (string) $refund->status,
            'failure_reason' => isset($refund->failure_reason) ? (string) $refund->failure_reason : null,
        ];
    }

    public function createTransfer(array $params, string $idempotencyKey): array
    {
        $transfer = $this->client()->transfers->create(
            $params,
            ['idempotency_key' => $idempotencyKey],
        );

        return [
            'id' => (string) $transfer->id,
        ];
    }

    public function createExpressAccount(array $params, string $idempotencyKey): array
    {
        $account = $this->client()->accounts->create(
            $params,
            ['idempotency_key' => $idempotencyKey],
        );

        return [
            'id' => (string) $account->id,
        ];
    }

    public function createAccountLink(string $accountId, string $returnUrl, string $refreshUrl): array
    {
        $link = $this->client()->accountLinks->create([
            'account' => $accountId,
            'return_url' => $returnUrl,
            'refresh_url' => $refreshUrl,
            'type' => 'account_onboarding',
        ]);

        return [
            'url' => (string) $link->url,
        ];
    }

    public function constructWebhookEvent(string $rawPayload, string $signatureHeader, string $secret): array
    {
        $event = Webhook::constructEvent($rawPayload, $signatureHeader, $secret);

        /** @var array<string, mixed> $decoded */
        $decoded = $event->toArray();

        return $decoded;
    }

    private function client(): StripeClient
    {
        if ($this->client !== null) {
            return $this->client;
        }

        $secret = (string) config('services.stripe.secret', '');

        if ($secret === '') {
            throw new RuntimeException('Stripe secret key is not configured.');
        }

        if (! str_starts_with($secret, 'sk_test_')) {
            throw new RuntimeException('Only Stripe TEST mode keys (sk_test_) are permitted in this MVP build.');
        }

        $this->client = new StripeClient($secret);

        return $this->client;
    }
}
