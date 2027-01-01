<?php

use App\Enums\ExceptionType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->unsignedInteger('cancellation_cutoff_minutes_snapshot')->nullable()->after('currency_code');
            $table->timestampTz('policy_accepted_at')->nullable()->after('cancellation_cutoff_minutes_snapshot');
            $table->unsignedInteger('reschedule_count')->default(0)->after('hold_expires_at');
            $table->timestampTz('last_rescheduled_at')->nullable()->after('reschedule_count');
            $table->string('last_rescheduled_by_role', 32)->nullable()->after('last_rescheduled_at');
        });

        Schema::create('booking_reschedules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->unsignedInteger('schedule_version');
            $table->foreignId('from_chair_id')->constrained('chairs')->restrictOnDelete();
            $table->foreignId('to_chair_id')->constrained('chairs')->restrictOnDelete();
            $table->timestampTz('from_starts_at');
            $table->timestampTz('from_ends_at');
            $table->timestampTz('to_starts_at');
            $table->timestampTz('to_ends_at');
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_type', 32);
            $table->string('reason', 255)->nullable();
            $table->timestampTz('created_at');

            $table->index(['booking_id', 'created_at']);
        });

        Schema::table('schedule_exceptions', function (Blueprint $table): void {
            $table->string('exception_type', 24)->default(ExceptionType::Blocked->value)->after('chair_id');
            $table->foreignId('created_by_user_id')->nullable()->after('reason')->constrained('users')->nullOnDelete();
        });

        Schema::table('notification_logs', function (Blueprint $table): void {
            $table->unsignedInteger('schedule_version')->default(0)->after('channel');
            $table->dropUnique('notif_booking_type_channel_unique');
            $table->unique(
                ['booking_id', 'notification_type', 'channel', 'schedule_version'],
                'notif_booking_type_channel_ver_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::table('notification_logs', function (Blueprint $table): void {
            $table->dropUnique('notif_booking_type_channel_ver_unique');
            $table->dropColumn('schedule_version');
            $table->unique(['booking_id', 'notification_type', 'channel'], 'notif_booking_type_channel_unique');
        });

        Schema::table('schedule_exceptions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('created_by_user_id');
            $table->dropColumn('exception_type');
        });

        Schema::dropIfExists('booking_reschedules');

        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropColumn([
                'cancellation_cutoff_minutes_snapshot',
                'policy_accepted_at',
                'reschedule_count',
                'last_rescheduled_at',
                'last_rescheduled_by_role',
            ]);
        });
    }
};
