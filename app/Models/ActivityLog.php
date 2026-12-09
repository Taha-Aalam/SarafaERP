<?php

namespace App\Models;

use App\Models\Concerns\BelongsToActorBranch;
use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'user_id',
        'branch_id',
        'module',
        'action',
        'subject_type',
        'subject_id',
        'description',
        'properties',
        'ip_address',
    ];

    use BelongsToActorBranch;

    protected function casts(): array
    {
        return ['properties' => 'array'];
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
