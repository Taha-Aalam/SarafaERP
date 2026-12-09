<?php

namespace App\Models;

use App\Models\Concerns\BelongsToActorBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SalesReturn extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'return_no',
        'invoice_id',
        'customer_id',
        'branch_id',
        'return_type',
        'condition',
        'return_weight',
        'tested_purity',
        'return_value',
        'refund_amount',
        'reason',
        'status',
        'approved_by',
    ];

    use BelongsToActorBranch;
    use SoftDeletes;

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}
