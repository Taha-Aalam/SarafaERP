<?php

namespace App\Models;

use App\Models\Concerns\BelongsToActorBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Voucher extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'voucher_no',
        'branch_id',
        'type',
        'account_id',
        'contra_account_id',
        'amount',
        'voucher_date',
        'narration',
        'reference',
        'created_by',
    ];

    use BelongsToActorBranch;
    use SoftDeletes;

    /**
     * A soft-deleted voucher must not keep its balance effect, and a
     * restored voucher (tinker-level, admin only — no restore UI) must
     * re-apply it. Living in model events keeps both paths consistent
     * wherever the delete/restore happens.
     */
    protected static function booted(): void
    {
        static::deleted(function (self $voucher) {
            if (! $voucher->isForceDeleting()) {
                $voucher->applyBalanceEffect(-1);
            }
        });

        static::restored(function (self $voucher) {
            $voucher->applyBalanceEffect(1);
        });
    }

    private function applyBalanceEffect(int $direction): void
    {
        $account = FinancialAccount::find($this->account_id);

        if (! $account) {
            return;
        }

        if ($this->type === 'receipt') {
            $direction === 1 ? $account->increment('balance', $this->amount) : $account->decrement('balance', $this->amount);
        } elseif ($this->type === 'payment') {
            $direction === 1 ? $account->decrement('balance', $this->amount) : $account->increment('balance', $this->amount);
        }
    }

    protected function casts(): array
    {
        return ['voucher_date' => 'date'];
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function account()
    {
        return $this->belongsTo(FinancialAccount::class, 'account_id');
    }

    public function contraAccount()
    {
        return $this->belongsTo(FinancialAccount::class, 'contra_account_id');
    }
}
