<?php

namespace App\Models;

use App\Models\Concerns\MovesStock;
use Illuminate\Database\Eloquent\Model;

class PurchaseReceipt extends Model
{
    use MovesStock;

    protected $fillable = ['purchase_order_id', 'items', 'note', 'user_id', 'status', 'operation_id'];

    protected function casts(): array
    {
        return ['items' => 'array'];
    }

    public function inventoryPayload(): array
    {
        return [
            'operation_id' => $this->operation_id,
            'concept' => 'purchase_receipt',
            'reference' => "OC-{$this->purchase_order_id}",
            'description' => $this->note ?: "Recepción de la orden de compra {$this->purchase_order_id}",
            'items' => $this->items,
        ];
    }
}
