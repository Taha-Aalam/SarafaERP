<?php

namespace App\Models;

use App\Models\Concerns\BelongsToActorBranch;
use Illuminate\Database\Eloquent\Model;

class StockTransfer extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'transfer_no',
        'from_branch_id',
        'to_branch_id',
        'from_counter_id',
        'to_counter_id',
        'initiated_by',
        'approved_by',
        'status',
        'notes',
        'transferred_at',
    ];

    use BelongsToActorBranch;

    protected function branchScopeColumn(): string
    {
        return 'from_branch_id';
    }

    protected function casts(): array
    {
        return ['transferred_at' => 'datetime'];
    }

    public function fromBranch()
    {
        return $this->belongsTo(Branch::class, 'from_branch_id');
    }

    public function toBranch()
    {
        return $this->belongsTo(Branch::class, 'to_branch_id');
    }

    public function items()
    {
        return $this->hasMany(StockTransferItem::class);
    }
}
