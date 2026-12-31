<?php

namespace App\Contracts;

interface SmsSenderInterface
{
    /**
     * Sends an SMS to an E.164 phone number and returns the provider message ID.
     */
    public function send(string $toE164, string $body): string;
}
