<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('appointments')) {
            return;
        }

        Schema::table('appointments', function (Blueprint $table): void {
            if (! Schema::hasColumn('appointments', 'tab_product_ids')) {
                $table->json('tab_product_ids')
                    ->nullable()
                    ->after('products_total');
            }

            if (! Schema::hasColumn('appointments', 'loyalty_redeemed')) {
                $table->boolean('loyalty_redeemed')
                    ->default(false)
                    ->after('covered_by_club');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('appointments')) {
            return;
        }

        Schema::table('appointments', function (Blueprint $table): void {
            $columns = array_values(array_filter([
                Schema::hasColumn('appointments', 'tab_product_ids') ? 'tab_product_ids' : null,
                Schema::hasColumn('appointments', 'loyalty_redeemed') ? 'loyalty_redeemed' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
