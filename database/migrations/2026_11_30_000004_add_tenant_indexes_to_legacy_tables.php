<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Additive, non-unique indexes for tenant-scoped queries.
 *
 * Production has primary keys only, so every screen (`WHERE businessid = ?`
 * plus a date filter) is a full table scan. Index names are prefixed `m24_`
 * so that down() removes only indexes created here. No column definition is
 * changed and no UNIQUE / FOREIGN KEY constraint is added (those require data
 * clean-up and approval; see docs/APPROVALS_REQUIRED.md).
 *
 * MariaDB/InnoDB builds secondary indexes online (ALGORITHM=INPLACE, LOCK=NONE),
 * but run this outside peak hours on large tables.
 *
 * `expenses.created_at` has the legacy default '0000-00-00 00:00:00'. Laravel's
 * strict session sql_mode (NO_ZERO_DATE) rejects ANY ALTER on such a table, so
 * the zero-date checks are relaxed for this session only and then restored.
 */
return new class extends Migration
{
    /** @var array<string, array<string, array<int, string>>> */
    private array $indexes = [
        'transactions' => [
            'm24_transactions_biz_type_date' => ['businessid', 'type', 'transdate'],
            'm24_transactions_transid' => ['transid'],
            'm24_transactions_customer' => ['customerid'],
        ],
        'trans_detail' => [
            'm24_trans_detail_biz_transid' => ['businessid', 'transid'],
            'm24_trans_detail_transid' => ['transid'],
            'm24_trans_detail_item' => ['itemid'],
        ],
        'product' => ['m24_product_biz_status' => ['businessid', 'status']],
        'expenses' => ['m24_expenses_biz_expdate' => ['businessid', 'expdate']],
        'customer' => ['m24_customer_biz_type' => ['businessid', 'type']],
        'dropdown' => ['m24_dropdown_biz_cat' => ['businessid', 'cat']],
        'bank_info' => ['m24_bank_info_biz' => ['businessid']],
        'bank_trans' => [
            'm24_bank_trans_biz_created' => ['businessid', 'created_at'],
            'm24_bank_trans_acc' => ['accid'],
        ],
        'wakala_info' => ['m24_wakala_info_biz' => ['businessid']],
        'wakala_trans' => [
            'm24_wakala_trans_biz_created' => ['businessid', 'created_at'],
            'm24_wakala_trans_agent' => ['agentid'],
        ],
        'asset' => ['m24_asset_biz' => ['businessid']],
        'access_rights' => ['m24_access_rights_biz_user' => ['businessid', 'userid']],
        'business' => [
            'm24_business_businessid' => ['businessid'],
            'm24_business_owner' => ['userid'],
        ],
        'users' => [
            'm24_users_businessid' => ['businessid'],
            'm24_users_phone' => ['phone'],
        ],
        'item_family' => ['m24_item_family_biz_cat' => ['businessid', 'cat']],
        'electricity' => ['m24_electricity_biz' => ['businessid']],
        'electricity_expense' => ['m24_electricity_expense_biz' => ['businessid']],
        'payment' => ['m24_payment_biz' => ['businessid']],
        'production' => ['m24_production_biz' => ['businessid']],
        'prod_detail' => ['m24_prod_detail_biz' => ['businessid']],
        'ratios' => ['m24_ratios_biz' => ['businessid']],
        'inventory' => ['m24_inventory_biz' => ['businessid']],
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
        foreach ($this->indexes as $table => $indexes) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            foreach ($indexes as $name => $columns) {
                if (Schema::hasIndex($table, $name)) {
                    continue;
                }
                Schema::table($table, fn (Blueprint $t) => $t->index($columns, $name));
            }
        }
    }

    private function revert(): void
    {
        foreach ($this->indexes as $table => $indexes) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            foreach (array_keys($indexes) as $name) {
                if (Schema::hasIndex($table, $name)) {
                    Schema::table($table, fn (Blueprint $t) => $t->dropIndex($name));
                }
            }
        }
    }

    private function withLegacyDateMode(callable $callback): void
    {
        if (! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            $callback();

            return;
        }

        $original = DB::selectOne('SELECT @@SESSION.sql_mode AS m')->m;
        $relaxed = implode(',', array_diff(explode(',', (string) $original), ['NO_ZERO_DATE', 'NO_ZERO_IN_DATE']));
        DB::statement('SET SESSION sql_mode = ?', [$relaxed]);

        try {
            $callback();
        } finally {
            DB::statement('SET SESSION sql_mode = ?', [$original]);
        }
    }
};
