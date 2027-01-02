<?php

namespace App\Console\Commands;

use App\Models\StripeWebhookEvent;
use Illuminate\Console\Command;

class PruneWebhookPayloadsCommand extends Command
{
    protected $signature = 'stripe:prune-webhook-payloads {--days=90 : Retention period in days}';

    protected $description = 'Redacts raw Stripe webhook payload JSON after retention period while preserving event metadata.';

    public function handle(): int
    {
        $days = max(7, (int) $this->option('days'));
        $cutoff = now('UTC')->subDays($days);

        $count = StripeWebhookEvent::query()
            ->where('received_at', '<', $cutoff)
            ->where('status', '!=', 'pending')
            ->get()
            ->filter(fn (StripeWebhookEvent $e): bool => ! ($e->payload['redacted'] ?? false))
            ->each(function (StripeWebhookEvent $e): void {
                $e->payload = [
                    'id' => $e->stripe_event_id,
                    'type' => $e->event_type,
                    'redacted' => true,
                    'redacted_at' => now('UTC')->toIso8601ZuluString(),
                ];
                $e->save();
            })
            ->count();

        $this->info("Redacted {$count} webhook payload(s).");

        return self::SUCCESS;
    }
}
