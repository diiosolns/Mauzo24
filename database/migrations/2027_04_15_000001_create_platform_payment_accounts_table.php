<?php

use App\Services\Rbac\PermissionCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Where businesses pay their Mauzo24 subscription: Lipa Namba, mobile money numbers and bank
 * accounts, managed in Platform → Payment details and shown on each business's Billing page.
 * Additive only: one new table, plus the platform permission payment_details.manage.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('platform_payment_accounts')) {
            Schema::create('platform_payment_accounts', function (Blueprint $t) {
                if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
                    $t->charset = 'utf8mb4';
                    $t->collation = 'utf8mb4_general_ci';
                }
                $t->id();
                $t->string('type', 20);                       // lipa_namba | mobile_money | bank
                $t->string('provider', 60);                   // M-Pesa, Airtel Money, CRDB Bank…
                $t->string('account_name', 120);              // name shown to the payer
                $t->string('account_number', 60);             // Lipa Namba, phone number or bank account number
                $t->string('branch', 100)->nullable();        // bank branch
                $t->string('swift_code', 20)->nullable();
                $t->text('instructions')->nullable();         // extra steps (USSD menu, reference to quote…)
                $t->unsignedSmallInteger('sort_order')->default(0);
                $t->boolean('is_active')->default(true);
                $t->unsignedBigInteger('updated_by')->nullable();
                $t->timestamps();
                $t->index(['is_active', 'sort_order'], 'm24_ppa_active');
            });
        }

        if (Schema::hasTable('permissions')) {
            app(PermissionCatalog::class)->sync();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_payment_accounts');
    }
};
