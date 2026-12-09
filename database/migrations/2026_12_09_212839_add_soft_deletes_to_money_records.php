<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tables whose records are money history: deleting through the app
     * soft-deletes (deleted_at) so the row — and the audit trail around
     * it — survives in the database while lists/totals exclude it.
     *
     * @var array<int, string>
     */
    private array $tables = [
        'invoices',
        'sales_returns',
        'old_gold_purchases',
        'vouchers',
        'expenses',
        'purchase_invoices',
        'gold_schemes',
        'customers',
        'users',
    ];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->softDeletes();
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->dropSoftDeletes();
            });
        }
    }
};
