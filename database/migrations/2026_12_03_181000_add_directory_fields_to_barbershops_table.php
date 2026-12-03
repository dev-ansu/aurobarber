<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('barbershops')) {
            return;
        }

        Schema::table('barbershops', function (Blueprint $table): void {
            if (! Schema::hasColumn('barbershops', 'show_in_directory')) {
                $table->boolean('show_in_directory')->default(true)->after('is_active');
            }

            if (! Schema::hasColumn('barbershops', 'latitude')) {
                $table->decimal('latitude', 10, 7)->nullable()->after('address');
            }

            if (! Schema::hasColumn('barbershops', 'longitude')) {
                $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            }

            if (! Schema::hasColumn('barbershops', 'cached_rating_avg')) {
                $table->decimal('cached_rating_avg', 3, 2)->nullable()->after('show_in_directory');
            }

            if (! Schema::hasColumn('barbershops', 'cached_rating_count')) {
                $table->unsignedInteger('cached_rating_count')->default(0)->after('cached_rating_avg');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('barbershops')) {
            return;
        }

        Schema::table('barbershops', function (Blueprint $table): void {
            $columns = array_values(array_filter([
                Schema::hasColumn('barbershops', 'show_in_directory') ? 'show_in_directory' : null,
                Schema::hasColumn('barbershops', 'latitude') ? 'latitude' : null,
                Schema::hasColumn('barbershops', 'longitude') ? 'longitude' : null,
                Schema::hasColumn('barbershops', 'cached_rating_avg') ? 'cached_rating_avg' : null,
                Schema::hasColumn('barbershops', 'cached_rating_count') ? 'cached_rating_count' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
