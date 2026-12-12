<?php

namespace App\Models;

use App\Models\Concerns\MovesStock;
use Illuminate\Database\Eloquent\Model;

class SupplierReturn extends Model
{
    use MovesStock;

    protected $fillable = ['purchase_order_id', 'product_id', 'quantity', 'reason', 'user_id', 'status', 'operation_id'];

    public function inventoryPayload(): array
    {
        return [
            'operation_id' => $this->operation_id,
            'concept' => 'supplier_return',
            'reference' => "OC-{$this->purchase_order_id}",
            'description' => $this->reason,
            'items' => [['product_id' => $this->product_id, 'quantity' => $this->quantity]],
        ];
    }
}
