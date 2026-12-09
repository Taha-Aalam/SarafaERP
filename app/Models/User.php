<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    /** @var array<int, string> */
    protected $fillable = [
        'branch_id',
        'name',
        'email',
        'role',
        'phone',
        'employee_code',
        'commission_rate',
        'monthly_target',
        'salary',
        'mfa_enabled',
        'is_active',
        'email_verified_at',
        'password',
    ];

    protected $hidden = ['password', 'remember_token', 'totp_secret'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'mfa_enabled' => 'boolean',
            // Deliberately NOT in $fillable: enrollment sets it via forceFill.
            'totp_secret' => 'encrypted',
            'is_active' => 'boolean',
            'phone' => 'encrypted',
            'commission_rate' => 'decimal:2',
            'monthly_target' => 'decimal:2',
            'salary' => 'decimal:2',
        ];
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function salesInvoices()
    {
        return $this->hasMany(Invoice::class, 'salesperson_id');
    }

    public function hasRole(string|array $roles): bool
    {
        return in_array($this->role, is_array($roles) ? $roles : [$roles], true);
    }

    /**
     * All permission capabilities granted to each role, loaded once per
     * request from the role_permissions table (single source of truth).
     *
     * @return array<string, array<int, string>>
     */
    protected static function rolePermissionMap(): array
    {
        // Cached on the container (one load per request/app lifecycle)
        // rather than a process-global static, which would leak stale
        // permissions across test cases in a single PHPUnit process.
        if (app()->bound('rolePermissionMap')) {
            return app('rolePermissionMap');
        }

        $map = RolePermission::all()
            ->mapWithKeys(fn (RolePermission $row) => [
                $row->role => is_array($row->permissions) ? $row->permissions : [],
            ])
            ->all();

        app()->instance('rolePermissionMap', $map);

        return $map;
    }

    /**
     * Whether this user holds a capability such as "rates.read" or
     * "rates.approve". Admins implicitly hold every capability; roles
     * with no row (or no matching entry) are denied by default.
     */
    public function hasPermission(string $capability): bool
    {
        if ($this->role === 'admin') {
            return true;
        }

        $permissions = self::rolePermissionMap()[$this->role] ?? [];

        return in_array('*', $permissions, true) || in_array($capability, $permissions, true);
    }

    /**
     * Whether this user holds at least one of the given capabilities.
     */
    public function hasAnyPermission(string|array $capabilities): bool
    {
        foreach (is_array($capabilities) ? $capabilities : [$capabilities] as $capability) {
            if ($this->hasPermission($capability)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether this user may override the auto-fetched metal rate for a
     * single bill/valuation (admin/manager only).
     */
    public function canOverrideMetalRate(): bool
    {
        return $this->hasRole(['admin', 'manager']);
    }
}
