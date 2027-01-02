<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;

class ProvisionReviewAccountsCommand extends Command
{
    protected $signature = 'app:provision-review-accounts';

    protected $description = 'Creates or updates non-expiring App Store / Google Play review accounts using explicit env passwords.';

    public function handle(): int
    {
        $clientEmail = (string) config('barberflow.review_accounts.client_email', 'review-client@barberbook.app');
        $clientPassword = (string) config('barberflow.review_accounts.client_password', '');
        $barberEmail = (string) config('barberflow.review_accounts.barber_email', 'review-barber@barberbook.app');
        $barberPassword = (string) config('barberflow.review_accounts.barber_password', '');

        if ($clientPassword === '' || $barberPassword === '') {
            $this->error('Set REVIEW_CLIENT_PASSWORD and REVIEW_BARBER_PASSWORD environment variables (no default passwords allowed).');

            return self::FAILURE;
        }

        $client = User::query()->firstOrNew(['email' => strtolower(trim($clientEmail))]);
        $client->fill([
            'name' => 'App Review Client',
            'phone_e164' => '+15555550101',
            'password' => $clientPassword,
            'preferred_timezone' => 'America/New_York',
            'sms_opt_in' => false,
        ]);
        $client->role = UserRole::Client;
        $client->save();

        $barber = User::query()->firstOrNew(['email' => strtolower(trim($barberEmail))]);
        $barber->fill([
            'name' => 'App Review Barber',
            'phone_e164' => '+15555550102',
            'password' => $barberPassword,
            'preferred_timezone' => 'America/New_York',
            'sms_opt_in' => false,
        ]);
        $barber->role = UserRole::ShopOwner;
        $barber->save();

        $this->info("Provisioned review accounts: {$client->email} (client), {$barber->email} (shop_owner).");

        return self::SUCCESS;
    }
}
