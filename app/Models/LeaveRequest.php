<?php

namespace App\Models;

use App\Models\Concerns\BelongsToActorBranch;
use Illuminate\Database\Eloquent\Model;

class LeaveRequest extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'user_id',
        'branch_id',
        'start_date',
        'end_date',
        'reason',
        'status',
        'approved_by',
    ];

    use BelongsToActorBranch;

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
