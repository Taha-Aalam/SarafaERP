<?php

namespace App\Models;

use App\Models\Concerns\BelongsToActorBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class GoldScheme extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'scheme_no',
        'branch_id',
        'customer_id',
        'scheme_name',
        'monthly_amount',
        'duration_months',
        'bonus_amount',
        'start_date',
        'maturity_date',
        'total_paid',
        'status',
    ];

    use BelongsToActorBranch;
    use SoftDeletes;

    protected function casts(): array
    {
        return ['start_date' => 'date', 'maturity_date' => 'date'];
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function installments()
    {
        return $this->hasMany(SchemeInstallment::class);
    }
}
