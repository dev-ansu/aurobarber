<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            $currentSchema = (string) (DB::selectOne('SELECT current_schema() AS s')?->s ?? 'public');
            if ($currentSchema !== 'public') {
                return;
            }
        }

        if (! Schema::hasTable('saas_modules')) {
            Schema::create('saas_modules', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 60)->unique();
                $table->string('name', 120);
                $table->text('description')->nullable();
                $table->decimal('monthly_price', 10, 2)->default(29.90);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('barbershop_modules')) {
            Schema::create('barbershop_modules', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('barbershop_id')->constrained('barbershops')->cascadeOnDelete();
                $table->foreignId('saas_module_id')->constrained('saas_modules')->cascadeOnDelete();
                $table->string('status', 24)->default('active'); // active, expired, revoked, suspended
                $table->string('source', 32)->default('addon_paid'); // addon_paid, manual_grant, trial
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->decimal('price_snapshot', 10, 2)->nullable();
                $table->foreignId('granted_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('revoked_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('revoked_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->unique(['barbershop_id', 'saas_module_id'], 'barbershop_modules_unique_pair');
                $table->index(['barbershop_id', 'status', 'expires_at'], 'barbershop_modules_entitlement_idx');
            });
        }

        $now = now();
        $tableName = DB::connection()->getDriverName() === 'pgsql' ? 'public.saas_modules' : 'saas_modules';

        if (! DB::table($tableName)->where('code', 'whatsapp')->exists()) {
            DB::table($tableName)->insert([
                'code' => 'whatsapp',
                'name' => 'Módulo WhatsApp & Automações',
                'description' => 'Conexão própria via QR Code, confirmações, lembretes anti-falta, avaliações pós-atendimento, aniversariantes, resumo diário e OTP no portal do cliente.',
                'monthly_price' => 29.90,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            $currentSchema = (string) (DB::selectOne('SELECT current_schema() AS s')?->s ?? 'public');
            if ($currentSchema !== 'public') {
                return;
            }
        }

        Schema::dropIfExists('barbershop_modules');
        Schema::dropIfExists('saas_modules');
    }
};
