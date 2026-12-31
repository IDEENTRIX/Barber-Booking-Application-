<?php

use App\Enums\BookingStatus;
use App\Enums\DepositStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');
        }

        Schema::create('bookings', function (Blueprint $table): void {
            $table->id();
            $table->string('booking_ref', 24)->unique();
            $table->foreignId('shop_id')->constrained('shops')->restrictOnDelete();
            $table->foreignId('chair_id')->constrained('chairs')->restrictOnDelete();
            $table->foreignId('client_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('service_id')->constrained('services')->restrictOnDelete();

            // Service & client snapshots at booking time
            $table->string('service_name_snapshot', 140);
            $table->unsignedInteger('duration_minutes_snapshot');
            $table->unsignedBigInteger('price_minor_snapshot');
            $table->unsignedBigInteger('deposit_minor_snapshot');
            $table->char('currency_code', 3);

            // Always stored in UTC; shop timezone snapshot retained for display/audit
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at');
            $table->string('shop_timezone_snapshot', 64);

            $table->string('status', 32)->default(BookingStatus::PendingPayment->value);
            $table->string('deposit_status', 32)->default(DepositStatus::None->value);
            $table->timestampTz('hold_expires_at')->nullable();

            $table->string('client_name_snapshot', 120);
            $table->string('client_email_snapshot', 255);
            $table->string('client_phone_snapshot', 20)->nullable();
            $table->text('notes')->nullable();

            $table->string('cancelled_by_role', 32)->nullable();
            $table->string('cancellation_reason', 255)->nullable();

            $table->timestampTz('confirmed_at')->nullable();
            $table->timestampTz('completed_at')->nullable();
            $table->timestampTz('no_show_at')->nullable();
            $table->timestampTz('cancelled_at')->nullable();
            $table->timestampTz('expired_at')->nullable();
            $table->timestamps();

            $table->index(['shop_id', 'starts_at']);
            $table->index(['chair_id', 'starts_at']);
            $table->index(['client_user_id', 'starts_at']);
            $table->index(['status', 'hold_expires_at']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE bookings ADD CONSTRAINT bookings_valid_time_range CHECK (starts_at < ends_at)');
            DB::statement(
                "ALTER TABLE bookings ADD CONSTRAINT bookings_no_chair_overlap
                 EXCLUDE USING gist (
                    chair_id WITH =,
                    tstzrange(starts_at, ends_at, '[)') WITH &&
                 )
                 WHERE (status IN ('pending_payment', 'booked', 'confirmed'))"
            );
        }

        Schema::create('booking_status_history', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_type', 32);
            $table->string('reason', 255)->nullable();
            $table->json('metadata')->nullable();
            $table->timestampTz('created_at');

            $table->index(['booking_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_status_history');
        Schema::dropIfExists('bookings');
    }
};
