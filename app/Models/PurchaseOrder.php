<?php

namespace App\Models;

use App\Models\Concerns\BelongsToActorBranch;
use Illuminate\Database\Eloquent\Model;

class PurchaseOrder extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'po_no',
        'supplier_id',
        'branch_id',
        'order_date',
        'expected_date',
        'total_weight',
        'total_amount',
        'status',
        'notes',
    ];

    use BelongsToActorBranch;

    protected function casts(): array
    {
        return ['order_date' => 'date', 'expected_date' => 'date'];
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}
