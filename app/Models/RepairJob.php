<?php

namespace App\Models;

use App\Models\Concerns\BelongsToActorBranch;
use Illuminate\Database\Eloquent\Model;

class RepairJob extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'job_no',
        'branch_id',
        'customer_id',
        'item_description',
        'before_photo',
        'receiving_weight',
        'artisan_id',
        'repair_charges',
        'paid_amount',
        'expected_delivery',
        'status',
        'notes',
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

    public function artisan()
    {
        return $this->belongsTo(User::class, 'artisan_id');
    }
}
