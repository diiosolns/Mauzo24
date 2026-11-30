<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 4 — business analytics (additive only).
 *
 *  transactions.payment_method  how a sale/purchase was paid (NULL = not recorded, legacy rows)
 *  product.reorder_level        per-product low-stock level (NULL = config analytics.low_stock_threshold)
 *  indexes                      for the dashboard's aggregate queries on large histories
 *
 * Legacy tables (e.g. expenses.created_at DEFAULT '0000-00-00 00:00:00') are
 * rejected by any ALTER under the strict NO_ZERO_DATE session mode, so zero-date
 * checks are relaxed for this session only (same approach as the Phase 1 index migration).
 */
return new class extends Migration
{
    private array $indexes = [
        'trans_detail' => ['m24_trans_detail_biz_type_date' => ['businessid', 'type', 'transdate']],
        'transactions' => ['m24_transactions_biz_customer' => ['businessid', 'customerid'], 'm24_transactions_biz_due' => ['businessid', 'type', 'duedate']],
        'product' => ['m24_product_biz_type' => ['businessid', 'type']],
        'expenses' => ['m24_expenses_biz_category' => ['businessid', 'category']],
        'audit_logs' => ['m24_audit_logs_biz_created' => ['businessid', 'created_at']],
    ];

    public function up(): void
    {
        $this->withLegacyDateMode(fn () => $this->apply());
    }

    public function down(): void
    {
        $this->withLegacyDateMode(fn () => $this->revert());
    }

    private function apply(): void
    {
        if (! Schema::hasColumn('transactions', 'payment_method')) {
            Schema::table('transactions', fn (Blueprint $t) => $t->string('payment_method', 30)->nullable());
        }
        if (! Schema::hasColumn('product', 'reorder_level')) {
            Schema::table('product', fn (Blueprint $t) => $t->double('reorder_level')->nullable());
        }

        foreach ($this->indexes as $table => $defs) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            foreach ($defs as $name => $columns) {
                if (! Schema::hasIndex($table, $name)) {
                    Schema::table($table, fn (Blueprint $t) => $t->index($columns, $name));
                }
            }
        }
    }

    private function revert(): void
    {
        foreach ($this->indexes as $table => $defs) {
            foreach (array_keys($defs) as $name) {
                if (Schema::hasTable($table) && Schema::hasIndex($table, $name)) {
                    Schema::table($table, fn (Blueprint $t) => $t->dropIndex($name));
                }
            }
        }
        if (Schema::hasColumn('product', 'reorder_level')) {
            Schema::table('product', fn (Blueprint $t) => $t->dropColumn('reorder_level'));
        }
        if (Schema::hasColumn('transactions', 'payment_method')) {
            Schema::table('transactions', fn (Blueprint $t) => $t->dropColumn('payment_method'));
        }
    }

    private function withLegacyDateMode(callable $callback): void
    {
        if (! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            $callback();

            return;
        }
        $original = DB::selectOne('SELECT @@SESSION.sql_mode AS m')->m;
        DB::statement('SET SESSION sql_mode = ?', [implode(',', array_diff(explode(',', (string) $original), ['NO_ZERO_DATE', 'NO_ZERO_IN_DATE']))]);
        try {
            $callback();
        } finally {
            DB::statement('SET SESSION sql_mode = ?', [$original]);
        }
    }
};
