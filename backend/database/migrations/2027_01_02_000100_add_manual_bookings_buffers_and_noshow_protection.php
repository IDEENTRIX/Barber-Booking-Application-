<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shops', function (Blueprint $table): void {
            $table->unsignedSmallInteger('buffer_minutes')->default(0)->after('free_cancellation_cutoff_minutes');
            $table->unsignedInteger('min_notice_minutes')->default(0)->after('buffer_minutes');
            $table->unsignedSmallInteger('max_advance_days')->default(60)->after('min_notice_minutes');
            $table->unsignedSmallInteger('no_show_grace_minutes')->default(10)->after('max_advance_days');
        });

        Schema::table('bookings', function (Blueprint $table): void {
            $table->foreignId('client_user_id')->nullable()->change();
            $table->string('client_email_snapshot', 255)->nullable()->change();

            $table->string('source', 16)->default('online')->after('booking_ref');
            $table->foreignId('created_by_user_id')->nullable()->after('client_user_id')->constrained('users')->nullOnDelete();
            $table->boolean('sms_consent_given')->default(true)->after('client_phone_snapshot');

            $table->unsignedSmallInteger('buffer_minutes_snapshot')->default(0)->after('duration_minutes_snapshot');
            $table->timestampTz('blocked_ends_at')->nullable()->after('ends_at');

            $table->foreignId('no_show_marked_by_user_id')->nullable()->after('no_show_at')->constrained('users')->nullOnDelete();
            $table->timestampTz('no_show_transfer_due_at')->nullable()->after('no_show_marked_by_user_id');
            $table->string('pre_no_show_status', 32)->nullable()->after('no_show_transfer_due_at');

            $table->index(['chair_id', 'starts_at', 'blocked_ends_at']);
            $table->index(['status', 'no_show_transfer_due_at']);
        });

        // Backfill blocked_ends_at for existing bookings to equal service ends_at
        DB::table('bookings')->whereNull('blocked_ends_at')->update([
            'blocked_ends_at' => DB::raw('ends_at'),
        ]);

        Schema::table('bookings', function (Blueprint $table): void {
            $table->timestampTz('blocked_ends_at')->nullable(false)->change();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE bookings DROP CONSTRAINT IF EXISTS bookings_no_chair_overlap');
            DB::statement('ALTER TABLE bookings DROP CONSTRAINT IF EXISTS bookings_valid_time_range');
            DB::statement('ALTER TABLE bookings ADD CONSTRAINT bookings_valid_time_range CHECK (starts_at < ends_at AND ends_at <= blocked_ends_at)');
            DB::statement(
                "ALTER TABLE bookings ADD CONSTRAINT bookings_no_chair_overlap
                 EXCLUDE USING gist (
                    chair_id WITH =,
                    tstzrange(starts_at, blocked_ends_at, '[)') WITH &&
                 )
                 WHERE (status IN ('pending_payment', 'booked', 'confirmed'))"
            );
        }

        Schema::table('stripe_transfers', function (Blueprint $table): void {
            $table->timestampTz('scheduled_for')->nullable()->after('status');
            $table->timestampTz('cancelled_at')->nullable()->after('scheduled_for');
            $table->foreignId('cancelled_by_user_id')->nullable()->after('cancelled_at')->constrained('users')->nullOnDelete();

            $table->index(['status', 'scheduled_for']);
        });
    }

    public function down(): void
    {
        Schema::table('stripe_transfers', function (Blueprint $table): void {
            $table->dropIndex(['status', 'scheduled_for']);
            $table->dropConstrainedForeignId('cancelled_by_user_id');
            $table->dropColumn(['scheduled_for', 'cancelled_at']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE bookings DROP CONSTRAINT IF EXISTS bookings_no_chair_overlap');
            DB::statement('ALTER TABLE bookings DROP CONSTRAINT IF EXISTS bookings_valid_time_range');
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

        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropIndex(['chair_id', 'starts_at', 'blocked_ends_at']);
            $table->dropIndex(['status', 'no_show_transfer_due_at']);
            $table->dropConstrainedForeignId('created_by_user_id');
            $table->dropConstrainedForeignId('no_show_marked_by_user_id');
            $table->dropColumn([
                'source',
                'sms_consent_given',
                'buffer_minutes_snapshot',
                'blocked_ends_at',
                'no_show_transfer_due_at',
                'pre_no_show_status',
            ]);
        });

        Schema::table('shops', function (Blueprint $table): void {
            $table->dropColumn([
                'buffer_minutes',
                'min_notice_minutes',
                'max_advance_days',
                'no_show_grace_minutes',
            ]);
        });
    }
};
