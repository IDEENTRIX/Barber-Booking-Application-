<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chairs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shop_id')->constrained('shops')->cascadeOnDelete();
            $table->foreignId('barber_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('display_name', 120);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->softDeletes();
            $table->timestamps();

            $table->index(['shop_id', 'is_active']);
            $table->index('barber_user_id');
        });

        Schema::create('services', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shop_id')->constrained('shops')->cascadeOnDelete();
            $table->string('name', 140);
            $table->text('description')->nullable();
            $table->unsignedInteger('duration_minutes');
            $table->unsignedBigInteger('price_minor');
            $table->unsignedBigInteger('deposit_minor')->default(0);
            $table->char('currency_code', 3);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->softDeletes();
            $table->timestamps();

            $table->index(['shop_id', 'is_active']);
        });

        Schema::create('shop_hours', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shop_id')->constrained('shops')->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 0=Sunday .. 6=Saturday
            $table->time('open_time')->nullable();
            $table->time('close_time')->nullable();
            $table->boolean('is_closed')->default(false);
            $table->timestamps();

            $table->unique(['shop_id', 'day_of_week']);
        });

        Schema::create('schedule_exceptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shop_id')->constrained('shops')->cascadeOnDelete();
            $table->foreignId('chair_id')->nullable()->constrained('chairs')->cascadeOnDelete();
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at');
            $table->boolean('is_closed')->default(true);
            $table->string('reason', 200)->nullable();
            $table->timestamps();

            $table->index(['shop_id', 'chair_id', 'starts_at', 'ends_at'], 'sched_exc_shop_chair_window_idx');
        });

        Schema::create('shop_photos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shop_id')->constrained('shops')->cascadeOnDelete();
            $table->string('disk', 32)->default('public');
            $table->string('path', 512);
            $table->string('alt_text', 200)->nullable();
            $table->boolean('is_cover')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['shop_id', 'sort_order']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE services ADD CONSTRAINT services_duration_positive CHECK (duration_minutes > 0)');
            DB::statement('ALTER TABLE services ADD CONSTRAINT services_deposit_lte_price CHECK (deposit_minor <= price_minor)');
            DB::statement('ALTER TABLE shop_hours ADD CONSTRAINT shop_hours_day_range CHECK (day_of_week >= 0 AND day_of_week <= 6)');
            DB::statement('ALTER TABLE shop_hours ADD CONSTRAINT shop_hours_open_before_close CHECK (is_closed OR (open_time IS NOT NULL AND close_time IS NOT NULL AND open_time < close_time))');
            DB::statement('ALTER TABLE schedule_exceptions ADD CONSTRAINT schedule_exceptions_valid_window CHECK (starts_at < ends_at)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_photos');
        Schema::dropIfExists('schedule_exceptions');
        Schema::dropIfExists('shop_hours');
        Schema::dropIfExists('services');
        Schema::dropIfExists('chairs');
    }
};
