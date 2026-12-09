<?php

namespace App\Models;

use App\Casts\EncryptedDate;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'customer_code',
        'name',
        'phone',
        'email',
        'address',
        'dob',
        'anniversary',
        'pan_number',
        'group_tier',
        'credit_limit',
        'outstanding_balance',
        'loyalty_points',
        'referred_by',
        'preferences',
        'notes',
        'phone_hash',
    ];

    /** @var array<int, string> */
    protected $hidden = ['pan_number', 'phone_hash'];

    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'phone' => 'encrypted',
            'pan_number' => 'encrypted',
            'email' => 'encrypted',
            'dob' => EncryptedDate::class,
            'anniversary' => EncryptedDate::class,
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $customer) {
            // blind index maintained from the (decrypted) phone value
            $customer->phone_hash = self::phoneHashFor($customer->phone);
        });
    }

    /**
     * Normalised blind index for exact phone lookups over encrypted
     * numbers: sha256 of the digit-normalised phone (Indian country
     * code / leading zero stripped).
     */
    public static function phoneHashFor(?string $phone): ?string
    {
        if ($phone === null || trim($phone) === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            $digits = substr($digits, 2);
        } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        return $digits === '' ? null : hash('sha256', $digits);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function oldGoldPurchases()
    {
        return $this->hasMany(OldGoldPurchase::class);
    }

    public function goldSchemes()
    {
        return $this->hasMany(GoldScheme::class);
    }

    public function loyaltyTransactions()
    {
        return $this->hasMany(LoyaltyTransaction::class);
    }

    public function wishlists()
    {
        return $this->hasMany(CustomerWishlist::class);
    }

    public function daysUntilEvent(string $type = 'birthday'): ?int
    {
        $field = $type === 'anniversary' ? 'anniversary' : 'dob';
        $date = $this->{$field};
        if (! $date) {
            return null;
        }

        $now = now()->startOfDay();
        $thisYearEvent = Carbon::create($now->year, $date->month, $date->day)->startOfDay();
        if ($thisYearEvent->lt($now)) {
            $thisYearEvent = Carbon::create($now->year + 1, $date->month, $date->day)->startOfDay();
        }

        return (int) $now->diffInDays($thisYearEvent, false);
    }

    public function nextEventDate(string $type = 'birthday'): ?Carbon
    {
        $field = $type === 'anniversary' ? 'anniversary' : 'dob';
        $date = $this->{$field};
        if (! $date) {
            return null;
        }

        $now = now()->startOfDay();
        $thisYearEvent = Carbon::create($now->year, $date->month, $date->day)->startOfDay();
        if ($thisYearEvent->lt($now)) {
            $thisYearEvent = Carbon::create($now->year + 1, $date->month, $date->day)->startOfDay();
        }

        return $thisYearEvent;
    }

    public static function getUpcomingEvents(string $type = 'birthday', string $window = '7days')
    {
        $field = $type === 'anniversary' ? 'anniversary' : 'dob';

        return static::whereNotNull($field)->get()->filter(function ($customer) use ($type, $field, $window) {
            $days = $customer->daysUntilEvent($type);
            if ($days === null) {
                return false;
            }

            $date = $customer->{$field};
            $now = now()->startOfDay();

            switch ($window) {
                case 'today':
                case '1day':
                case '1':
                    return $days === 0;
                case '7days':
                case '7':
                    return $days >= 0 && $days <= 7;
                case '15days':
                case '15':
                    return $days >= 0 && $days <= 15;
                case '30days':
                case '1month':
                case '30':
                    return $days >= 0 && $days <= 30;
                case 'month':
                case 'this_month':
                    return $date->month === $now->month;
                default:
                    return true;
            }
        })->sortBy(fn ($c) => $c->daysUntilEvent($type))->values();
    }
}
