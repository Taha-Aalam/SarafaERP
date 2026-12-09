<?php

namespace App\Models;

use App\Models\Concerns\BelongsToActorBranch;
use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'inventory_item_id',
        'branch_id',
        'type',
        'reference',
        'notes',
        'user_id',
    ];

    use BelongsToActorBranch;

    public function inventoryItem()
    {
        return $this->belongsTo(InventoryItem::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
