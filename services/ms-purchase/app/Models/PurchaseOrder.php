<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrder extends Model
{
    public const PENDING = 'pending';
    public const SENT = 'sent';
    public const PARTIALLY_RECEIVED = 'partially_received';
    public const RECEIVED = 'received';
    public const CANCELLED = 'cancelled';

    protected $fillable = ['supplier_id', 'status', 'total'];

    protected function casts(): array
    {
        return ['total' => 'decimal:2'];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(PurchaseReceipt::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(SupplierReturn::class);
    }

    // Recepción o devolución que ms-inventory aún no ha confirmado (como máximo una por orden)
    public function pendingOperation(): PurchaseReceipt|SupplierReturn|null
    {
        return $this->receipts()->where('status', self::PENDING)->first()
            ?? $this->returns()->where('status', self::PENDING)->first();
    }

    public function canReceive(): bool
    {
        return in_array($this->status, [self::SENT, self::PARTIALLY_RECEIVED], true);
    }

    public function detail(): self
    {
        return $this->load('supplier:id,name', 'items', 'receipts', 'returns');
    }

    // Allowed manual transitions. "received" states are set by the reception endpoint.
    public function canChangeTo(string $status): bool
    {
        $allowed = [
            self::PENDING => [self::SENT, self::CANCELLED],
            self::SENT => [self::CANCELLED],
        ];

        return in_array($status, $allowed[$this->status] ?? [], true);
    }
}