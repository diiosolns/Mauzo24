<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Phase 6 — business documents (quotations, proforma invoices, invoices,
 * receipts, credit notes, delivery notes, statements, purchase orders).
 *
 * Additive only: new tables, nothing on the legacy tables changes. Invoices,
 * sales receipts and credit notes stay in `transactions` / `trans_detail`
 * (documents link to them by transid); payments stay in
 * `transaction_payments` (allocations link receipts to them).
 *
 *   document_sequences    gap-free numbering per business and document type
 *   document_templates    A4 / thermal layouts (system + per-business variants)
 *   documents             document header, frozen snapshot once issued, public token
 *   document_lines        line items (product, qty, price, discount, tax)
 *   document_relations    quotation → proforma → invoice, credit notes, receipts, delivery notes, duplicates
 *   document_events       issuance and status history (who, when, from → to)
 *   payment_allocations   payment receipt ↔ transaction_payments ↔ invoice
 *   document_deliveries   email / WhatsApp / download / print history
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
        if (! Schema::hasTable('document_sequences')) {
            Schema::create('document_sequences', function (Blueprint $t) {
                $this->utf8($t);
                $t->id();
                $t->string('businessid', 100);
                $t->string('doc_type', 30);
                $t->string('prefix', 30);
                $t->unsignedBigInteger('next_number')->default(1);
                $t->unsignedTinyInteger('padding')->default(5);
                $t->boolean('reset_yearly')->default(true);
                $t->unsignedSmallInteger('current_year')->nullable();
                $t->timestamps();
                $t->unique(['businessid', 'doc_type'], 'm24_docseq_biz_type');
            });
        }

        if (! Schema::hasTable('document_templates')) {
            Schema::create('document_templates', function (Blueprint $t) {
                $this->utf8($t);
                $t->id();
                $t->string('businessid', 100)->nullable();   // null = system template
                $t->string('code', 50);
                $t->string('name', 100);
                $t->string('layout', 30);                    // classic | modern | thermal
                $t->string('paper', 20)->default('a4');      // a4 | thermal80 | thermal58
                $t->string('accent_color', 7)->default('#1f3a68');
                $t->boolean('show_logo')->default(true);
                $t->boolean('show_signature')->default(true);
                $t->boolean('show_qr')->default(true);
                $t->text('header_note')->nullable();
                $t->boolean('is_system')->default(false);
                $t->timestamps();
                $t->index(['businessid', 'code'], 'm24_doctpl_biz_code');
            });
        }

        if (! Schema::hasTable('documents')) {
            Schema::create('documents', function (Blueprint $t) {
                $this->utf8($t);
                $t->id();
                $t->string('businessid', 100);
                $t->string('doc_type', 30);
                $t->string('number', 50)->nullable();       // assigned when issued
                $t->string('status', 30)->default('draft');
                $t->string('party_type', 20)->nullable();   // customer | supplier
                $t->unsignedBigInteger('party_id')->nullable();
                $t->date('issue_date');
                $t->date('due_date')->nullable();
                $t->date('valid_until')->nullable();
                $t->date('period_from')->nullable();        // statements
                $t->date('period_to')->nullable();
                $t->string('currency', 5)->default('TZS');
                $t->string('language', 5)->default('en');
                $t->unsignedBigInteger('template_id')->nullable();
                $t->decimal('subtotal', 15, 2)->default(0);        // gross before discounts
                $t->decimal('invoice_discount', 15, 2)->default(0); // invoice-level discount entered
                $t->decimal('discount_total', 15, 2)->default(0);   // line + invoice discounts
                $t->decimal('tax_total', 15, 2)->default(0);
                $t->decimal('total', 15, 2)->default(0);
                $t->decimal('amount_paid', 15, 2)->default(0);
                $t->boolean('tax_enabled')->default(false);
                $t->string('tax_name', 30)->nullable();
                $t->decimal('tax_rate', 6, 3)->default(0);
                $t->boolean('prices_include_tax')->default(true);
                $t->string('reference', 100)->nullable();   // customer's PO / reference
                $t->text('notes')->nullable();
                $t->text('terms')->nullable();
                $t->text('footer')->nullable();
                $t->string('transid', 50)->nullable();      // linked legacy transaction (invoice / receipt / credit note)
                $t->string('source_type', 40)->nullable();  // purchase_order | sale | payment | adjustment
                $t->string('source_id', 50)->nullable();
                $t->text('meta')->nullable();               // type-specific data (JSON): credit mode, statement, receipt, …
                $t->longText('snapshot')->nullable();       // frozen content once issued (JSON)
                $t->char('content_hash', 64)->nullable();
                $t->string('public_token', 64)->unique();
                $t->string('fiscal_status', 20)->default('not_fiscalized');
                $t->string('fiscal_reference', 100)->nullable();
                $t->text('fiscal_payload')->nullable();
                $t->string('received_by', 150)->nullable(); // delivery notes
                $t->timestamp('delivered_at')->nullable();
                $t->timestamp('issued_at')->nullable();
                $t->integer('issued_by')->nullable();
                $t->timestamp('cancelled_at')->nullable();
                $t->integer('cancelled_by')->nullable();
                $t->string('cancel_reason', 500)->nullable();
                $t->integer('created_by')->nullable();
                $t->integer('updated_by')->nullable();
                $t->timestamps();
                $t->unique(['businessid', 'doc_type', 'number'], 'm24_documents_biz_type_number');
                $t->index(['businessid', 'doc_type', 'status'], 'm24_documents_biz_type_status');
                $t->index(['businessid', 'party_id'], 'm24_documents_biz_party');
                $t->index(['businessid', 'transid'], 'm24_documents_biz_transid');
                $t->index(['businessid', 'source_type', 'source_id'], 'm24_documents_biz_source');
            });
        }

        if (! Schema::hasTable('document_lines')) {
            Schema::create('document_lines', function (Blueprint $t) {
                $this->utf8($t);
                $t->id();
                $t->unsignedBigInteger('document_id');
                $t->string('businessid', 100);
                $t->unsignedBigInteger('product_id')->nullable();
                $t->string('description', 255);
                $t->string('unit', 30)->nullable();
                $t->decimal('qty', 15, 4);
                $t->decimal('unit_price', 15, 2)->default(0);
                $t->decimal('discount', 15, 2)->default(0);        // line discount entered
                $t->decimal('discount_share', 15, 2)->default(0);  // share of the invoice discount
                $t->boolean('tax_exempt')->default(false);
                $t->decimal('tax_amount', 15, 2)->default(0);
                $t->decimal('net_amount', 15, 2)->default(0);      // excluding tax
                $t->decimal('total', 15, 2)->default(0);           // including tax
                $t->unsignedBigInteger('source_line_id')->nullable();
                $t->unsignedInteger('sort')->default(0);
                $t->timestamps();
                $t->index('document_id', 'm24_doclines_document');
                $t->index(['businessid', 'product_id'], 'm24_doclines_biz_product');
            });
        }

        if (! Schema::hasTable('document_relations')) {
            Schema::create('document_relations', function (Blueprint $t) {
                $this->utf8($t);
                $t->id();
                $t->string('businessid', 100);
                $t->unsignedBigInteger('from_document_id');
                $t->unsignedBigInteger('to_document_id');
                $t->string('relation', 30);   // converted | duplicated | credit_note | receipt | delivery_note
                $t->integer('created_by')->nullable();
                $t->timestamps();
                $t->unique(['from_document_id', 'to_document_id', 'relation'], 'm24_docrel_unique');
                $t->index('to_document_id', 'm24_docrel_to');
            });
        }

        if (! Schema::hasTable('document_events')) {
            Schema::create('document_events', function (Blueprint $t) {
                $this->utf8($t);
                $t->id();
                $t->string('businessid', 100);
                $t->unsignedBigInteger('document_id');
                $t->string('event', 40);
                $t->string('from_status', 30)->nullable();
                $t->string('to_status', 30)->nullable();
                $t->integer('user_id')->nullable();
                $t->text('meta')->nullable();
                $t->string('ip', 45)->nullable();
                $t->timestamp('created_at')->nullable();
                $t->index('document_id', 'm24_docevents_document');
            });
        }

        if (! Schema::hasTable('payment_allocations')) {
            Schema::create('payment_allocations', function (Blueprint $t) {
                $this->utf8($t);
                $t->id();
                $t->string('businessid', 100);
                $t->unsignedBigInteger('receipt_document_id')->nullable();
                $t->unsignedBigInteger('transaction_payment_id');
                $t->unsignedBigInteger('invoice_document_id')->nullable();
                $t->string('transid', 50);
                $t->decimal('amount', 15, 2);
                $t->timestamps();
                $t->unique('transaction_payment_id', 'm24_payalloc_payment');
                $t->index('receipt_document_id', 'm24_payalloc_receipt');
                $t->index(['businessid', 'transid'], 'm24_payalloc_biz_transid');
            });
        }

        if (! Schema::hasTable('document_deliveries')) {
            Schema::create('document_deliveries', function (Blueprint $t) {
                $this->utf8($t);
                $t->id();
                $t->string('businessid', 100);
                $t->unsignedBigInteger('document_id');
                $t->string('channel', 20);    // email | whatsapp | link | download | print
                $t->string('recipient', 200)->nullable();
                $t->string('subject', 200)->nullable();
                $t->string('status', 20)->default('sent');
                $t->text('error')->nullable();
                $t->timestamp('link_expires_at')->nullable();
                $t->integer('user_id')->nullable();
                $t->timestamp('created_at')->nullable();
                $t->index('document_id', 'm24_docdeliveries_document');
            });
        }

        $this->seedSystemTemplates();

        if (Schema::hasTable('permissions')) {
            app(\App\Services\Rbac\PermissionCatalog::class)->sync();
        }
    }

    private function seedSystemTemplates(): void
    {
        $now = now();
        foreach ([
            ['classic', 'Classic A4', 'classic', 'a4', '#1f3a68'],
            ['modern', 'Modern A4', 'modern', 'a4', '#6576ff'],
            ['thermal80', 'Thermal receipt 80 mm', 'thermal', 'thermal80', '#000000'],
            ['thermal58', 'Thermal receipt 58 mm', 'thermal', 'thermal58', '#000000'],
        ] as [$code, $name, $layout, $paper, $color]) {
            if (! DB::table('document_templates')->whereNull('businessid')->where('code', $code)->exists()) {
                DB::table('document_templates')->insert(['businessid' => null, 'code' => $code, 'name' => $name, 'layout' => $layout, 'paper' => $paper,
                    'accent_color' => $color, 'show_logo' => true, 'show_signature' => $paper === 'a4', 'show_qr' => true, 'is_system' => true,
                    'created_at' => $now, 'updated_at' => $now]);
            }
        }
    }

    public function down(): void
    {
        foreach (['document_deliveries', 'payment_allocations', 'document_events', 'document_relations', 'document_lines', 'documents',
            'document_templates', 'document_sequences'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
