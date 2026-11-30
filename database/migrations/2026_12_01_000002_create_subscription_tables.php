<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 2 — subscription & billing (new tables only).
 *
 * The legacy `subscription_payment` table is NOT modified; its rows remain
 * readable from Platform → Payments → Legacy records, and can be linked to a
 * new invoice through subscription_invoices.legacy_subscription_payment_id.
 *
 * Money: DECIMAL(15,2), currency TZS.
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

    public function up(): void
    {
        if (! Schema::hasTable('subscription_plans')) {
            Schema::create('subscription_plans', function (Blueprint $t) {
                $this->utf8($t);
                $t->id();
                $t->string('code', 50)->unique();
                $t->string('name', 100);
                $t->text('description')->nullable();
                $t->unsignedInteger('trial_days')->default(0);
                $t->boolean('is_public')->default(true);   // offered to owners
                $t->boolean('is_active')->default(true);
                $t->unsignedInteger('sort_order')->default(0);
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('subscription_plan_prices')) {
            Schema::create('subscription_plan_prices', function (Blueprint $t) {
                $this->utf8($t);
                $t->id();
                $t->foreignId('plan_id')->constrained('subscription_plans')->cascadeOnDelete();
                $t->string('billing_cycle', 20); // monthly, quarterly, annual
                $t->unsignedInteger('months');
                $t->decimal('price', 15, 2)->default(0);
                $t->string('currency', 3)->default('TZS');
                $t->boolean('is_active')->default(true);
                $t->timestamps();
                $t->unique(['plan_id', 'billing_cycle'], 'plan_prices_unique');
            });
        }

        if (! Schema::hasTable('subscription_plan_features')) {
            Schema::create('subscription_plan_features', function (Blueprint $t) {
                $this->utf8($t);
                $t->id();
                $t->foreignId('plan_id')->constrained('subscription_plans')->cascadeOnDelete();
                $t->string('feature_key', 60);
                $t->boolean('enabled')->default(true);
                $t->integer('limit_value')->nullable(); // null = unlimited
                $t->timestamps();
                $t->unique(['plan_id', 'feature_key'], 'plan_features_unique');
            });
        }

        if (! Schema::hasTable('business_subscriptions')) {
            Schema::create('business_subscriptions', function (Blueprint $t) {
                $this->utf8($t);
                $t->id();
                $t->string('businessid', 100);
                $t->foreignId('plan_id')->constrained('subscription_plans');
                $t->foreignId('plan_price_id')->nullable()->constrained('subscription_plan_prices')->nullOnDelete();
                $t->string('billing_cycle', 20)->nullable();
                // pending, trial, active, grace, expired, suspended, cancelled
                $t->string('status', 20)->default('pending');
                $t->decimal('amount', 15, 2)->default(0);
                $t->timestamp('starts_at')->nullable();
                $t->timestamp('ends_at')->nullable();
                $t->timestamp('trial_ends_at')->nullable();
                $t->timestamp('grace_ends_at')->nullable();
                $t->timestamp('cancelled_at')->nullable();
                $t->timestamp('suspended_at')->nullable();
                $t->boolean('auto_renew')->default(true);
                $t->foreignId('scheduled_plan_price_id')->nullable()->constrained('subscription_plan_prices')->nullOnDelete();
                $t->integer('approved_by')->nullable();
                $t->timestamp('approved_at')->nullable();
                $t->unsignedBigInteger('previous_subscription_id')->nullable();
                $t->text('notes')->nullable();
                $t->timestamps();
                $t->index(['businessid', 'status'], 'bsub_business_status_idx');
                $t->index('ends_at', 'bsub_ends_idx');
            });
        }

        if (! Schema::hasTable('subscription_invoices')) {
            Schema::create('subscription_invoices', function (Blueprint $t) {
                $this->utf8($t);
                $t->id();
                $t->string('invoice_number', 40)->unique();
                $t->string('businessid', 100);
                $t->foreignId('business_subscription_id')->nullable()->constrained('business_subscriptions')->nullOnDelete();
                $t->foreignId('plan_id')->nullable()->constrained('subscription_plans')->nullOnDelete();
                $t->string('billing_cycle', 20)->nullable();
                $t->string('kind', 20)->default('new'); // new, renewal, upgrade, manual
                $t->timestamp('period_start')->nullable();
                $t->timestamp('period_end')->nullable();
                $t->decimal('subtotal', 15, 2)->default(0);
                $t->decimal('credit', 15, 2)->default(0);
                $t->decimal('amount', 15, 2)->default(0);
                $t->decimal('amount_paid', 15, 2)->default(0);
                $t->string('currency', 3)->default('TZS');
                // unpaid, partially_paid, paid, void, refunded
                $t->string('status', 20)->default('unpaid');
                $t->timestamp('issued_at')->nullable();
                $t->timestamp('due_at')->nullable();
                $t->timestamp('paid_at')->nullable();
                $t->integer('legacy_subscription_payment_id')->nullable();
                $t->integer('created_by')->nullable();
                $t->text('notes')->nullable();
                $t->timestamps();
                $t->index(['businessid', 'status'], 'sinv_business_status_idx');
            });
        }

        if (! Schema::hasTable('payment_transactions')) {
            Schema::create('payment_transactions', function (Blueprint $t) {
                $this->utf8($t);
                $t->id();
                $t->string('reference', 40)->unique();          // internal
                $t->string('businessid', 100);
                $t->foreignId('invoice_id')->nullable()->constrained('subscription_invoices')->nullOnDelete();
                $t->string('method', 30);                        // cash, bank_transfer, mobile_money, gateway
                $t->string('provider', 50)->nullable();          // e.g. mpesa, airtel_money, crdb
                $t->string('provider_reference', 100)->nullable(); // receipt / transaction id from provider
                $t->string('payer_name', 150)->nullable();
                $t->string('payer_phone', 30)->nullable();
                $t->decimal('amount', 15, 2);
                $t->decimal('refunded_amount', 15, 2)->default(0);
                $t->string('currency', 3)->default('TZS');
                // pending, verified, rejected, failed, refunded, partially_refunded
                $t->string('status', 20)->default('pending');
                $t->string('source', 20)->default('admin');      // admin, owner, gateway
                $t->timestamp('paid_at')->nullable();
                $t->integer('recorded_by')->nullable();
                $t->integer('verified_by')->nullable();
                $t->timestamp('verified_at')->nullable();
                $t->string('rejection_reason', 500)->nullable();
                $t->string('receipt_number', 40)->nullable()->unique();
                $t->timestamp('reconciled_at')->nullable();
                $t->integer('reconciled_by')->nullable();
                $t->text('notes')->nullable();
                $t->text('meta')->nullable();
                $t->timestamps();
                $t->index(['businessid', 'status'], 'ptx_business_status_idx');
                $t->index(['provider', 'provider_reference'], 'ptx_provider_ref_idx');
            });
        }

        if (! Schema::hasTable('payment_refunds')) {
            Schema::create('payment_refunds', function (Blueprint $t) {
                $this->utf8($t);
                $t->id();
                $t->foreignId('payment_transaction_id')->constrained('payment_transactions')->cascadeOnDelete();
                $t->decimal('amount', 15, 2);
                $t->string('reason', 500);
                $t->string('refund_reference', 100)->nullable();
                $t->string('method', 30)->nullable();
                $t->integer('recorded_by')->nullable();
                $t->timestamp('refunded_at')->nullable();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('subscription_events')) {
            Schema::create('subscription_events', function (Blueprint $t) {
                $this->utf8($t);
                $t->id();
                $t->string('businessid', 100);
                $t->unsignedBigInteger('business_subscription_id')->nullable();
                $t->string('event', 40);
                $t->string('from_status', 20)->nullable();
                $t->string('to_status', 20)->nullable();
                $t->unsignedBigInteger('from_plan_id')->nullable();
                $t->unsignedBigInteger('to_plan_id')->nullable();
                $t->integer('performed_by')->nullable();
                $t->text('notes')->nullable();
                $t->text('meta')->nullable();
                $t->timestamp('created_at')->nullable();
                $t->index(['businessid', 'created_at'], 'sev_business_idx');
                $t->index(['event', 'created_at'], 'sev_event_idx');
            });
        }
    }

    public function down(): void
    {
        foreach (['subscription_events', 'payment_refunds', 'payment_transactions', 'subscription_invoices',
            'business_subscriptions', 'subscription_plan_features', 'subscription_plan_prices', 'subscription_plans'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
