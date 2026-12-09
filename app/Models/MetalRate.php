<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MetalRate extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'branch_id',
        'metal_type',
        'purity',
        'rate_per_gram',
        'effective_at',
        'status',
        'created_by',
        'approved_by',
        'notes',
    ];

    protected function casts(): array
    {
        return ['effective_at' => 'datetime'];
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public static function latestApprovedRow(string $metalType, string $purity, ?int $branchId = null): ?self
    {
        $query = self::where('metal_type', $metalType)
            ->where('purity', $purity)
            ->where('status', 'approved')
            ->where('effective_at', '<=', now());

        if ($branchId) {
            $branchRate = (clone $query)->where('branch_id', $branchId)->latest('effective_at')->first();
            if ($branchRate) {
                return $branchRate;
            }
        }

        return $query->whereNull('branch_id')->latest('effective_at')->first()
            ?? $query->latest('effective_at')->first();
    }

    /**
     * Latest approved rate is stale when it is missing or older than 2 hours
     * during market hours (09:00–23:00 IST). App records times in UTC, so the
     * market-hours check is evaluated in Asia/Kolkata.
     */
    public static function latestRateIsStale(): bool
    {
        $row = self::latestApprovedRow('Gold', '24K');
        if (! $row || ! $row->effective_at) {
            return true;
        }

        $nowIst = now()->timezone('Asia/Kolkata');
        $inMarketHours = $nowIst->hour >= 9 && $nowIst->hour < 23;

        return $inMarketHours && $row->effective_at->lt(now()->subHours(2));
    }

    public static function latestRate(string $metalType, string $purity, ?int $branchId = null): float
    {
        $query = self::where('metal_type', $metalType)
            ->where('purity', $purity)
            ->where('status', 'approved')
            ->where('effective_at', '<=', now());

        if ($branchId) {
            $branchRate = (clone $query)->where('branch_id', $branchId)->latest('effective_at')->first();
            if ($branchRate) {
                return (float) $branchRate->rate_per_gram;
            }
        }

        $global = $query->whereNull('branch_id')->latest('effective_at')->first()
            ?? $query->latest('effective_at')->first();

        return $global ? (float) $global->rate_per_gram : 0.0;
    }
}
