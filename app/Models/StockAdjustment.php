<?php

namespace App\Models;

use App\Models\Concerns\BelongsToActorBranch;
use Illuminate\Database\Eloquent\Model;

class StockAdjustment extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'adjustment_no',
        'branch_id',
        'inventory_item_id',
        'type',
        'previous_weight',
        'new_weight',
        'reason',
        'status',
        'requested_by',
        'approved_by',
    ];

    use BelongsToActorBranch;

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function inventoryItem()
    {
        return $this->belongsTo(InventoryItem::class);
    }
}
