<?php

namespace App\Models;

use App\Models\Concerns\BelongsToActorBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PurchaseInvoice extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'bill_no',
        'supplier_id',
        'branch_id',
        'purchase_order_id',
        'bill_date',
        'metal_type',
        'purity',
        'metal_weight',
        'stone_amount',
        'making_amount',
        'gst_amount',
        'total_amount',
        'paid_amount',
        'status',
    ];

    use BelongsToActorBranch;
    use SoftDeletes;

    protected function casts(): array
    {
        return ['bill_date' => 'date'];
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function payments()
    {
        return $this->hasMany(SupplierPayment::class);
    }
}
