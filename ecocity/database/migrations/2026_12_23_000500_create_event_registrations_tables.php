<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('team_id')->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('registered_by')->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->enum('status', ['confirmed', 'waitlisted', 'cancelled_by_team', 'excluded', 'event_cancelled', 'expired']);
            $table->dateTime('waitlisted_at')->nullable();
            $table->dateTime('confirmed_at')->nullable();
            $table->dateTime('ended_at')->nullable()->comment('Когда регистрация перестала действовать');
            $table->string('end_reason', 1000)->nullable()->comment('Причина исключения администратором');
            $table->unsignedBigInteger('active_team_id')->nullable()
                ->storedAs("IF(status IN ('confirmed', 'waitlisted'), team_id, NULL)");
            $table->timestamps();

            $table->unique(['event_id', 'active_team_id']);
            $table->index(['event_id', 'status']);
            $table->index(['team_id', 'status']);
        });

        Schema::create('registration_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_registration_id')->constrained()->cascadeOnDelete()->restrictOnUpdate();
            $table->foreignId('user_id')->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->boolean('attended')->nullable()->comment('NULL: присутствие ещё не отмечено');
            $table->timestamps();

            $table->unique(['event_registration_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registration_participants');
        Schema::dropIfExists('event_registrations');
    }
};
