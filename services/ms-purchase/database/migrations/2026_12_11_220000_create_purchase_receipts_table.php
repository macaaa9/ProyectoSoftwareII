<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // RF06: cada llegada de mercancía de una orden (puede haber varias)
        Schema::create('purchase_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained('purchase_orders');
            $table->json('items'); // [{"product_id": 1, "quantity": 5}]
            $table->string('note')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('status', 20)->default('pending');
            $table->uuid('operation_id')->unique();
            $table->timestamps();
        });

        // RF13: devoluciones a proveedor
        Schema::table('supplier_returns', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->after('reason');
            $table->string('status', 20)->default('pending')->after('user_id');
            $table->uuid('operation_id')->unique()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('supplier_returns', function (Blueprint $table) {
            $table->dropUnique(['operation_id']);
            $table->dropColumn(['user_id', 'status', 'operation_id']);
        });
        Schema::dropIfExists('purchase_receipts');
    }
};
