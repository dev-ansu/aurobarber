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
                if (! Schema::hasColumn('barbershops', 'whatsapp_instance_name')) {
                    $table->string('whatsapp_instance_name', 120)->nullable()->after('whatsapp');
                    $table->string('whatsapp_status', 30)->default('disconnected')->after('whatsapp_instance_name');
                    $table->timestamp('whatsapp_connected_at')->nullable()->after('whatsapp_status');
                    $table->boolean('whatsapp_send_confirmation')->default(true)->after('whatsapp_connected_at');
                    $table->boolean('whatsapp_send_reminder')->default(true)->after('whatsapp_send_confirmation');
                    $table->unsignedSmallInteger('whatsapp_reminder_hours')->default(2)->after('whatsapp_send_reminder');
                    $table->boolean('whatsapp_send_rating')->default(true)->after('whatsapp_reminder_hours');
                    $table->text('whatsapp_confirmation_template')->nullable()->after('whatsapp_send_rating');
                    $table->text('whatsapp_reminder_template')->nullable()->after('whatsapp_confirmation_template');
                    $table->text('whatsapp_rating_template')->nullable()->after('whatsapp_reminder_template');
                    $table->boolean('allow_client_self_service')->default(true)->after('whatsapp_rating_template');
                    $table->unsignedSmallInteger('client_cancel_min_hours')->default(2)->after('allow_client_self_service');
                }
            });
        }

        if (Schema::hasTable('saas_plans')) {
            Schema::table('saas_plans', function (Blueprint $table): void {
                if (! Schema::hasColumn('saas_plans', 'whatsapp_enabled')) {
                    $table->boolean('whatsapp_enabled')->default(true)->after('max_units');
                }
            });
        }

        if (Schema::hasTable('appointments')) {
            Schema::table('appointments', function (Blueprint $table): void {
                if (! Schema::hasColumn('appointments', 'public_token')) {
                    $table->string('public_token', 64)->nullable()->unique()->after('notes');
                    $table->timestamp('confirmation_sent_at')->nullable()->after('public_token');
                    $table->timestamp('reminder_sent_at')->nullable()->after('confirmation_sent_at');
                    $table->timestamp('rating_sent_at')->nullable()->after('reminder_sent_at');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('appointments') && Schema::hasColumn('appointments', 'public_token')) {
            Schema::table('appointments', function (Blueprint $table): void {
                $table->dropUnique(['public_token']);
                $table->dropColumn([
                    'public_token',
                    'confirmation_sent_at',
                    'reminder_sent_at',
                    'rating_sent_at',
                ]);
            });
        }

        if (Schema::hasTable('saas_plans') && Schema::hasColumn('saas_plans', 'whatsapp_enabled')) {
            Schema::table('saas_plans', function (Blueprint $table): void {
                $table->dropColumn('whatsapp_enabled');
            });
        }

        if (Schema::hasTable('barbershops') && Schema::hasColumn('barbershops', 'whatsapp_instance_name')) {
            Schema::table('barbershops', function (Blueprint $table): void {
                $table->dropColumn([
                    'whatsapp_instance_name',
                    'whatsapp_status',
                    'whatsapp_connected_at',
                    'whatsapp_send_confirmation',
                    'whatsapp_send_reminder',
                    'whatsapp_reminder_hours',
                    'whatsapp_send_rating',
                    'whatsapp_confirmation_template',
                    'whatsapp_reminder_template',
                    'whatsapp_rating_template',
                    'allow_client_self_service',
                    'client_cancel_min_hours',
                ]);
            });
        }
    }
};
