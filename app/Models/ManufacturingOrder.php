<?php

namespace App\Models;

use App\Models\Concerns\BelongsToActorBranch;
use Illuminate\Database\Eloquent\Model;

class ManufacturingOrder extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'job_no',
        'branch_id',
        'artisan_id',
        'design_name',
        'metal_type',
        'purity',
        'issued_weight',
        'expected_weight',
        'actual_weight',
        'wastage_weight',
        'metal_loss',
        'labour_charge',
        'stage',
        'expected_date',
        'completed_date',
        'status',
        'notes',
    ];

    use BelongsToActorBranch;

    protected function casts(): array
    {
        return ['expected_date' => 'date', 'completed_date' => 'date'];
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function artisan()
    {
        return $this->belongsTo(User::class, 'artisan_id');
    }
}
