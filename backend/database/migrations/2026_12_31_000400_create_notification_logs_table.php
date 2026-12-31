<?php

use App\Enums\NotificationStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('recipient_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('notification_type', 48);
            $table->string('channel', 16);
            $table->string('destination_masked', 128)->nullable();
            $table->timestampTz('scheduled_for');
            $table->timestampTz('sent_at')->nullable();
            $table->string('status', 32)->default(NotificationStatus::Queued->value);
            $table->string('provider_message_id', 128)->nullable();
            $table->string('error_message', 500)->nullable();
            $table->timestamps();

            // Guarantee a notification is never sent twice for the same booking/type/channel
            $table->unique(['booking_id', 'notification_type', 'channel'], 'notif_booking_type_channel_unique');
            $table->index(['status', 'scheduled_for']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
    }
};
