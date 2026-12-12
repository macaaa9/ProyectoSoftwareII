<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Unidades de un producto en una bodega. La suma de todas es inventory_items.quantity. */
class Stock extends Model
{
    protected $fillable = ['product_id', 'warehouse_id', 'quantity'];

    protected $casts = ['product_id' => 'integer', 'warehouse_id' => 'integer', 'quantity' => 'integer'];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }
}
