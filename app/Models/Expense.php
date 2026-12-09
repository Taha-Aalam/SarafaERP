<?php

namespace App\Models;

use App\Models\Concerns\BelongsToActorBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Expense extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'branch_id',
        'category',
        'amount',
        'expense_date',
        'paid_via',
        'description',
        'created_by',
    ];

    use BelongsToActorBranch;
    use SoftDeletes;

    protected function casts(): array
    {
        return ['expense_date' => 'date'];
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}
