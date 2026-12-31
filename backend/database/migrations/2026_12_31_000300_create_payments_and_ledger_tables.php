<?php

use App\Enums\PaymentStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->restrictOnDelete();
            $table->string('stripe_payment_intent_id', 128)->unique();
            $table->string('stripe_charge_id', 128)->nullable()->index();
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency_code', 3);
            $table->string('status', 32)->default(PaymentStatus::RequiresPayment->value);
            $table->string('idempotency_key', 128)->unique();
            $table->string('failure_code', 64)->nullable();
            $table->string('failure_message', 255)->nullable();
            $table->timestampTz('paid_at')->nullable();
            $table->timestamps();

            $table->index(['booking_id', 'status']);
        });

        Schema::create('deposit_ledger_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->restrictOnDelete();
            $table->foreignId('shop_id')->constrained('shops')->restrictOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained('payments')->restrictOnDelete();
            $table->string('entry_type', 48);
            $table->string('direction', 16);
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency_code', 3);
            $table->string('stripe_object_type', 32)->nullable();
            $table->string('stripe_object_id', 128)->nullable()->index();
            $table->string('idempotency_key', 160)->nullable()->unique();
            $table->string('actor_type', 32);
            $table->string('notes', 255)->nullable();
            $table->json('metadata')->nullable();
            $table->timestampTz('created_at');

            $table->index(['shop_id', 'created_at']);
            $table->index(['booking_id', 'created_at']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement(<<<'SQL'
                CREATE OR REPLACE FUNCTION prevent_ledger_mutation()
                RETURNS TRIGGER AS $$
                BEGIN
                    RAISE EXCEPTION 'deposit_ledger_entries is append-only';
                END;
                $$ LANGUAGE plpgsql;
            SQL);
            DB::statement(<<<'SQL'
                CREATE TRIGGER deposit_ledger_entries_immutable
                BEFORE UPDATE OR DELETE ON deposit_ledger_entries
                FOR EACH ROW EXECUTE FUNCTION prevent_ledger_mutation();
            SQL);
        }

        Schema::create('stripe_transfers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->restrictOnDelete();
            $table->foreignId('shop_id')->constrained('shops')->restrictOnDelete();
            $table->foreignId('payment_id')->constrained('payments')->restrictOnDelete();
            $table->string('destination_stripe_account_id', 128)->nullable();
            $table->string('stripe_transfer_id', 128)->nullable()->unique();
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency_code', 3);
            $table->string('reason', 32); // completed | no_show
            $table->string('status', 32);
            $table->string('idempotency_key', 160)->unique();
            $table->string('failure_message', 255)->nullable();
            $table->timestamps();

            $table->index(['shop_id', 'status']);
        });

        Schema::create('stripe_refunds', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->restrictOnDelete();
            $table->foreignId('payment_id')->constrained('payments')->restrictOnDelete();
            $table->string('stripe_refund_id', 128)->nullable()->unique();
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency_code', 3);
            $table->string('reason', 48);
            $table->string('status', 32);
            $table->string('idempotency_key', 160)->unique();
            $table->string('failure_message', 255)->nullable();
            $table->timestamps();

            $table->index(['booking_id', 'status']);
        });

        Schema::create('stripe_webhook_events', function (Blueprint $table): void {
            $table->id();
            $table->string('stripe_event_id', 128)->unique();
            $table->string('event_type', 128);
            $table->string('source', 32)->default('connect');
            $table->json('payload');
            $table->string('status', 32)->default('pending');
            $table->string('error_message', 500)->nullable();
            $table->timestampTz('received_at');
            $table->timestampTz('processed_at')->nullable();

            $table->index(['status', 'received_at']);
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP TRIGGER IF EXISTS deposit_ledger_entries_immutable ON deposit_ledger_entries');
            DB::statement('DROP FUNCTION IF EXISTS prevent_ledger_mutation()');
        }

        Schema::dropIfExists('stripe_webhook_events');
        Schema::dropIfExists('stripe_refunds');
        Schema::dropIfExists('stripe_transfers');
        Schema::dropIfExists('deposit_ledger_entries');
        Schema::dropIfExists('payments');
    }
};
