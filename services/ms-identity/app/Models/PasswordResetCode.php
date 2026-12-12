<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PasswordResetCode extends Model
{
    protected $fillable = ['user_id', 'code_hash', 'expires_at', 'attempts'];

    protected $casts = ['expires_at' => 'datetime', 'attempts' => 'integer'];
}
