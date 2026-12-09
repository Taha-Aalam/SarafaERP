<?php

namespace App\Models;

use App\Models\Concerns\BelongsToActorBranch;
use Illuminate\Database\Eloquent\Model;

class InventoryItem extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'item_code',
        'barcode',
        'product_id',
        'branch_id',
        'counter_id',
        'supplier_id',
        'gross_weight',
        'stone_weight',
        'diamond_weight',
        'net_weight',
        'purity',
        'huid',
        'hallmark_center',
        'hallmark_date',
        'hallmark_charge',
        'purchase_cost',
        'stone_charge',
        'diamond_charge',
        'other_charge',
        'status',
        'verified_at',
        'notes',
    ];

    use BelongsToActorBranch;

    protected function casts(): array
    {
        return [
            'hallmark_date' => 'date',
            'verified_at' => 'datetime',
        ];
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function counter()
    {
        return $this->belongsTo(Counter::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function movements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function hallmarkRecords()
    {
        return $this->hasMany(HallmarkRecord::class);
    }
}
