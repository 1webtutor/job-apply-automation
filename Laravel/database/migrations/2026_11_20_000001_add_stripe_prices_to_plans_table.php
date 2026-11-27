<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table): void {
            $table->string('stripe_monthly_price_id')->nullable()->unique();
            $table->string('stripe_annual_price_id')->nullable()->unique();
            $table->unsignedSmallInteger('trial_days')->default(14);
        });
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table): void {
            $table->dropUnique(['stripe_monthly_price_id']);
            $table->dropUnique(['stripe_annual_price_id']);
            $table->dropColumn(['stripe_monthly_price_id', 'stripe_annual_price_id', 'trial_days']);
        });
    }
};
