<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * POS settlement adjustments must reference the record they consume
     * (old-gold purchase / advance custom order / gold scheme) so the
     * remaining balance can be derived from invoices server-side.
     */
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->foreignId('old_gold_purchase_id')->nullable()->after('old_gold_deduction')
                ->constrained('old_gold_purchases')->nullOnDelete();
            $table->foreignId('advance_custom_order_id')->nullable()->after('advance_adjusted')
                ->constrained('custom_orders')->nullOnDelete();
            $table->foreignId('gold_scheme_id')->nullable()->after('scheme_adjusted')
                ->constrained('gold_schemes')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('old_gold_purchase_id');
            $table->dropConstrainedForeignId('advance_custom_order_id');
            $table->dropConstrainedForeignId('gold_scheme_id');
        });
    }
};
