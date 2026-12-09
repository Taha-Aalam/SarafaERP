<?php

namespace App\Models;

use App\Models\Concerns\BelongsToActorBranch;
use Illuminate\Database\Eloquent\Model;

class SalaryPayment extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'user_id',
        'branch_id',
        'month',
        'base_salary',
        'commission_amount',
        'deductions',
        'net_paid',
        'paid_at',
        'payment_method',
        'notes',
    ];

    use BelongsToActorBranch;

    protected function casts(): array
    {
        return ['paid_at' => 'date'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
