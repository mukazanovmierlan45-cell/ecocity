<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('direction_id')->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->string('title', 150)->index();
            $table->text('description');
            $table->string('address');
            $table->dateTime('starts_at')->index();
            $table->dateTime('ends_at')->index();
            $table->dateTime('registration_starts_at');
            $table->dateTime('registration_ends_at');
            $table->unsignedSmallInteger('capacity');
            $table->enum('status', ['draft', 'open', 'closed', 'completed', 'cancelled'])->default('draft');
            $table->string('cancel_reason', 1000)->nullable();
            $table->string('image', 100)->nullable()->comment('Базовое имя файлов в storage/app/public/events');
            $table->unsignedInteger('version')->default(1)->comment('Оптимистическая блокировка');
            $table->timestamps();

            $table->index(['status', 'starts_at']);
            $table->index(['status', 'registration_ends_at']);
        });

        DB::statement('ALTER TABLE events
            ADD CONSTRAINT chk_events_capacity CHECK (capacity > 0),
            ADD CONSTRAINT chk_events_period CHECK (ends_at > starts_at),
            ADD CONSTRAINT chk_events_registration CHECK (registration_ends_at >= registration_starts_at),
            ADD CONSTRAINT chk_events_registration_before_start CHECK (registration_ends_at <= starts_at),
            ADD CONSTRAINT chk_events_cancel_reason CHECK (status <> \'cancelled\' OR cancel_reason IS NOT NULL)');

        Schema::create('event_status_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete()->restrictOnUpdate();
            $table->foreignId('user_id')->nullable()->comment('NULL означает «Система»')
                ->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->enum('from_status', ['draft', 'open', 'closed', 'completed', 'cancelled']);
            $table->enum('to_status', ['draft', 'open', 'closed', 'completed', 'cancelled']);
            $table->string('comment', 1000)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_status_changes');
        Schema::dropIfExists('events');
    }
};
