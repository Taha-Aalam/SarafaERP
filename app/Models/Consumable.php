<?php

namespace App\Models;

use App\Models\Concerns\BelongsToActorBranch;
use Illuminate\Database\Eloquent\Model;

class Consumable extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'branch_id',
        'sku',
        'name',
        'quantity',
        'reorder_level',
        'unit',
    ];

    use BelongsToActorBranch;

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}
