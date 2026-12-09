<?php

namespace App\Models;

use App\Models\Concerns\BelongsToActorBranch;
use Illuminate\Database\Eloquent\Model;

class CustomOrder extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'order_no',
        'branch_id',
        'customer_id',
        'title',
        'design_notes',
        'reference_image',
        'metal_type',
        'purity',
        'estimated_weight',
        'stone_details',
        'locked_rate',
        'estimated_amount',
        'advance_paid',
        'expected_delivery',
        'status',
        'invoice_id',
    ];

    use BelongsToActorBranch;

    protected function casts(): array
    {
        return ['expected_delivery' => 'date'];
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
