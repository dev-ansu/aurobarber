<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('services') && ! Schema::hasColumn('services', 'image_url')) {
            Schema::table('services', function (Blueprint $table): void {
                $table->string('image_url')->nullable()->after('category');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('services') && Schema::hasColumn('services', 'image_url')) {
            Schema::table('services', function (Blueprint $table): void {
                $table->dropColumn('image_url');
            });
        }
    }
};
