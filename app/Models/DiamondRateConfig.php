<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DiamondRateConfig extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'shape',
        'cut',
        'color',
        'clarity',
        'rate_per_carat',
    ];
}
