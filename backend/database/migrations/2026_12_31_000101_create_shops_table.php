<?php

use App\Enums\StripeOnboardingStatus;
use App\Enums\SubscriptionPlanType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shops', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('slug', 160)->unique();
            $table->text('description')->nullable();
            $table->string('address_line1', 200);
            $table->string('address_line2', 200)->nullable();
            $table->string('city', 120)->index();
            $table->string('region', 120)->nullable();
            $table->string('postal_code', 32);
            $table->char('country_code', 2);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('timezone', 64);
            $table->char('currency_code', 3);
            $table->string('stripe_account_id', 128)->nullable()->unique();
            $table->string('stripe_onboarding_status', 32)->default(StripeOnboardingStatus::NotStarted->value);
            $table->boolean('charges_enabled')->default(false);
            $table->boolean('payouts_enabled')->default(false);
            $table->unsignedInteger('free_cancellation_cutoff_minutes')->nullable();
            $table->string('subscription_plan_type', 32)->default(SubscriptionPlanType::None->value);
            $table->boolean('is_published')->default(false)->index();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['city', 'is_published']);
            $table->index('owner_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE shops ADD COLUMN location geography(Point, 4326) NULL');
            DB::statement('CREATE INDEX shops_location_gist_idx ON shops USING GIST (location)');
        }

        Schema::create('shop_specialty', function (Blueprint $table): void {
            $table->foreignId('shop_id')->constrained('shops')->cascadeOnDelete();
            $table->foreignId('specialty_id')->constrained('specialties')->cascadeOnDelete();
            $table->primary(['shop_id', 'specialty_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_specialty');
        Schema::dropIfExists('shops');
    }
};
