<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Bodegas y traslados (RF04, RF05). `stocks` reparte por bodega el total de inventory_items.quantity.
 * Todo lo que ya existía queda en la "Bodega principal".
 */
return new class extends Migration
{
    public function up(): void
    {
        // El semáforo y los límites son del producto, no de cada bodega
        Schema::table('stocks', function (Blueprint $table) {
            $table->dropIndex(['status']);
        });
        Schema::table('stocks', function (Blueprint $table) {
            $table->dropColumn(['min_stock', 'max_stock', 'status']);
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->string('type', 20)->change(); // era un enum sin 'transfer'
        });
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->foreignId('warehouse_id')->nullable()->after('product_id')->constrained('warehouses');
            // Solo en traslados
            $table->foreignId('destination_warehouse_id')->nullable()->after('warehouse_id')->constrained('warehouses');
        });

        $principal = (int) config('services.rabbitmq.bodega_id');
        $ahora = now();

        if (! DB::table('warehouses')->where('id', $principal)->exists()) {
            DB::table('warehouses')->insert([
                'id' => $principal, 'name' => 'Bodega principal', 'active' => true, 'created_at' => $ahora, 'updated_at' => $ahora,
            ]);
        }

        DB::table('inventory_items')->orderBy('id')->each(fn ($item) => DB::table('stocks')->insertOrIgnore([
            'product_id' => $item->product_id, 'warehouse_id' => $principal, 'quantity' => $item->quantity,
            'created_at' => $ahora, 'updated_at' => $ahora,
        ]));
        DB::table('stock_movements')->whereNull('warehouse_id')->update(['warehouse_id' => $principal]);
    }

    public function down(): void
    {
        DB::table('stock_movements')->where('type', 'transfer')->delete();
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('destination_warehouse_id');
            $table->dropConstrainedForeignId('warehouse_id');
        });
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->enum('type', ['entry', 'exit', 'adjustment'])->change();
        });
        DB::table('stocks')->delete();
        Schema::table('stocks', function (Blueprint $table) {
            $table->unsignedInteger('min_stock')->default(0);
            $table->unsignedInteger('max_stock')->default(0);
            $table->string('status', 20)->default('out')->index();
        });
    }
};
