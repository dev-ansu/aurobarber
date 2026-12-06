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
            if (! Schema::hasColumn('barbershops', 'whatsapp_daily_finance_alert')) {
                $table->boolean('whatsapp_daily_finance_alert')
                    ->default(false)
                    ->after('whatsapp_daily_owner_summary');
            }

            if (! Schema::hasColumn('barbershops', 'whatsapp_finance_alert_last_sent_date')) {
                $table->date('whatsapp_finance_alert_last_sent_date')
                    ->nullable()
                    ->after('whatsapp_owner_summary_last_sent_date');
            }

            if (! Schema::hasColumn('barbershops', 'whatsapp_disconnected_alerted_at')) {
                $table->timestamp('whatsapp_disconnected_alerted_at')
                    ->nullable()
                    ->after('whatsapp_connected_at');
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
                Schema::hasColumn('barbershops', 'whatsapp_daily_finance_alert') ? 'whatsapp_daily_finance_alert' : null,
                Schema::hasColumn('barbershops', 'whatsapp_finance_alert_last_sent_date') ? 'whatsapp_finance_alert_last_sent_date' : null,
                Schema::hasColumn('barbershops', 'whatsapp_disconnected_alerted_at') ? 'whatsapp_disconnected_alerted_at' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
