<?php

namespace App\Services\Analytics;

use Illuminate\Support\Facades\DB;

/**
 * Cheap fingerprint of a business's analytics data: row counts and the latest
 * change of every table the dashboard reads. Any insert, update or delete
 * (through Eloquent or the query builder, which both stamp updated_at)
 * changes it, so cached dashboards are never stale.
 */
class DataVersion
{
    private array $memo = [];

    public function for(string $businessid): string
    {
        if (isset($this->memo[$businessid])) {
            return $this->memo[$businessid];
        }
        $parts = [];
        foreach (['transactions', 'trans_detail', 'expenses', 'product', 'customer', 'dropdown'] as $table) {
            $row = DB::table($table)->where('businessid', $businessid)->selectRaw('COUNT(*) AS n, MAX(id) AS m, MAX(updated_at) AS u')->first();
            $parts[] = $table.':'.$row->n.':'.$row->m.':'.$row->u;
        }
        $parts[] = 'audit:'.DB::table('audit_logs')->where('businessid', $businessid)->max('id');
        $parts[] = 'subs:'.(\Illuminate\Support\Facades\Schema::hasTable('subscription_invoices')
            ? DB::table('subscription_invoices')->where('businessid', $businessid)->max('updated_at') : '');

        return $this->memo[$businessid] = md5(implode('|', $parts));
    }

    public function forget(): void
    {
        $this->memo = [];
    }
}
