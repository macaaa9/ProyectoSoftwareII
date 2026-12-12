<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            // Por qué se movió el stock: recepción de compra o devolución. Nulo = entrada, salida o ajuste manual
            $table->string('concept', 30)->nullable()->after('type');
            $table->string('reference', 100)->nullable()->after('reference_id');
            $table->unsignedBigInteger('user_id')->nullable()->after('reference');

            // Identifica la operación que pidió otro servicio: si la repite, no se aplica dos veces
            $table->uuid('operation_id')->nullable()->after('user_id');
            $table->unique(['operation_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropUnique(['operation_id', 'product_id']);
            $table->dropColumn(['concept', 'reference', 'user_id', 'operation_id']);
        });
    }
};
