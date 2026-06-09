<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('user')->after('email');   // user | super_admin
            $table->boolean('is_active')->default(true)->after('role');
            $table->string('plan')->nullable()->after('is_active');
            $table->timestamp('subscribed_until')->nullable()->after('plan');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'is_active', 'plan', 'subscribed_until']);
        });
    }
};
