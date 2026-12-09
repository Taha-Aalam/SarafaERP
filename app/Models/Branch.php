<?php

namespace App\Models;

use App\Models\Concerns\BelongsToActorBranch;
use Illuminate\Database\Eloquent\Model;

class Branch extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'name',
        'code',
        'phone',
        'email',
        'address',
        'city',
        'state',
        'gstin',
        'is_head_office',
        'is_active',
    ];

    use BelongsToActorBranch;

    protected function casts(): array
    {
        return ['is_head_office' => 'boolean', 'is_active' => 'boolean'];
    }

    protected function branchScopeColumn(): string
    {
        return 'id';
    }

    protected function forcesActorBranchOnCreate(): bool
    {
        return false;
    }

    public function counters()
    {
        return $this->hasMany(Counter::class);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function inventoryItems()
    {
        return $this->hasMany(InventoryItem::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }
}
