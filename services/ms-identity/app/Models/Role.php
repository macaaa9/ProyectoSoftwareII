<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    use HasFactory;

    public const ADMINISTRADOR = 'Administrator';

    // Roles de los que dependen los permisos del API Gateway: no se renombran ni se eliminan
    private const DEL_SISTEMA = [self::ADMINISTRADOR, 'Seller'];

    protected $appends = ['is_system'];

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'name',
        'description',
    ];

    public function getIsSystemAttribute(): bool
    {
        // Se compara el nombre guardado: no cambia aunque se esté editando
        return in_array($this->getOriginal('name'), self::DEL_SISTEMA, true);
    }

    /**
     * Get the users assigned to this role.
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}