<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = ['name', 'parent_id'];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    // Sube desde la categoría indicada hasta la raíz: ¿pasa por esta? Sirve para no formar ciclos
    public function isSelfOrAncestorOf(int $id): bool
    {
        $visitadas = [];

        while ($id && ! isset($visitadas[$id])) {
            if ($id === $this->id) {
                return true;
            }
            $visitadas[$id] = true;
            $id = (int) self::whereKey($id)->value('parent_id');
        }

        return false;
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}