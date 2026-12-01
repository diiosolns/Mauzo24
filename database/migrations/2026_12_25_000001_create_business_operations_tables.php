<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 5 — business operations (additive only; no legacy table/column is
 * renamed or dropped, no legacy value is changed).
 *
 * New tables
 *   business_settings          per-business operational settings (tax, stock, approval rules)
 *   stock_locations            branches / stores (each business gets a default "Main store")
 *   stock_batches              batch / expiry tracking (optional per product)
 *   stock_movements            IMMUTABLE stock ledger (every quantity change, with cost and user)
 *   stock_counts(+_lines)      stock takes / inventory reconciliation
 *   transaction_payments       payments received / made against sales and purchase documents
 *   purchase_orders(+_lines)   purchase orders with partial deliveries
 *   goods_receipts(+_lines)    goods received notes (post stock + supplier invoice)
 *   income_entries             other income (not sales)
 *   recurring_expenses         templates posted on schedule (mauzo:post-recurring-expenses)
 *   attachments                receipt / document uploads (private disk)
 *   account_reconciliations    bank / cash / mobile-money reconciliation
 *   idempotency_keys           prevents duplicate financial postings (double submits)
 *   asset_events               asset depreciation / disposal history
 *
 * New nullable columns on legacy tables: see $columns below.
 *
 * Data: an "opening balance" stock movement is written for every product that
 * already holds stock, so the ledger always reconciles with product.qnty.
 */
