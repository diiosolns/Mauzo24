<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Legacy Mauzo24 baseline schema.
 *
 * Mirrors the production reference dump (nizyxhmy_mauzo24, MariaDB 11.4)
 * column-for-column so that fresh development / CI / test databases have the
 * same structure as production.
 *
 * SAFETY:
 *  - Every table is created ONLY if it does not already exist. Against the
 *    production database this migration is therefore a no-op.
 *  - down() intentionally does nothing. Rolling back must never drop a legacy
 *    business table. (See docs/DATABASE_COMPATIBILITY.md.)
 *  - Column names, types, defaults and charsets are copied from the dump and
 *    must NOT be "fixed" here (typos such as `upcreated_atd_at` are real).
 */
return new class extends Migration
{
    private function isMysqlFamily(): bool
    {
        return in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true);
    }

    private function make(string $table, string $charset, callable $definition): void
    {
        if (Schema::hasTable($table)) {
            return;
        }

        Schema::create($table, function (Blueprint $t) use ($charset, $definition) {
            if ($this->isMysqlFamily()) {
                $t->engine = 'InnoDB';
                if ($charset === 'latin1') {
                    $t->charset = 'latin1';
                    $t->collation = 'latin1_swedish_ci';
                } elseif ($charset === 'unicode') {
                    $t->charset = 'utf8mb4';
                    $t->collation = 'utf8mb4_unicode_ci';
                } else {
                    $t->charset = 'utf8mb4';
                    $t->collation = 'utf8mb4_general_ci';
                }
            }
            $definition($t);
        });
    }

    public function up(): void
    {
        $this->make('access_rights', 'general', function (Blueprint $t) {
            $t->integer('id', true); // signed int(11) AUTO_INCREMENT, as in production
            $t->string('businessid', 100);
            $t->integer('userid');
            foreach (['store', 'production', 'sales', 'expenses', 'banking', 'assets', 'settings', 'dashboard'] as $c) {
                $t->integer($c)->comment('0 = No Access, 1 = View Only, 2 = View & Add, 3 = Full Access');
            }
            $t->integer('wakala')->default(3);
            $t->integer('income');
            $t->timestamp('created_at')->nullable();
            $t->timestamp('updated_at')->nullable();
        });

        $this->make('asset', 'general', function (Blueprint $t) {
            $t->integer('id', true); // signed int(11) AUTO_INCREMENT, as in production
            $t->string('businessid', 100);
            $t->integer('userid');
            $t->string('name', 200);
            $t->string('buying_price', 100);
            $t->string('current_value', 100);
            $t->string('acquired_date', 30);
            $t->string('condition', 20);
            $t->string('working_status', 20);
            $t->string('need_repair', 20);
            $t->integer('qnty');
            $t->text('remarks')->nullable();
            $t->string('status', 50)->default('Active');
            $t->timestamp('created_at')->nullable();
            $t->timestamp('updated_at')->nullable();
        });

        $this->make('bank_info', 'general', function (Blueprint $t) {
            $t->integer('id', true); // signed int(11) AUTO_INCREMENT, as in production
            $t->string('businessid', 100);
            $t->integer('userid');
            $t->string('bank', 100);
            $t->string('accno', 100);
            $t->string('accname', 200);
            $t->float('balance', 23)->default(0); // single-precision FLOAT, as in production
            $t->string('acctype', 100);
            $t->text('remarks')->nullable();
            $t->string('status', 100);
            $t->timestamp('created_at')->nullable();
            $t->timestamp('updated_at')->nullable();
        });

        $this->make('bank_trans', 'general', function (Blueprint $t) {
            $t->integer('id', true); // signed int(11) AUTO_INCREMENT, as in production
            $t->string('businessid', 100);
            $t->integer('userid');
            $t->integer('accid');
            $t->double('amount');
            $t->string('type', 100);
            $t->text('remarks')->nullable();
            $t->string('status', 20)->default('Active');
            $t->string('transdate', 30);
            $t->timestamp('created_at')->nullable();
            $t->timestamp('updated_at')->nullable();
        });

        $this->make('business', 'general', function (Blueprint $t) {
            $t->integer('id', true); // signed int(11) AUTO_INCREMENT, as in production
            $t->string('businessid', 100)->comment('MB = Mauzo Business');
            $t->integer('userid');
            $t->string('name', 200);
            $t->string('country', 100);
            $t->string('city', 100);
            $t->string('street', 100);
            $t->text('website');
            $t->string('currency', 5);
            $t->integer('type');
            $t->string('phone', 20);
            $t->string('email', 200);
            $t->string('img', 200);
            $t->string('status', 20);
            // Production: varchar(30) NOT NULL DEFAULT current_timestamp() (MariaDB only).
            if (DB::connection()->getDriverName() === 'mariadb' || $this->isMariaDb()) {
                $t->string('expdate', 30)->default(DB::raw('current_timestamp()'));
            } else {
                $t->string('expdate', 30)->default('');
            }
            $t->timestamp('created_at')->nullable();
            $t->timestamp('updated_at')->nullable();
        });

        $this->make('business_cat', 'general', function (Blueprint $t) {
            $t->integer('id', true); // signed int(11) AUTO_INCREMENT, as in production
            $t->integer('typeid');
            $t->string('category', 200);
            $t->string('sub_category', 200);
            $t->text('remarks');
            $t->string('status', 30)->default('Active');
        });

        $this->make('business_type', 'general', function (Blueprint $t) {
            $t->integer('id', true); // signed int(11) AUTO_INCREMENT, as in production
            $t->string('type', 200);
            $t->text('remarks');
            $t->string('status', 30)->default('Active');
        });

        $this->make('cache', 'unicode', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->mediumText('value');
            $t->integer('expiration');
        });

        $this->make('cache_locks', 'unicode', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->string('owner');
            $t->integer('expiration');
        });

        $this->make('country', 'general', function (Blueprint $t) {
            $t->integer('id', true); // signed int(11) AUTO_INCREMENT, as in production
            $t->string('name', 200);
            $t->string('code', 20);
            $t->string('currency', 20);
        });

        $this->make('customer', 'general', function (Blueprint $t) {
            $t->integer('id', true); // signed int(11) AUTO_INCREMENT, as in production
            $t->string('businessid', 100);
            $t->integer('userid');
            $t->string('name', 200);
            $t->string('phone', 20)->nullable();
            $t->string('email', 200)->nullable();
            $t->string('type', 20);
            $t->string('location', 200)->nullable();
            $t->string('status', 30);
            $t->timestamp('created_at')->nullable();
            $t->timestamp('updated_at')->nullable();
        });

        $this->make('doc', 'general', function (Blueprint $t) {
            $t->integer('id', true); // signed int(11) AUTO_INCREMENT, as in production
            $t->string('title', 200);
            $t->text('summary');
            $t->text('description');
            $t->string('file', 200);
            $t->string('type', 20);
            $t->timestamp('created_at')->nullable();
            $t->timestamp('updated_at')->nullable();
        });

        $this->make('dropdown', 'general', function (Blueprint $t) {
            $t->integer('id', true); // signed int(11) AUTO_INCREMENT, as in production
            $t->string('businessid', 100);
            $t->integer('userid');
            $t->string('keyword', 200);
            $t->double('rate')->default(100);
            $t->string('cat', 200)->comment('Reason, Source');
            $t->text('remarks')->nullable();
            $t->timestamp('created_at')->nullable();
            $t->timestamp('updated_at')->nullable();
        });

        $this->make('electricity', 'general', function (Blueprint $t) {
            $t->integer('id', true); // signed int(11) AUTO_INCREMENT, as in production
            $t->string('businessid', 100);
            $t->integer('userid');
            $t->string('meter_no', 100);
            $t->string('meter_name', 200);
            $t->string('type', 100);
            $t->string('phase', 100);
            $t->string('accumulative_units', 100);
            $t->text('remarks');
            $t->string('status', 30)->default('Active');
            $t->timestamp('created_at')->nullable();
            $t->timestamp('updated_at')->nullable();
        });

        $this->make('electricity_expense', 'general', function (Blueprint $t) {
            $t->integer('id', true); // signed int(11) AUTO_INCREMENT, as in production
            $t->string('businessid', 100);
            $t->integer('userid');
            $t->integer('electricityid');
            $t->string('meter_no', 100);
            $t->string('amount', 100);
            $t->string('unit', 100);
            $t->string('accumulative_units', 100)->default('0');
            $t->text('remarks');
            $t->string('status', 20)->default('Active');
            $t->timestamp('created_at')->nullable();
            $t->timestamp('updated_at')->nullable();
        });

        $this->make('expenses', 'latin1', function (Blueprint $t) {
            $t->integer('id', true); // signed int(11) AUTO_INCREMENT, as in production
            $t->string('businessid', 100);
            $t->integer('category');
            $t->string('orderno', 20);
            $t->integer('userid');
            $t->integer('itemid');
            $t->string('expensename', 100);
            $t->double('qnty')->default(0);
            $t->string('unit', 20);
            $t->double('amount')->default(0);
            $t->text('remarks')->nullable();
            $t->string('approval', 20)->default('Pending');
            $t->timestamp('expdate')->nullable();
            // Production default is '0000-00-00 00:00:00', which strict SQL modes reject
            // on fresh databases; CURRENT_TIMESTAMP is used for fresh builds only.
            $t->timestamp('created_at')->useCurrent();
            $t->timestamp('updated_at')->nullable();
            $t->string('status', 20)->default('Open');
        });

        $this->make('failed_jobs', 'unicode', function (Blueprint $t) {
            $t->id();
            $t->string('uuid')->unique('failed_jobs_uuid_unique');
            $t->text('connection');
            $t->text('queue');
            $t->longText('payload');
            $t->longText('exception');
            $t->timestamp('failed_at')->useCurrent();
        });

        $this->make('inventory', 'latin1', function (Blueprint $t) {
            $t->integer('id', true); // signed int(11) AUTO_INCREMENT, as in production
            $t->string('businessid', 100)->default('SPS0001');
            $t->string('name', 100);
            $t->string('type', 20)->default('General');
            $t->double('qnty')->default(0);
            $t->string('unit', 20);
            $t->double('unitcost')->default(0);
            $t->double('totalcost')->default(0);
            $t->text('remarks');
            $t->integer('userid');
            $t->string('approval', 20)->default('Pending');
            $t->string('status', 20)->default('Open');
            $t->timestamp('created_at')->nullable();
            $t->timestamp('updated_at')->nullable();
        });

        $this->make('item_family', 'general', function (Blueprint $t) {
            $t->integer('id', true); // signed int(11) AUTO_INCREMENT, as in production
            $t->string('businessid', 100);
            $t->integer('userid');
            $t->string('type', 200);
            $t->string('cat', 200)->comment('Product/ Material');
            $t->timestamp('created_at')->nullable();
            $t->timestamp('updated_at')->nullable();
        });

        $this->make('jobs', 'unicode', function (Blueprint $t) {
            $t->id();
            $t->string('queue')->index('jobs_queue_index');
            $t->longText('payload');
            $t->unsignedTinyInteger('attempts');
            $t->unsignedInteger('reserved_at')->nullable();
            $t->unsignedInteger('available_at');
            $t->unsignedInteger('created_at');
        });

        $this->make('job_batches', 'unicode', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->string('name');
            $t->integer('total_jobs');
            $t->integer('pending_jobs');
            $t->integer('failed_jobs');
            $t->longText('failed_job_ids');
            $t->mediumText('options')->nullable();
            $t->integer('cancelled_at')->nullable();
            $t->integer('created_at');
            $t->integer('finished_at')->nullable();
        });

        $this->make('password_reset_tokens', 'unicode', function (Blueprint $t) {
            $t->string('email')->primary();
            $t->string('token');
            $t->timestamp('created_at')->nullable();
        });

        $this->make('payment', 'general', function (Blueprint $t) {
            $t->integer('id', true); // signed int(11) AUTO_INCREMENT, as in production
            $t->string('businessid', 100);
            $t->integer('userid');
            $t->string('transid', 100);
            $t->string('paycreated_at', 30);
            $t->double('amount');
            $t->text('remarks');
            $t->string('type', 50);
            $t->string('category', 50);
            $t->string('status', 20)->default('Active');
            $t->timestamp('created_at')->nullable();
            $t->timestamp('updated_at')->nullable();
        });

        $this->make('product', 'latin1', function (Blueprint $t) {
            $t->integer('id', true); // signed int(11) AUTO_INCREMENT, as in production
            $t->string('barcode', 100)->unique('barcode');
            $t->string('businessid', 100)->default('SPS0001');
            $t->string('name', 100);
            $t->string('type', 20)->default('General');
            $t->string('cat', 20)->nullable()->default('Item');
            $t->double('qnty')->default(0);
            $t->double('unitprice')->default(0);
            $t->double('totalprice')->default(0);
            $t->text('remarks')->nullable();
            $t->integer('userid');
            $t->string('approval', 20)->default('Pending');
            $t->string('status', 20)->default('Open');
            $t->timestamp('created_at')->nullable();
            $t->timestamp('updated_at')->nullable();
        });

        $this->make('production', 'latin1', function (Blueprint $t) {
            $t->integer('id', true); // signed int(11) AUTO_INCREMENT, as in production
            $t->string('businessid', 200)->default('SPS0001');
            $t->string('productionid', 20);
            $t->integer('productid');
            $t->integer('userid');
            $t->double('qnty')->default(0);
            $t->double('totalprice')->default(0);
            $t->text('remarks')->nullable();
            $t->string('approval', 20)->default('Pending');
            $t->string('status', 20)->default('Open');
            $t->string('productioncreated_at', 30);
            $t->timestamp('created_at')->nullable();
            $t->timestamp('updated_at')->nullable();
        });

        $this->make('prod_detail', 'general', function (Blueprint $t) {
            $t->integer('id', true); // signed int(11) AUTO_INCREMENT, as in production
            $t->string('businessid', 100);
            $t->integer('userid');
            $t->string('productionid', 100);
            $t->integer('materialid');
            $t->string('name', 200);
            $t->double('qnty');
            $t->double('unit_cost');
            $t->double('total_cost');
            $t->integer('ratioid');
            $t->string('status', 20)->default('Active');
            $t->timestamp('created_at')->nullable();
            $t->timestamp('updated_at')->nullable();
        });

        $this->make('ratios', 'general', function (Blueprint $t) {
            $t->integer('id', true); // signed int(11) AUTO_INCREMENT, as in production
            $t->string('businessid', 100);
            $t->integer('userid');
            $t->string('name', 200);
            $t->integer('item1_id');
            $t->integer('item2_id');
            $t->double('item1_value');
            $t->double('item2_value');
            $t->string('ratio', 100)->default('0:0');
            $t->text('remark');
            $t->string('tbl', 100);
            $t->string('status', 20)->default('Active');
            $t->integer('type')->default(1);
            $t->timestamp('created_at')->nullable();
            $t->timestamp('updated_at')->nullable();
        });

        $this->make('record_id', 'general', function (Blueprint $t) {
            $t->integer('id')->primary();
            $t->string('tb', 200);
            $t->string('col', 200);
            $t->integer('val')->default(0);
        });

        $this->make('sessions', 'unicode', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->unsignedBigInteger('user_id')->nullable()->index('sessions_user_id_index');
            $t->string('ip_address', 45)->nullable();
            $t->text('user_agent')->nullable();
            $t->longText('payload');
            $t->integer('last_activity')->index('sessions_last_activity_index');
        });

        $this->make('subscription_payment', 'general', function (Blueprint $t) {
            $t->integer('id', true); // signed int(11) AUTO_INCREMENT, as in production
            $t->integer('userid');
            $t->string('invoiceno', 50);
            $t->string('controlno', 50);
            $t->string('payno', 50)->default('92222396');
            $t->integer('amount');
            $t->integer('period');
            $t->string('paymethod', 50);
            $t->string('paid', 20)->default('No');
            $t->string('receipt', 20)->default('Pending');
            $t->string('status', 20)->default('Pending');
            $t->string('expcreated_at', 30);
            $t->timestamp('created_at')->nullable();
            $t->timestamp('updated_at')->nullable();
        });

        $this->make('sysconfig', 'latin1', function (Blueprint $t) {
            $t->integer('id', true); // signed int(11) AUTO_INCREMENT, as in production
            $t->string('version', 10);
            $t->string('pkey', 40);
            $t->integer('excreated_at');
            $t->string('registered', 20)->default('NO');
            $t->timestamp('updated_at')->nullable();
        });

        $this->make('transactions', 'latin1', function (Blueprint $t) {
            $t->integer('id', true); // signed int(11) AUTO_INCREMENT, as in production
            $t->string('businessid', 100);
            $t->string('transid', 50);
            $t->string('transname', 100);
            $t->double('qnty')->default(0);
            $t->string('unit', 20);
            $t->double('amounttotal')->default(0);
            $t->double('amountpaid')->default(0);
            $t->double('tax')->default(0);
            $t->integer('itemid');
            $t->integer('productid');
            $t->integer('userid');
            $t->integer('customerid')->nullable()->default(0);
            $t->string('type', 20)->default('Income');
            $t->string('category', 20);
            $t->string('payment', 20)->default('Pending');
            $t->string('approval', 20)->default('Pending');
            $t->string('delivery', 100)->default('Done');
            $t->text('remarks')->nullable();
            $t->string('status', 10)->default('Open');
            $t->timestamp('transdate')->nullable();
            $t->timestamp('duedate')->nullable();
            $t->timestamp('created_at')->nullable();
            $t->timestamp('updated_at')->nullable();
        });

        $this->make('trans_detail', 'general', function (Blueprint $t) {
            $t->integer('id', true); // signed int(11) AUTO_INCREMENT, as in production
            $t->string('businessid', 100);
            $t->integer('userid');
            $t->string('transid', 100);
            $t->integer('itemid');
            $t->string('name', 200);
            $t->double('qnty');
            $t->double('unit_cost');
            $t->double('total_amount');
            $t->decimal('material_cost', 10, 0);
            $t->decimal('profit_bex', 10, 0);
            $t->string('type', 100)->comment('Purchase, Sale');
            $t->string('status', 20)->default('Active');
            $t->timestamp('transdate')->nullable();
            $t->timestamp('created_at')->nullable();
            $t->timestamp('updated_at')->nullable();
        });

        $this->make('units', 'general', function (Blueprint $t) {
            $t->integer('id', true); // signed int(11) AUTO_INCREMENT, as in production
            $t->integer('businessid'); // NOTE: int in production, unlike every other table.
            $t->integer('userid');
            $t->string('unit', 200);
            $t->string('cat', 100);
            $t->timestamp('created_at')->nullable();
            $t->timestamp('updated_at')->nullable();
        });

        $this->make('users', 'latin1', function (Blueprint $t) {
            $t->integer('id', true); // signed int(11) AUTO_INCREMENT, as in production
            $t->string('businessid', 100);
            $t->string('name', 100);
            $t->string('phone', 20);
            $t->string('email', 200)->nullable();
            $t->string('username', 50)->unique('username');
            $t->string('password', 100);
            $t->string('role', 20)->default('user')->comment('Admin, Owner, Worker');
            $t->string('userimg', 255)->default('def.png');
            $t->integer('online')->default(0);
            $t->string('expdate', 30)->default('2022-11-11');
            $t->timestamp('created_at')->nullable();
            $t->timestamp('updated_at')->nullable();
        });

        $this->make('users_laravel', 'unicode', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->unique('users_email_unique');
            $t->timestamp('email_verified_at')->nullable();
            $t->string('password');
            $t->string('remember_token', 100)->nullable();
            $t->timestamp('created_at')->nullable();
            $t->timestamp('upcreated_atd_at')->nullable(); // sic — matches production
        });

        $this->make('wakala_info', 'general', function (Blueprint $t) {
            $t->integer('id', true); // signed int(11) AUTO_INCREMENT, as in production
            $t->string('businessid', 100);
            $t->integer('userid');
            $t->string('operator', 100);
            $t->string('agentno', 100);
            $t->string('agentname', 200);
            $t->double('capital');
            $t->float('balance', 23)->default(0); // single-precision FLOAT, as in production
            $t->string('service', 100);
            $t->text('remarks')->nullable();
            $t->string('status', 100);
            $t->timestamp('created_at')->nullable();
            $t->timestamp('updated_at')->nullable();
        });

        $this->make('wakala_trans', 'general', function (Blueprint $t) {
            $t->integer('id', true); // signed int(11) AUTO_INCREMENT, as in production
            $t->string('businessid', 100);
            $t->integer('userid');
            $t->integer('agentid');
            $t->string('phone', 100)->nullable();
            $t->string('service', 100);
            $t->double('amount');
            $t->string('type', 100);
            $t->text('remarks')->nullable();
            $t->string('status', 20)->default('Active');
            $t->string('transdate', 30);
            $t->timestamp('created_at')->nullable();
            $t->timestamp('updated_at')->nullable();
        });
    }

    private function isMariaDb(): bool
    {
        if (! $this->isMysqlFamily()) {
            return false;
        }

        return str_contains(strtolower((string) DB::selectOne('select version() as v')->v), 'mariadb');
    }

    /**
     * Intentionally irreversible: legacy production tables are never dropped.
     */
    public function down(): void
    {
        // no-op by design
    }
};
