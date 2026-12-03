<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('products')) {
            return;
        }

        Schema::table('products', function (Blueprint $table): void {
            if (! Schema::hasColumn('products', 'description')) {
                $table->text('description')->nullable()->after('category');
            }

            if (! Schema::hasColumn('products', 'image_url')) {
                $table->string('image_url')->nullable()->after('description');
            }

            if (! Schema::hasColumn('products', 'show_on_public_page')) {
                $table->boolean('show_on_public_page')->default(true)->after('is_active');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('products')) {
            return;
        }

        Schema::table('products', function (Blueprint $table): void {
            $columns = array_values(array_filter([
                Schema::hasColumn('products', 'description') ? 'description' : null,
                Schema::hasColumn('products', 'image_url') ? 'image_url' : null,
                Schema::hasColumn('products', 'show_on_public_page') ? 'show_on_public_page' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
