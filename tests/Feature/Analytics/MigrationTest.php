<?php

use Illuminate\Support\Facades\Schema;

/*
 * Kept in its own file with no fixtures: MySQL/MariaDB DDL implicitly commits
 * the RefreshDatabase transaction, so this test must not create rows.
 */
test('the Phase 4 migration is additive and reversible', function () {
    $file = database_path('migrations/2026_12_20_000001_add_business_analytics_support.php');
    (require $file)->down();
    expect(Schema::hasColumn('transactions', 'payment_method'))->toBeFalse()->and(Schema::hasColumn('product', 'reorder_level'))->toBeFalse()
        ->and(Schema::hasColumns('transactions', ['amounttotal', 'amountpaid', 'payment', 'transdate']))->toBeTrue();
    (require $file)->up();
    (require $file)->up(); // idempotent
    expect(Schema::hasColumn('transactions', 'payment_method'))->toBeTrue()->and(Schema::hasIndex('trans_detail', 'm24_trans_detail_biz_type_date'))->toBeTrue();
});