return new class extends Migration
{
    private function utf8(Blueprint $t): void
    {
        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            $t->charset = 'utf8mb4';
            $t->collation = 'utf8mb4_general_ci';
        }
    }

    /** @return array<string, array<string, callable>> table => column => definition */
    private function columns(): array
    {
        return [
            'transactions' => [
                'discount' => fn (Blueprint $t) => $t->double('discount')->nullable(),
                'reference_transid' => fn (Blueprint $t) => $t->string('reference_transid', 50)->nullable(),   // return / exchange → original
                'external_ref' => fn (Blueprint $t) => $t->string('external_ref', 100)->nullable(),           // supplier invoice no.
                'source' => fn (Blueprint $t) => $t->string('source', 30)->nullable(),                         // pos, purchase_order, …
                'location_id' => fn (Blueprint $t) => $t->unsignedBigInteger('location_id')->nullable(),
                'approved_by' => fn (Blueprint $t) => $t->integer('approved_by')->nullable(),
                'approved_at' => fn (Blueprint $t) => $t->timestamp('approved_at')->nullable(),
                'cancelled_by' => fn (Blueprint $t) => $t->integer('cancelled_by')->nullable(),
                'cancelled_at' => fn (Blueprint $t) => $t->timestamp('cancelled_at')->nullable(),
                'cancel_reason' => fn (Blueprint $t) => $t->string('cancel_reason', 500)->nullable(),
            ],
            'trans_detail' => [
                'unit_price' => fn (Blueprint $t) => $t->double('unit_price')->nullable(),       // price before discount
                'discount_amount' => fn (Blueprint $t) => $t->double('discount_amount')->nullable(),
                'tax_amount' => fn (Blueprint $t) => $t->double('tax_amount')->nullable(),
                'returned_qty' => fn (Blueprint $t) => $t->double('returned_qty')->nullable(),   // on the original line
                'reference_line_id' => fn (Blueprint $t) => $t->unsignedBigInteger('reference_line_id')->nullable(),
            ],
            'product' => [
                'selling_price' => fn (Blueprint $t) => $t->double('selling_price')->nullable(),
                'unit' => fn (Blueprint $t) => $t->string('unit', 30)->nullable(),
                'variant_of' => fn (Blueprint $t) => $t->unsignedBigInteger('variant_of')->nullable(),
                'variant_label' => fn (Blueprint $t) => $t->string('variant_label', 100)->nullable(),
                'track_batches' => fn (Blueprint $t) => $t->boolean('track_batches')->nullable(),
                'tax_exempt' => fn (Blueprint $t) => $t->boolean('tax_exempt')->nullable(),
            ],
            'customer' => [
                'credit_limit' => fn (Blueprint $t) => $t->double('credit_limit')->nullable(),
                'discount_rate' => fn (Blueprint $t) => $t->double('discount_rate')->nullable(),
                'tin' => fn (Blueprint $t) => $t->string('tin', 50)->nullable(),
                'contact_person' => fn (Blueprint $t) => $t->string('contact_person', 150)->nullable(),
                'payment_terms_days' => fn (Blueprint $t) => $t->integer('payment_terms_days')->nullable(),
                'notes' => fn (Blueprint $t) => $t->text('notes')->nullable(),
            ],
            'expenses' => [
                'account_id' => fn (Blueprint $t) => $t->unsignedBigInteger('account_id')->nullable(),
                'recurring_expense_id' => fn (Blueprint $t) => $t->unsignedBigInteger('recurring_expense_id')->nullable(),
                'reversed_by' => fn (Blueprint $t) => $t->integer('reversed_by')->nullable(),
                'reversed_at' => fn (Blueprint $t) => $t->timestamp('reversed_at')->nullable(),
                'reversal_reason' => fn (Blueprint $t) => $t->string('reversal_reason', 500)->nullable(),
                'approved_by' => fn (Blueprint $t) => $t->integer('approved_by')->nullable(),
            ],
            'bank_info' => [
                'kind' => fn (Blueprint $t) => $t->string('kind', 20)->nullable(),                // cash | bank | mobile_money
                'opening_balance' => fn (Blueprint $t) => $t->double('opening_balance')->nullable(),
                'opening_date' => fn (Blueprint $t) => $t->date('opening_date')->nullable(),
            ],
            'bank_trans' => [
                'reference_type' => fn (Blueprint $t) => $t->string('reference_type', 40)->nullable(),
                'reference_id' => fn (Blueprint $t) => $t->string('reference_id', 50)->nullable(),
                'transfer_group' => fn (Blueprint $t) => $t->string('transfer_group', 40)->nullable(),
                'reconciliation_id' => fn (Blueprint $t) => $t->unsignedBigInteger('reconciliation_id')->nullable(),
                'balance_after' => fn (Blueprint $t) => $t->double('balance_after')->nullable(),
                'reversed_by' => fn (Blueprint $t) => $t->integer('reversed_by')->nullable(),
                'reversed_at' => fn (Blueprint $t) => $t->timestamp('reversed_at')->nullable(),
                'category' => fn (Blueprint $t) => $t->string('category', 60)->nullable(),
            ],
            'wakala_trans' => [
                'commission' => fn (Blueprint $t) => $t->double('commission')->nullable(),
                'reference' => fn (Blueprint $t) => $t->string('reference', 100)->nullable(),
                'reversed_by' => fn (Blueprint $t) => $t->integer('reversed_by')->nullable(),
                'reversed_at' => fn (Blueprint $t) => $t->timestamp('reversed_at')->nullable(),
            ],
            'asset' => [
                'category' => fn (Blueprint $t) => $t->string('category', 100)->nullable(),
                'serial_no' => fn (Blueprint $t) => $t->string('serial_no', 100)->nullable(),
                'location' => fn (Blueprint $t) => $t->string('location', 150)->nullable(),
                'useful_life_years' => fn (Blueprint $t) => $t->double('useful_life_years')->nullable(),
                'salvage_value' => fn (Blueprint $t) => $t->double('salvage_value')->nullable(),
                'disposed_at' => fn (Blueprint $t) => $t->date('disposed_at')->nullable(),
                'disposal_value' => fn (Blueprint $t) => $t->double('disposal_value')->nullable(),
                'disposal_reason' => fn (Blueprint $t) => $t->string('disposal_reason', 500)->nullable(),
            ],
            'production' => [
                'location_id' => fn (Blueprint $t) => $t->unsignedBigInteger('location_id')->nullable(),
                'unit_cost' => fn (Blueprint $t) => $t->double('unit_cost')->nullable(),
                'posted_at' => fn (Blueprint $t) => $t->timestamp('posted_at')->nullable(),
                'cancelled_at' => fn (Blueprint $t) => $t->timestamp('cancelled_at')->nullable(),
            ],
            'electricity_expense' => [
                'expense_id' => fn (Blueprint $t) => $t->unsignedBigInteger('expense_id')->nullable(),
                'token' => fn (Blueprint $t) => $t->string('token', 60)->nullable(),
                'purchased_at' => fn (Blueprint $t) => $t->date('purchased_at')->nullable(),
                'account_id' => fn (Blueprint $t) => $t->unsignedBigInteger('account_id')->nullable(),
            ],
        ];
    }

    public function up(): void
    {
        $this->withLegacyDateMode(function () {
            foreach ($this->columns() as $table => $cols) {
                if (! Schema::hasTable($table)) {
                    continue;
                }
                foreach ($cols as $name => $def) {
                    if (! Schema::hasColumn($table, $name)) {
                        Schema::table($table, fn (Blueprint $t) => $def($t));
                    }
                }
            }
            $this->indexes(true);
        });

        $this->createTables();
        $this->seedLocationsAndOpeningBalances();

        // New permissions (sales.approve, purchases.receive, income.*, …) and system-role updates.
        if (Schema::hasTable('permissions')) {
            app(\App\Services\Rbac\PermissionCatalog::class)->sync();
        }
    }

    public function down(): void
    {
        foreach (['asset_events', 'idempotency_keys', 'account_reconciliations', 'attachments', 'recurring_expenses', 'income_entries',
            'goods_receipt_lines', 'goods_receipts', 'purchase_order_lines', 'purchase_orders', 'transaction_payments',
            'stock_count_lines', 'stock_counts', 'stock_movements', 'stock_batches', 'stock_locations', 'business_settings'] as $t) {
            Schema::dropIfExists($t);
        }
        $this->withLegacyDateMode(function () {
            $this->indexes(false);
            foreach ($this->columns() as $table => $cols) {
                foreach (array_keys($cols) as $name) {
                    if (Schema::hasTable($table) && Schema::hasColumn($table, $name)) {
                        Schema::table($table, fn (Blueprint $t) => $t->dropColumn($name));
                    }
                }
            }
        });
    }

    private function indexes(bool $create): void
    {
        $defs = [
            'transactions' => ['m24_transactions_biz_reference' => ['businessid', 'reference_transid']],
            'bank_trans' => ['m24_bank_trans_biz_reference' => ['businessid', 'reference_type', 'reference_id']],
            'expenses' => ['m24_expenses_biz_recurring' => ['businessid', 'recurring_expense_id']],
        ];
        foreach ($defs as $table => $idx) {
            foreach ($idx as $name => $cols) {
                $exists = Schema::hasIndex($table, $name);
                if ($create && ! $exists) {
                    Schema::table($table, fn (Blueprint $t) => $t->index($cols, $name));
                } elseif (! $create && $exists) {
                    Schema::table($table, fn (Blueprint $t) => $t->dropIndex($name));
                }
            }
        }
    }

    private function createTables(): void
    {
        $create = function (string $name, callable $def) {
            if (! Schema::hasTable($name)) {
                Schema::create($name, function (Blueprint $t) use ($def) {
                    $this->utf8($t);
                    $def($t);
                });
            }
        };

        $create('business_settings', function (Blueprint $t) {
            $t->id();
            $t->string('businessid', 100);
            $t->string('key', 80);
            $t->text('value')->nullable();
            $t->integer('updated_by')->nullable();
            $t->timestamps();
            $t->unique(['businessid', 'key'], 'bs_business_key_unique');
        });

        $create('stock_locations', function (Blueprint $t) {
            $t->id();
            $t->string('businessid', 100);
            $t->string('name', 120);
            $t->string('code', 30)->nullable();
            $t->string('address', 255)->nullable();
            $t->boolean('is_default')->default(false);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->index(['businessid', 'is_active'], 'sl_business_idx');
        });

        $create('stock_batches', function (Blueprint $t) {
            $t->id();
            $t->string('businessid', 100);
            $t->unsignedBigInteger('product_id');
            $t->unsignedBigInteger('location_id')->nullable();
            $t->string('batch_no', 80);
            $t->date('expiry_date')->nullable();
            $t->double('qty_received')->default(0);
            $t->double('qty_remaining')->default(0);
            $t->double('unit_cost')->default(0);
            $t->timestamp('received_at')->nullable();
            $t->timestamps();
            $t->index(['businessid', 'product_id', 'expiry_date'], 'sb_product_expiry_idx');
        });

        // Immutable: rows are only ever inserted (App\Models\Inventory\StockMovement blocks update/delete).
        $create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->string('businessid', 100);
            $t->unsignedBigInteger('product_id');
            $t->unsignedBigInteger('location_id')->nullable();
            $t->unsignedBigInteger('batch_id')->nullable();
            $t->string('movement_type', 40);
            $t->double('quantity');              // signed: + in, − out
            $t->double('unit_cost')->default(0);
            $t->double('total_cost')->default(0); // signed, at cost
            $t->double('qty_after')->default(0);  // product total after this movement
            $t->double('value_after')->default(0);
            $t->string('reference_type', 40)->nullable();
            $t->string('reference_id', 50)->nullable();
            $t->string('note', 500)->nullable();
            $t->integer('user_id')->nullable();
            $t->timestamp('created_at')->nullable();
            $t->index(['businessid', 'product_id', 'id'], 'sm_product_idx');
            $t->index(['businessid', 'created_at'], 'sm_business_date_idx');
            $t->index(['businessid', 'reference_type', 'reference_id'], 'sm_reference_idx');
        });

        $create('stock_counts', function (Blueprint $t) {
            $t->id();
            $t->string('businessid', 100);
            $t->string('reference', 30);
            $t->unsignedBigInteger('location_id')->nullable();
            $t->string('status', 20)->default('draft'); // draft | posted | cancelled
            $t->string('notes', 500)->nullable();
            $t->integer('user_id')->nullable();
            $t->integer('posted_by')->nullable();
            $t->timestamp('posted_at')->nullable();
            $t->timestamps();
            $t->index(['businessid', 'status'], 'sc_business_idx');
        });
        $create('stock_count_lines', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('stock_count_id');
            $t->unsignedBigInteger('product_id');
            $t->double('system_qty')->default(0);
            $t->double('counted_qty')->nullable();
            $t->double('unit_cost')->default(0);
            $t->string('note', 255)->nullable();
            $t->timestamps();
            $t->unique(['stock_count_id', 'product_id'], 'scl_unique');
        });

        $create('transaction_payments', function (Blueprint $t) {
            $t->id();
            $t->string('businessid', 100);
            $t->string('receipt_no', 30);
            $t->string('transid', 50);                  // sale / purchase document
            $t->string('direction', 3);                 // in (from customer) | out (to supplier / refund)
            $t->string('method', 30);                   // cash, mobile_money, bank_transfer, card, cheque, credit_note
            $t->unsignedBigInteger('account_id')->nullable(); // bank_info id (cash / bank / mobile money account)
            $t->double('amount');
            $t->string('reference', 100)->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->string('status', 20)->default('active'); // active | reversed
            $t->unsignedBigInteger('reversal_of')->nullable();
            $t->integer('customer_id')->nullable();
            $t->string('notes', 500)->nullable();
            $t->integer('user_id')->nullable();
            $t->timestamps();
            $t->index(['businessid', 'transid'], 'tp_business_trans_idx');
            $t->index(['businessid', 'customer_id', 'paid_at'], 'tp_business_customer_idx');
        });

        $create('purchase_orders', function (Blueprint $t) {
            $t->id();
            $t->string('businessid', 100);
            $t->string('po_number', 30);
            $t->integer('supplier_id');
            $t->unsignedBigInteger('location_id')->nullable();
            $t->string('status', 30)->default('draft'); // draft | ordered | partially_received | received | cancelled
            $t->date('order_date');
            $t->date('expected_date')->nullable();
            $t->double('total')->default(0);
            $t->string('notes', 1000)->nullable();
            $t->integer('user_id')->nullable();
            $t->integer('approved_by')->nullable();
            $t->timestamp('ordered_at')->nullable();
            $t->timestamp('cancelled_at')->nullable();
            $t->timestamps();
            $t->unique(['businessid', 'po_number'], 'po_number_unique');
            $t->index(['businessid', 'supplier_id', 'status'], 'po_supplier_idx');
        });
        $create('purchase_order_lines', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('purchase_order_id');
            $t->unsignedBigInteger('product_id');
            $t->string('description', 200);
            $t->double('qty_ordered');
            $t->double('qty_received')->default(0);
            $t->double('unit_cost');
            $t->timestamps();
        });

        $create('goods_receipts', function (Blueprint $t) {
            $t->id();
            $t->string('businessid', 100);
            $t->string('grn_number', 30);
            $t->unsignedBigInteger('purchase_order_id')->nullable();
            $t->integer('supplier_id');
            $t->unsignedBigInteger('location_id')->nullable();
            $t->string('transid', 50)->nullable();       // supplier invoice (legacy purchase document)
            $t->string('supplier_invoice_no', 100)->nullable();
            $t->date('received_date');
            $t->double('total')->default(0);
            $t->string('notes', 1000)->nullable();
            $t->integer('user_id')->nullable();
            $t->timestamps();
            $t->unique(['businessid', 'grn_number'], 'grn_number_unique');
        });
        $create('goods_receipt_lines', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('goods_receipt_id');
            $t->unsignedBigInteger('purchase_order_line_id')->nullable();
            $t->unsignedBigInteger('product_id');
            $t->double('qty');
            $t->double('unit_cost');
            $t->string('batch_no', 80)->nullable();
            $t->date('expiry_date')->nullable();
            $t->timestamps();
        });

        $create('income_entries', function (Blueprint $t) {
            $t->id();
            $t->string('businessid', 100);
            $t->string('income_number', 30);
            $t->unsignedBigInteger('category_id')->nullable(); // dropdown (cat = Income)
            $t->string('description', 255);
            $t->double('amount');
            $t->unsignedBigInteger('account_id')->nullable();
            $t->integer('customer_id')->nullable();
            $t->date('received_date');
            $t->string('reference', 100)->nullable();
            $t->string('status', 20)->default('active'); // active | reversed
            $t->integer('user_id')->nullable();
            $t->integer('reversed_by')->nullable();
            $t->timestamp('reversed_at')->nullable();
            $t->string('reversal_reason', 500)->nullable();
            $t->timestamps();
            $t->index(['businessid', 'received_date'], 'ie_business_date_idx');
        });

        $create('recurring_expenses', function (Blueprint $t) {
            $t->id();
            $t->string('businessid', 100);
            $t->integer('category');                    // dropdown id (cat = Reason), as expenses.category
            $t->string('expensename', 100);
            $t->double('amount');
            $t->unsignedBigInteger('account_id')->nullable();
            $t->string('frequency', 20);                // weekly | monthly | quarterly | yearly
            $t->date('next_run_date');
            $t->date('end_date')->nullable();
            $t->boolean('is_active')->default(true);
            $t->string('remarks', 500)->nullable();
            $t->integer('user_id')->nullable();
            $t->timestamp('last_posted_at')->nullable();
            $t->timestamps();
            $t->index(['is_active', 'next_run_date'], 're_due_idx');
        });

        $create('attachments', function (Blueprint $t) {
            $t->id();
            $t->string('businessid', 100);
            $t->string('attachable_type', 40);          // expense | income | purchase | goods_receipt | asset
            $t->string('attachable_id', 50);
            $t->string('disk', 30)->default('local');
            $t->string('path', 255);
            $t->string('original_name', 255);
            $t->string('mime', 100)->nullable();
            $t->unsignedInteger('size')->default(0);
            $t->integer('user_id')->nullable();
            $t->timestamps();
            $t->index(['businessid', 'attachable_type', 'attachable_id'], 'att_owner_idx');
        });

        $create('account_reconciliations', function (Blueprint $t) {
            $t->id();
            $t->string('businessid', 100);
            $t->unsignedBigInteger('account_id');
            $t->date('statement_date');
            $t->double('statement_balance');
            $t->double('book_balance');
            $t->double('difference');
            $t->string('status', 20)->default('completed');
            $t->string('notes', 500)->nullable();
            $t->integer('user_id')->nullable();
            $t->timestamps();
            $t->index(['businessid', 'account_id'], 'ar_account_idx');
        });

        $create('idempotency_keys', function (Blueprint $t) {
            $t->id();
            $t->string('businessid', 100);
            $t->string('key', 64);
            $t->string('scope', 40);
            $t->string('result', 100)->nullable();
            $t->integer('user_id')->nullable();
            $t->timestamp('created_at')->nullable();
            $t->unique(['businessid', 'key'], 'idem_unique');
        });

        $create('asset_events', function (Blueprint $t) {
            $t->id();
            $t->string('businessid', 100);
            $t->unsignedBigInteger('asset_id');
            $t->string('event', 30);                    // revalued | depreciated | disposed | repaired
            $t->double('amount')->nullable();
            $t->double('value_before')->nullable();
            $t->double('value_after')->nullable();
            $t->string('note', 500)->nullable();
            $t->integer('user_id')->nullable();
            $t->timestamp('created_at')->nullable();
            $t->index(['businessid', 'asset_id'], 'ae_asset_idx');
        });
    }

    /** Default location per business + opening-balance movements so the ledger equals current stock. */
    private function seedLocationsAndOpeningBalances(): void
    {
        $now = now();
        foreach (DB::table('business')->pluck('businessid')->unique() as $bid) {
            if (! DB::table('stock_locations')->where('businessid', $bid)->exists()) {
                DB::table('stock_locations')->insert(['businessid' => $bid, 'name' => 'Main store', 'code' => 'MAIN',
                    'is_default' => true, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
        $locations = DB::table('stock_locations')->where('is_default', true)->pluck('id', 'businessid');

        DB::table('product')->where('qnty', '!=', 0)->orderBy('id')
            ->select('id', 'businessid', 'qnty', 'totalprice')
            ->chunk(500, function ($products) use ($locations, $now) {
                $rows = [];
                foreach ($products as $p) {
                    $has = DB::table('stock_movements')->where('businessid', $p->businessid)->where('product_id', $p->id)->exists();
                    if ($has) {
                        continue;
                    }
                    $qty = (float) $p->qnty;
                    $value = (float) $p->totalprice;
                    $rows[] = ['businessid' => $p->businessid, 'product_id' => $p->id, 'location_id' => $locations[$p->businessid] ?? null,
                        'movement_type' => 'opening', 'quantity' => $qty, 'unit_cost' => $qty != 0.0 ? round($value / $qty, 4) : 0,
                        'total_cost' => $value, 'qty_after' => $qty, 'value_after' => $value, 'reference_type' => 'opening',
                        'note' => 'Opening balance (stock held before the stock ledger was introduced)', 'created_at' => $now];
                }
                if ($rows) {
                    DB::table('stock_movements')->insert($rows);
                }
            });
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
