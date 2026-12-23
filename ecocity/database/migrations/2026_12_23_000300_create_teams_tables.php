<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * MySQL не умеет частичные уникальные индексы. Вместо них используются
 * генерируемые столбцы: для «неактивных» строк они равны NULL, а NULL
 * уникальному индексу не мешает.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teams', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->index();
            $table->text('description')->nullable();
            $table->dateTime('disbanded_at')->nullable()->index();
            // utf8mb4_bin: в utf8mb4_unicode_ci «й» и «и» считаются одной буквой.
            $table->string('active_name', 50)->collation('utf8mb4_bin')->nullable()
                ->storedAs('IF(disbanded_at IS NULL, LOWER(name), NULL)')->unique();
            $table->timestamps();
        });

        Schema::create('team_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('user_id')->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->boolean('is_captain')->default(false);
            $table->dateTime('joined_at');
            $table->dateTime('left_at')->nullable();
            $table->enum('end_reason', ['left', 'removed_by_captain', 'removed_by_admin', 'blocked', 'team_disbanded'])->nullable();
            $table->unsignedBigInteger('active_user_id')->nullable()
                ->storedAs('IF(left_at IS NULL, user_id, NULL)')->unique();
            $table->unsignedBigInteger('captain_team_id')->nullable()
                ->storedAs('IF(left_at IS NULL AND is_captain = 1, team_id, NULL)')->unique();
            $table->timestamps();

            $table->index(['team_id', 'left_at']);
        });

        DB::statement('ALTER TABLE team_memberships ADD CONSTRAINT chk_memberships_end
            CHECK ((left_at IS NULL) = (end_reason IS NULL))');

        Schema::create('team_join_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('user_id')->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->enum('status', ['pending', 'approved', 'rejected', 'withdrawn', 'annulled'])->default('pending')->index();
            $table->string('comment', 500)->nullable()->comment('Комментарий капитана при отклонении');
            $table->foreignId('decided_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->dateTime('decided_at')->nullable();
            $table->unsignedBigInteger('pending_user_id')->nullable()
                ->storedAs("IF(status = 'pending', user_id, NULL)");
            $table->timestamps();

            $table->unique(['team_id', 'pending_user_id']);
        });

        Schema::create('team_invites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->char('token_hash', 64)->unique()->comment('SHA-256 токена, сам токен не хранится');
            $table->dateTime('expires_at')->index();
            $table->unsignedSmallInteger('max_uses');
            $table->unsignedSmallInteger('uses_count')->default(0);
            $table->dateTime('revoked_at')->nullable();
            $table->timestamps();
        });

        DB::statement('ALTER TABLE team_invites ADD CONSTRAINT chk_invites_uses CHECK (uses_count <= max_uses)');
    }

    public function down(): void
    {
        Schema::dropIfExists('team_invites');
        Schema::dropIfExists('team_join_requests');
        Schema::dropIfExists('team_memberships');
        Schema::dropIfExists('teams');
    }
};
