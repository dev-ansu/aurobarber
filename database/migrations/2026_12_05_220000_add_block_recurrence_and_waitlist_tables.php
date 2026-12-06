<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('appointments')) {
            Schema::table('appointments', function (Blueprint $table): void {
                if (! Schema::hasColumn('appointments', 'block_group_id')) {
                    $table->string('block_group_id', 36)
                        ->nullable()
                        ->index()
                        ->after('is_blocked_slot');
                }
            });
        }

        if (! Schema::hasTable('waitlist_entries')) {
            Schema::create('waitlist_entries', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('barbershop_id')->index();
                $table->unsignedBigInteger('professional_id')->nullable()->index();
                $table->unsignedBigInteger('service_id')->nullable()->index();
                $table->date('desired_date')->index();
                $table->string('preferred_period', 20)->default('any'); // any, morning, afternoon, evening
                $table->string('client_name', 120);
                $table->text('client_phone');
                $table->string('client_phone_hash', 64)->nullable()->index();
                $table->string('status', 20)->default('waiting')->index(); // waiting, notified, booked, cancelled
                $table->timestamp('notified_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('waitlist_entries');

        if (Schema::hasTable('appointments') && Schema::hasColumn('appointments', 'block_group_id')) {
            Schema::table('appointments', function (Blueprint $table): void {
                $table->dropColumn('block_group_id');
            });
        }
    }
};
