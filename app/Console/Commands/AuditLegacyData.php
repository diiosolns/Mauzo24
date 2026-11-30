<?php

namespace App\Console\Commands;

use App\Support\Legacy\LegacyDate;
use App\Support\Legacy\LegacyMoney;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * READ-ONLY data compatibility report. Run before approving any constraint,
 * type change or clean-up:   php artisan mauzo:audit-data
 */
class AuditLegacyData extends Command
{
    protected $signature = 'mauzo:audit-data {--json : Output machine-readable JSON}';

    protected $description = 'Read-only report of legacy data-quality issues (orphans, cross-tenant references, string money/dates, vocabularies)';

    public function handle(): int
    {
        $report = [];

        $count = fn (string $sql, array $b = []) => (int) (DB::selectOne($sql, $b)->c ?? 0);

        $report['duplicate_businessids'] = DB::select(
            'SELECT businessid, COUNT(*) AS n FROM business GROUP BY businessid HAVING COUNT(*) > 1'
        );
        $report['users_pointing_to_missing_business'] = $count(
            'SELECT COUNT(*) AS c FROM users u LEFT JOIN business b ON b.businessid = u.businessid WHERE b.id IS NULL'
        );
        $report['trans_detail_without_transaction'] = $count(
            'SELECT COUNT(*) AS c FROM trans_detail d LEFT JOIN transactions t ON t.transid = d.transid AND t.businessid = d.businessid
             WHERE t.id IS NULL AND d.transid <> ?', ['00000000']
        );
        $report['scan_cart_rows_transid_00000000'] = $count("SELECT COUNT(*) AS c FROM trans_detail WHERE transid = '00000000'");
        $report['duplicate_transids'] = $count(
            'SELECT COUNT(*) AS c FROM (SELECT transid FROM transactions GROUP BY transid HAVING COUNT(*) > 1) x'
        );
        $report['cross_tenant_product_lines'] = $count(
            "SELECT COUNT(*) AS c FROM trans_detail d JOIN product p ON p.id = d.itemid
             WHERE d.type IN ('Sale','Purchase') AND p.businessid <> d.businessid"
        );
        $report['cross_tenant_customers_on_transactions'] = $count(
            'SELECT COUNT(*) AS c FROM transactions t JOIN customer c ON c.id = t.customerid WHERE c.businessid <> t.businessid'
        );
        $report['bank_trans_cross_tenant_account'] = $count(
            'SELECT COUNT(*) AS c FROM bank_trans t JOIN bank_info a ON a.id = t.accid WHERE a.businessid <> t.businessid'
        );
        $report['wakala_trans_cross_tenant_agent'] = $count(
            'SELECT COUNT(*) AS c FROM wakala_trans t JOIN wakala_info a ON a.id = t.agentid WHERE a.businessid <> t.businessid'
        );

        $report['vocab'] = [
            'transactions.type' => DB::table('transactions')->select('type', DB::raw('COUNT(*) AS n'))->groupBy('type')->pluck('n', 'type'),
            'trans_detail.type' => DB::table('trans_detail')->select('type', DB::raw('COUNT(*) AS n'))->groupBy('type')->pluck('n', 'type'),
            'transactions.status' => DB::table('transactions')->select('status', DB::raw('COUNT(*) AS n'))->groupBy('status')->pluck('n', 'status'),
            'expenses.status' => DB::table('expenses')->select('status', DB::raw('COUNT(*) AS n'))->groupBy('status')->pluck('n', 'status'),
            'product.status' => DB::table('product')->select('status', DB::raw('COUNT(*) AS n'))->groupBy('status')->pluck('n', 'status'),
            'users.role' => DB::table('users')->select('role', DB::raw('COUNT(*) AS n'))->groupBy('role')->pluck('n', 'role'),
            'approval (transactions)' => DB::table('transactions')->select('approval', DB::raw('COUNT(*) AS n'))->groupBy('approval')->pluck('n', 'approval'),
        ];

        $bad = ['money' => [], 'dates' => []];
        foreach ([['asset', 'buying_price'], ['asset', 'current_value'], ['electricity_expense', 'amount']] as [$t, $c]) {
            $n = 0;
            foreach (DB::table($t)->select($c)->cursor() as $row) {
                $n += LegacyMoney::isClean($row->{$c}) ? 0 : 1;
            }
            $bad['money']["{$t}.{$c}"] = $n;
        }
        foreach ([['asset', 'acquired_date'], ['bank_trans', 'transdate'], ['wakala_trans', 'transdate'], ['business', 'expdate'], ['users', 'expdate']] as [$t, $c]) {
            $n = 0;
            foreach (DB::table($t)->select($c)->cursor() as $row) {
                $n += LegacyDate::parse($row->{$c}) === null ? 1 : 0;
            }
            $bad['dates']["{$t}.{$c}"] = $n;
        }
        $report['unparseable_values'] = $bad;

        if (Schema::hasTable('business_user')) {
            $report['users_without_membership'] = $count(
                'SELECT COUNT(*) AS c FROM users u WHERE NOT EXISTS (SELECT 1 FROM business_user m WHERE m.user_id = u.id)'
            );
        }

        if ($this->option('json')) {
            $this->line(json_encode($report, JSON_PRETTY_PRINT));

            return self::SUCCESS;
        }

        foreach ($report as $key => $value) {
            $this->line(str_pad($key, 45).' '.(is_scalar($value) ? $value : json_encode($value)));
        }

        return self::SUCCESS;
    }
}
