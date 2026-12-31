<?php

use App\Enums\UserRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone_e164', 20)->nullable()->after('email')->index();
            $table->string('role', 32)->default(UserRole::Client->value)->after('password')->index();
            $table->string('preferred_timezone', 64)->default('UTC')->after('role');
            $table->boolean('sms_opt_in')->default(true)->after('preferred_timezone');
            $table->timestamp('sms_opted_out_at')->nullable()->after('sms_opt_in');
            $table->timestamp('phone_verified_at')->nullable()->after('email_verified_at');
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropIndex(['phone_e164']);
            $table->dropIndex(['role']);
            $table->dropColumn([
                'phone_e164',
                'role',
                'preferred_timezone',
                'sms_opt_in',
                'sms_opted_out_at',
                'phone_verified_at',
            ]);
        });
    }
};
