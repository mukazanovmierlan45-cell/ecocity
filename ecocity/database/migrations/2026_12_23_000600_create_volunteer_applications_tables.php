<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('volunteer_applications', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->index();
            $table->string('email')->index();
            $table->char('phone', 12);
            $table->enum('format', ['individual', 'team']);
            $table->string('team_name', 50)->nullable();
            $table->foreignId('direction_id')->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->string('comment', 1000)->nullable();
            $table->dateTime('consented_at')->comment('Когда дано согласие на обработку данных');
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->string('reject_reason', 1000)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->dateTime('reviewed_at')->nullable();
            $table->foreignId('user_id')->nullable()->unique()->comment('Учётная запись, созданная из заявки')
                ->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->string('pending_email')->nullable()
                ->storedAs("IF(status = 'pending', email, NULL)")->unique();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        DB::statement("ALTER TABLE volunteer_applications ADD CONSTRAINT chk_applications_team
            CHECK ((format = 'team') = (team_name IS NOT NULL))");

        Schema::create('volunteer_application_slots', function (Blueprint $table) {
            $table->foreignId('volunteer_application_id')->constrained()->cascadeOnDelete()->restrictOnUpdate();
            $table->enum('slot', ['weekday_morning', 'weekday_evening', 'weekend']);

            $table->primary(['volunteer_application_id', 'slot'], 'application_slots_primary');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('volunteer_application_slots');
        Schema::dropIfExists('volunteer_applications');
    }
};
