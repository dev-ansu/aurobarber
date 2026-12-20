<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saas_satisfaction_surveys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barbershop_id')
                ->nullable()
                ->constrained('barbershops')
                ->nullOnDelete();
            $table->string('token', 64)->unique();
            $table->string('title', 160)->default('Como está sua experiência com o AuroBarber?');
            $table->string('respondent_name', 120)->nullable();
            $table->string('respondent_role', 120)->nullable();
            $table->string('barbershop_name', 150)->nullable();
            $table->string('city', 120)->nullable();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->text('comment')->nullable();
            $table->boolean('allow_public_display')->default(false);
            $table->string('status', 20)->default('pending')->index(); // pending, answered, published, archived
            $table->boolean('is_featured')->default(false);
            $table->timestamp('answered_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saas_satisfaction_surveys');
    }
};
