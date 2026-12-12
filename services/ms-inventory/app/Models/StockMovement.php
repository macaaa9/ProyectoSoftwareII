<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    // Conceptos (RF06, RF13) y el tipo de movimiento que les corresponde
    public const RECEPCION = 'purchase_receipt';
    public const DEVOLUCION_CLIENTE = 'customer_return';
    public const DEVOLUCION_PROVEEDOR = 'supplier_return';

    // Cambia el stock de bodega; el total del producto queda igual (RF04, RF05)
    public const TRASLADO = 'transfer';

    protected $fillable = [
        'product_id',
        'warehouse_id',
        'destination_warehouse_id',
        'type',
        'concept',
        'quantity',
        'previous_stock',
        'new_stock',
        'description',
        'reference_id',
        'reference',
        'user_id',
        'operation_id',
    ];

    protected $casts = [
        'product_id' => 'integer',
        'warehouse_id' => 'integer',
        'destination_warehouse_id' => 'integer',
        'quantity' => 'integer',
        'previous_stock' => 'integer',
        'new_stock' => 'integer',
        'user_id' => 'integer',
    ];

    public function inventoryItem()
    {
        return $this->belongsTo(
            InventoryItem::class,
            'product_id',
            'product_id'
        );
    }
}