<?php

namespace App\Models;

use App\Models\Concerns\BelongsToActorBranch;
use Illuminate\Database\Eloquent\Model;

class Counter extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'branch_id',
        'name',
        'code',
        'is_active',
    ];

    use BelongsToActorBranch;

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}
