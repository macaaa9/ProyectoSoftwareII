<?php

namespace App\Models\Concerns;

use App\Models\PurchaseOrder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Operación de una orden que mueve stock en ms-inventory. Nace "pending" y pasa a "completed"
 * cuando ms-inventory confirma; si la rechaza, se borra.
 */
trait MovesStock
{
    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    abstract public function inventoryPayload(): array;
}
