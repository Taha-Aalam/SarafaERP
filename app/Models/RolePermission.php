<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RolePermission extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'role',
        'permissions',
    ];

    protected function casts(): array
    {
        return ['permissions' => 'array'];
    }
}
