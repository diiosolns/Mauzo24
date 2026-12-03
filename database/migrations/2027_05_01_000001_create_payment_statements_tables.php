<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Payment reconciliation against provider statements: platform staff upload an M-Pesa / bank
 * statement (CSV); each line is matched to a recorded subscription payment by its transaction
 * reference and amount, and matched pending payments are verified in one step.
 * Additive only: two new tables.
 */
return new class extends Migration
{
    public function up(): void
    {
        $utf8 = function (Blueprint $t) {
            if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
                $t->charset = 'utf8mb4';
                $t->collation = 'utf8mb4_general_ci';
            }
        };

        if (! Schema::hasTable('payment_statements')) {
            Schema::create('payment_statements', function (Blueprint $t) use ($utf8) {
                $utf8($t);
                $t->id();
                $t->string('provider', 30);                           // config('platform.payment_providers') key
                $t->string('filename', 150);
                $t->date('period_from')->nullable();
                $t->date('period_to')->nullable();
                $t->unsignedInteger('line_count')->default(0);
                $t->decimal('total_amount', 14, 2)->default(0);
                $t->unsignedBigInteger('uploaded_by')->nullable();
                $t->timestamp('confirmed_at')->nullable();
                $t->unsignedBigInteger('confirmed_by')->nullable();
                $t->unsignedInteger('verified_count')->default(0);    // pending payments verified on confirmation
                $t->timestamps();
                $t->index(['provider', 'created_at'], 'm24_pst_provider');
            });
        }

        if (! Schema::hasTable('payment_statement_lines')) {
            Schema::create('payment_statement_lines', function (Blueprint $t) use ($utf8) {
                $utf8($t);
                $t->id();
                $t->unsignedBigInteger('payment_statement_id');
                $t->unsignedInteger('line_no');
                $t->dateTime('txn_date')->nullable();
                $t->string('reference', 100);
                $t->string('reference_key', 100);                     // upper-case, no spaces: used for matching
                $t->decimal('amount', 14, 2);
                $t->string('payer', 150)->nullable();
                $t->string('phone', 30)->nullable();
                $t->string('description', 255)->nullable();
                $t->string('status', 20);                             // matched | amount_mismatch | unmatched | duplicate | ignored
                $t->unsignedBigInteger('payment_id')->nullable();
                $t->string('note', 255)->nullable();
                $t->timestamp('confirmed_at')->nullable();
                $t->timestamps();
                $t->index('payment_statement_id', 'm24_psl_statement');
                $t->index('reference_key', 'm24_psl_ref');
                $t->index('payment_id', 'm24_psl_payment');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_statement_lines');
        Schema::dropIfExists('payment_statements');
    }
};
