<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Warehouse extends Model
{
    protected $fillable = ['name', 'location', 'active'];

    protected $appends = ['main'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'units' => 'integer'];
    }

    // Bodega de las operaciones que no indican una: altas, recepciones y devoluciones a proveedor
    public static function principal(): int
    {
        return (int) config('services.rabbitmq.bodega_id');
    }

    public function getMainAttribute(): bool
    {
        return $this->id === self::principal();
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class);
    }
}
