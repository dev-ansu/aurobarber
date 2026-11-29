<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('barbershops')) {
            Schema::table('barbershops', function (Blueprint $table): void {
                if (! Schema::hasColumn('barbershops', 'onboarding_completed_at')) {
                    $table->timestamp('onboarding_completed_at')->nullable()->after('client_cancel_min_hours');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('barbershops') && Schema::hasColumn('barbershops', 'onboarding_completed_at')) {
            Schema::table('barbershops', function (Blueprint $table): void {
                $table->dropColumn('onboarding_completed_at');
            });
        }
    }
};
