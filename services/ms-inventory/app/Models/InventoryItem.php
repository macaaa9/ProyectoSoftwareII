<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryItem extends Model
{
    // Semáforo de inventario (RF15)
    public const DISPONIBLE = 'disponible';   // verde: stock > mínimo
    public const STOCK_BAJO = 'stock_bajo';   // amarillo: 0 < stock <= mínimo
    public const AGOTADO = 'agotado';         // rojo: stock = 0

    public const ESTADOS = [self::DISPONIBLE, self::STOCK_BAJO, self::AGOTADO];

    // Se calculan en cada lectura, así nunca quedan desactualizados (RF19)
    protected $appends = ['status', 'suggested_quantity'];

    protected $fillable = [
        'product_id',
        'sku',
        'quantity',
        'minimum_stock',
        'maximum_stock',
        'location',
    ];

    protected $casts = [
        'product_id' => 'integer',
        'quantity' => 'integer',
        'minimum_stock' => 'integer',
        'maximum_stock' => 'integer',
    ];

    public function movements(): HasMany
    {
        return $this->hasMany(
            StockMovement::class,
            'product_id',
            'product_id'
        );
    }

    // Reparto del total entre bodegas
    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class, 'product_id', 'product_id')->orderBy('warehouse_id');
    }

    public function getStatusAttribute(): string
    {
        if ($this->quantity <= 0) {
            return self::AGOTADO;
        }

        return $this->quantity <= $this->minimum_stock ? self::STOCK_BAJO : self::DISPONIBLE;
    }

    /**
     * Cantidad sugerida a reponer: stock máximo - stock actual (RF17).
     * Nulo si el producto no requiere reposición o si no tiene un máximo configurado.
     */
    public function getSuggestedQuantityAttribute(): ?int
    {
        if ($this->status === self::DISPONIBLE || $this->maximum_stock === null) {
            return null;
        }

        return max(0, $this->maximum_stock - $this->quantity);
    }

    // La misma regla de getStatusAttribute(), en SQL
    public function scopeConEstado(Builder $query, string $estado): void
    {
        match ($estado) {
            self::AGOTADO => $query->where('quantity', '<=', 0),
            self::STOCK_BAJO => $query->where('quantity', '>', 0)->whereColumn('quantity', '<=', 'minimum_stock'),
            self::DISPONIBLE => $query->where('quantity', '>', 0)->whereColumn('quantity', '>', 'minimum_stock'),
        };
    }

    // Productos en amarillo o en rojo
    public function scopePorReponer(Builder $query): void
    {
        $query->where(fn ($q) => $q->where('quantity', '<=', 0)->orWhereColumn('quantity', '<=', 'minimum_stock'));
    }
}