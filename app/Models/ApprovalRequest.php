<?php

namespace App\Models;

use App\Models\Concerns\BelongsToActorBranch;
use Illuminate\Database\Eloquent\Model;

class ApprovalRequest extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'branch_id',
        'type',
        'subject_type',
        'subject_id',
        'requested_by',
        'approved_by',
        'status',
        'reason',
        'payload',
        'decision_notes',
        'decided_at',
    ];

    use BelongsToActorBranch;

    protected function casts(): array
    {
        return ['payload' => 'array', 'decided_at' => 'datetime'];
    }

    public function subject()
    {
        return $this->morphTo();
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
