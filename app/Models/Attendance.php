<?php

namespace App\Models;

use App\Models\Concerns\BelongsToActorBranch;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'user_id',
        'branch_id',
        'date',
        'check_in',
        'check_out',
        'shift',
        'status',
        'notes',
    ];

    use BelongsToActorBranch;

    protected function casts(): array
    {
        return ['date' => 'date'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}
