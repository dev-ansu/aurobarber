<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('club_plans')) {
            Schema::create('club_plans', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('barbershop_id')->index();
                $table->string('name', 120);
                $table->text('description')->nullable();
                $table->decimal('monthly_price', 10, 2);
                $table->unsignedSmallInteger('billing_cycle_days')->default(30);
                $table->unsignedSmallInteger('monthly_limit')->nullable(); // null = ilimitado
                $table->json('included_service_ids')->nullable(); // null/vazio = todos os serviços
                $table->decimal('commission_service_value', 10, 2)->nullable(); // base opcional para comissão do barbeiro
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('client_subscriptions')) {
            Schema::create('client_subscriptions', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('barbershop_id')->index();
                $table->unsignedBigInteger('barbershop_client_id')->index();
                $table->unsignedBigInteger('club_plan_id')->index();
                $table->string('status', 30)->default('active')->index(); // active, past_due, cancelled
                $table->date('started_at');
                $table->date('expires_at')->index();
                $table->timestamp('last_paid_at')->nullable();
                $table->string('payment_method', 30)->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('appointments')) {
            Schema::table('appointments', function (Blueprint $table): void {
                if (! Schema::hasColumn('appointments', 'client_subscription_id')) {
                    $table->unsignedBigInteger('client_subscription_id')->nullable()->after('barbershop_id')->index();
                    $table->boolean('covered_by_club')->default(false)->after('client_subscription_id');
                }
            });
        }

        if (Schema::hasTable('barbershop_clients')) {
            Schema::table('barbershop_clients', function (Blueprint $table): void {
                if (! Schema::hasColumn('barbershop_clients', 'last_retention_contact_at')) {
                    $table->timestamp('last_retention_contact_at')->nullable()->after('last_visit_at');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('barbershop_clients') && Schema::hasColumn('barbershop_clients', 'last_retention_contact_at')) {
            Schema::table('barbershop_clients', function (Blueprint $table): void {
                $table->dropColumn('last_retention_contact_at');
            });
        }

        if (Schema::hasTable('appointments') && Schema::hasColumn('appointments', 'client_subscription_id')) {
            Schema::table('appointments', function (Blueprint $table): void {
                $table->dropColumn(['client_subscription_id', 'covered_by_club']);
            });
        }

        Schema::dropIfExists('client_subscriptions');
        Schema::dropIfExists('club_plans');
    }
};
