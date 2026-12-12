<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cada token lleva la versión con la que se emitió: al subirla se anulan todos los anteriores
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('token_version')->default(0)->after('active');
        });

        // Tokens anulados al cerrar sesión. Se borran cuando vencen
        Schema::create('revoked_tokens', function (Blueprint $table) {
            $table->uuid('jti')->primary();
            $table->timestamp('expires_at')->index();
        });

        // Recuperación de contraseña: un solo código vigente por usuario, guardado como hash
        Schema::create('password_reset_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('code_hash');
            $table->timestamp('expires_at');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_codes');
        Schema::dropIfExists('revoked_tokens');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('token_version');
        });
    }
};
