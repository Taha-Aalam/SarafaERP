<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinancialAccount extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'code',
        'name',
        'type',
        'balance',
    ];
}
