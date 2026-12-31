<?php

namespace App\Contracts;

interface StripeGatewayInterface
{
    /**
     * @param  array<string, mixed>  $params
     * @return array{id: string, client_secret: string, status: string}
     */
    public function createPaymentIntent(array $params, string $idempotencyKey): array;

    /**
     * @param  array<string, mixed>  $params
     * @return array{id: string, status: string, failure_reason: string|null}
     */
    public function createRefund(array $params, string $idempotencyKey): array;

    /**
     * @param  array<string, mixed>  $params
     * @return array{id: string}
     */
    public function createTransfer(array $params, string $idempotencyKey): array;

    /**
     * @param  array<string, mixed>  $params
     * @return array{id: string}
     */
    public function createExpressAccount(array $params, string $idempotencyKey): array;

    /**
     * @return array{url: string}
     */
    public function createAccountLink(string $accountId, string $returnUrl, string $refreshUrl): array;

    /**
     * Verifies Stripe signature header against raw body and returns decoded event array.
     *
     * @return array<string, mixed>
     */
    public function constructWebhookEvent(string $rawPayload, string $signatureHeader, string $secret): array;
}
