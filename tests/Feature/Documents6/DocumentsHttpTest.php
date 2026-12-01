<?php

use App\Mail\DocumentMail;
use App\Models\Documents\Document;
use App\Models\Documents\DocumentDelivery;
use App\Models\Documents\DocumentTemplate;
use App\Models\Operations\PurchaseOrder;
use App\Models\Operations\TransactionPayment;
use App\Services\Documents\DocumentRenderer;
use App\Services\Documents\DocumentService;
use App\Services\Operations\BusinessSettings;
use App\Services\Purchases\PurchaseService;
use App\Services\Sales\SaleService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    [$this->owner, $this->biz] = ownerWithBusiness();
    $this->bid = $this->biz->businessid;
    $this->soda = productFor($this->biz, ['name' => 'Soda', 'qnty' => 40, 'totalprice' => 4000, 'unitprice' => 100, 'selling_price' => 250]);
    $this->customer = customerFor($this->biz);
    $this->customer->update(['email' => 'client@example.test', 'phone' => '0712345678']);
    $this->actingAs($this->owner);
});

function invoicePayload(array $over = []): array
{
    $t = test();

    return array_merge(['party_id' => $t->customer->id, 'issue_date' => now()->toDateString(), 'currency' => 'TZS', 'language' => 'en',
        'lines' => [['product_id' => $t->soda->id, 'qty' => 3, 'unit_price' => 250, 'discount' => 50]], 'invoice_discount' => 0], $over);
}

test('quotation to invoice over HTTP: draft, edit, issue, convert, pay, PDF', function () {
    $this->post(route('documents.store', 'quotation'), invoicePayload())->assertRedirect();
    $q = Document::firstOrFail();
    expect($q->status)->toBe('draft')->and($q->total)->toEqual(700.0);
    $this->get(route('documents.show', $q->id))->assertOk()->assertSee('DRAFT-'.$q->id);
    $this->get(route('documents.edit', $q->id))->assertOk();
    $this->put(route('documents.update', $q->id), invoicePayload(['lines' => [['product_id' => $this->soda->id, 'qty' => 4, 'unit_price' => 250]]]))->assertRedirect(route('documents.show', $q->id));
    expect($q->fresh()->total)->toEqual(1000.0);
    // Client-side amounts are ignored: the server recalculates.
    $this->put(route('documents.update', $q->id), invoicePayload(['total' => 1, 'lines' => [['product_id' => $this->soda->id, 'qty' => 4, 'unit_price' => 250, 'amount' => 5]]]));
    expect($q->fresh()->total)->toEqual(1000.0);

    $this->post(route('documents.issue', $q->id))->assertSessionHas('success');
    $q->refresh();
    expect($q->number)->toStartWith('QT-')->and($q->snapshot)->not->toBeNull();
    $this->get(route('documents.edit', $q->id))->assertRedirect(route('documents.show', $q->id));
    $this->put(route('documents.update', $q->id), invoicePayload())->assertSessionHas('error');

    $this->post(route('documents.convert', $q->id), ['target' => 'invoice'])->assertRedirect();
    $inv = Document::where('doc_type', 'invoice')->firstOrFail();
    $this->post(route('documents.issue', $inv->id))->assertSessionHas('success');
    $inv->refresh();
    expect($inv->transid)->not->toBeNull()->and((float) $this->soda->fresh()->qnty)->toEqual(36.0);

    $this->post(route('documents.payment', $inv->id), ['amount' => 400, 'method' => 'mobile_money', 'reference' => 'QK12AB'])->assertRedirect();
    $receipt = Document::where('doc_type', 'payment_receipt')->firstOrFail();
    expect($receipt->total)->toEqual(400.0)->and(app(DocumentService::class)->paymentState($inv)['balance'])->toEqual(600.0);
    $this->post(route('documents.payment', $inv->id), ['amount' => 9999, 'method' => 'cash'])->assertSessionHas('error');

    foreach ([$q, $inv, $receipt] as $d) {
        $res = $this->get(route('documents.pdf', [$d->id, 'download' => 1]))->assertOk()->assertHeader('content-type', 'application/pdf');
        expect(substr($res->getContent(), 0, 4))->toBe('%PDF')->and($res->headers->get('content-disposition'))->toContain('attachment');
    }
    $thermal = DocumentTemplate::whereNull('businessid')->where('code', 'thermal58')->first();
    expect(substr($this->get(route('documents.pdf', [$receipt->id, 'template' => $thermal->id]))->assertOk()->getContent(), 0, 4))->toBe('%PDF');
    $this->get(route('documents.preview', $inv->id))->assertOk()->assertSee($inv->number)->assertSee('Balance due')->assertSee('not a TRA fiscal receipt');
    $this->get(route('documents.index'))->assertOk()->assertSee($inv->number)->assertSee($receipt->number);
    $this->get(route('documents.index', ['type' => 'invoice', 'q' => $inv->number]))->assertOk()->assertSee($inv->number)->assertDontSee($receipt->number);
    expect(DocumentDelivery::where('channel', 'download')->count())->toBe(3);
});

test('credit notes, delivery notes, statements, receipts and purchase orders from their pages', function () {
    $sale = app(SaleService::class)->create($this->bid, ['customer_id' => $this->customer->id, 'items' => [['product_id' => $this->soda->id, 'qty' => 5, 'unit_price' => 250]]], $this->owner);
    $this->get(route('ops.sales.show', $sale->transid))->assertOk()->assertSee(route('documents.from-sale', $sale->transid), false);
    $this->post(route('documents.from-sale', $sale->transid), ['type' => 'invoice'])->assertRedirect();
    $inv = Document::where('transid', $sale->transid)->firstOrFail();
    expect($inv->doc_type)->toBe('invoice')->and($inv->status)->toBe('issued');

    $this->get(route('documents.create', ['credit_note', 'sale' => $sale->transid]))->assertOk()->assertSee('Still creditable');
    $this->get(route('documents.create', ['credit_note']))->assertRedirect(route('documents.index'));
    $this->post(route('documents.store', 'credit_note'), ['source_transid' => $sale->transid, 'issue_date' => now()->toDateString(), 'currency' => 'TZS', 'language' => 'sw',
        'mode' => 'adjustment', 'notes' => 'Bei ilikosewa', 'lines' => [['description' => 'Price correction', 'amount' => 250]]])->assertRedirect();
    $cn = Document::where('doc_type', 'credit_note')->firstOrFail();
    $this->post(route('documents.issue', $cn->id))->assertSessionHas('success');
    $this->get(route('documents.preview', $cn->id))->assertOk()->assertSee('Hati ya Marejesho');   // Swahili labels

    $this->get(route('documents.create', ['delivery_note', 'sale' => $sale->transid]))->assertOk()->assertSee('Deliver now');
    $line = \App\Models\TransactionDetail::where('transid', $sale->transid)->first();
    $this->post(route('documents.store', 'delivery_note'), ['source_transid' => $sale->transid, 'issue_date' => now()->toDateString(), 'currency' => 'TZS', 'language' => 'en',
        'lines' => [['source_line_id' => $line->id, 'qty' => 2]]])->assertRedirect();
    $dn = Document::where('doc_type', 'delivery_note')->firstOrFail();
    $this->post(route('documents.issue', $dn->id));
    $this->post(route('documents.delivered', $dn->id), ['received_by' => 'Asha'])->assertSessionHas('success');
    expect($dn->fresh()->status)->toBe('delivered');

    app(SaleService::class)->receiveCustomerPayment($this->bid, $this->customer, 300, 'cash', null, null);
    $payment = TransactionPayment::where('transid', $sale->transid)->where('method', 'cash')->firstOrFail();
    $this->post(route('documents.from-payment', $payment->id))->assertRedirect();
    $this->post(route('documents.from-payment', $payment->id))->assertRedirect();   // idempotent
    expect(Document::where('doc_type', 'payment_receipt')->count())->toBe(1);

    $this->get(route('ops.customers.statement', $this->customer->id))->assertOk()->assertSee(route('documents.statement'), false);
    $this->post(route('documents.statement'), ['customer_id' => $this->customer->id, 'from' => now()->subMonth()->toDateString(), 'to' => now()->toDateString()])->assertRedirect();
    $st = Document::where('doc_type', 'statement')->firstOrFail();
    $this->get(route('documents.preview', $st->id))->assertOk()->assertSee('Statement of Account')->assertSee('Closing balance');

    $supplier = customerFor($this->biz, 'Supplier');
    $po = app(PurchaseService::class)->createOrder($this->bid, $supplier->id, [['product_id' => $this->soda->id, 'qty' => 10, 'unit_cost' => 90]], [], $this->owner);
    $po = PurchaseOrder::find($po->id);
    if ($po->status === 'draft') {
        $this->post(route('documents.from-po', $po->id))->assertSessionHas('error');
        app(PurchaseService::class)->submitOrder($po);
    }
    $this->post(route('documents.from-po', $po->id))->assertRedirect();
    $pod = Document::where('doc_type', 'purchase_order')->firstOrFail();
    $this->get(route('documents.preview', $pod->id))->assertOk()->assertSee('Purchase Order')->assertSee($po->po_number);
    $this->get(route('ops.po.show', $po->id))->assertOk()->assertSee(route('documents.from-po', $po->id), false);
});

test('email, WhatsApp and secure links; public verification page', function () {
    Mail::fake();
    $doc = app(DocumentService::class)->issue(app(DocumentService::class)->createDraft($this->bid, 'invoice', invoicePayload(), $this->owner), $this->owner);
    $this->post(route('documents.email', $doc->id), ['to' => 'client@example.test', 'subject' => 'Invoice '.$doc->number, 'message' => 'Karibu', 'attach' => 1])->assertSessionHas('success');
    Mail::assertSent(DocumentMail::class, fn ($m) => $m->hasTo('client@example.test') && count($m->attachments()) === 1 && str_contains($m->link, '/d/'.$doc->public_token.'/pdf'));
    $this->post(route('documents.email', $doc->id), ['to' => 'not-an-email', 'subject' => 'x'])->assertSessionHasErrors('to');

    $wa = $this->post(route('documents.share', $doc->id), ['channel' => 'whatsapp'])->assertRedirect();
    expect($wa->headers->get('location'))->toStartWith('https://wa.me/255712345678?text=')->toContain(rawurlencode($doc->number));
    $this->post(route('documents.share', $doc->id), ['channel' => 'link'])->assertSessionHas('share_link');
    expect(DocumentDelivery::where('document_id', $doc->id)->pluck('channel')->all())->toContain('email', 'whatsapp', 'link');

    auth()->logout();
    $this->get(route('documents.public.verify', $doc->public_token))->assertOk()->assertSee('Genuine document')->assertSee($doc->number)->assertDontSee('Soda');
    $this->get(route('documents.public.pdf', $doc->public_token))->assertForbidden();                       // unsigned
    $signed = app(DocumentRenderer::class)->downloadUrl($doc, 1);
    expect(substr($this->get($signed)->assertOk()->getContent(), 0, 4))->toBe('%PDF');
    $this->travel(2)->days();
    $this->get($signed)->assertForbidden();                                                                // expired
    $this->travelBack();
    $this->get('/d/'.str_repeat('a', 48))->assertNotFound();

    // Drafts are never public; voided documents say so.
    $draft = app(DocumentService::class)->createDraft($this->bid, 'quotation', invoicePayload(), $this->owner);
    $this->get(route('documents.public.verify', $draft->public_token))->assertNotFound();
    app(DocumentService::class)->void($doc, $this->owner, 'Error');
    $this->get(route('documents.public.verify', $doc->public_token))->assertOk()->assertSee('VOIDED');
});

test('tampering with an issued document is detected on the verification page', function () {
    $doc = app(DocumentService::class)->issue(app(DocumentService::class)->createDraft($this->bid, 'quotation', invoicePayload(), $this->owner), $this->owner);
    Document::whereKey($doc->id)->update(['snapshot' => str_replace('"total":700', '"total":7', $doc->snapshot)]);
    $this->get(route('documents.public.verify', $doc->public_token))->assertOk()->assertSee('does not match its fingerprint');
});

test('permissions and business isolation', function () {
    $doc = app(DocumentService::class)->issue(app(DocumentService::class)->createDraft($this->bid, 'invoice', invoicePayload(), $this->owner), $this->owner);
    $cashier = memberWithRole($this->biz, 'cashier');
    $this->actingAs($cashier)->get(route('documents.show', $doc->id))->assertOk();
    $this->actingAs($cashier)->post(route('documents.void', $doc->id), ['reason' => 'x'])->assertForbidden();
    $this->actingAs($cashier)->get(route('documents.settings.edit'))->assertForbidden();
    $reader = memberWithRole($this->biz, 'read_only');
    $this->actingAs($reader)->get(route('documents.pdf', $doc->id))->assertOk();
    $this->actingAs($reader)->post(route('documents.store', 'quotation'), invoicePayload())->assertForbidden();
    $this->actingAs($reader)->post(route('documents.email', $doc->id), ['to' => 'a@b.c', 'subject' => 'x'])->assertForbidden();
    $purchaser = memberWithRole($this->biz, 'purchasing_officer');
    $this->actingAs($purchaser)->get(route('documents.show', $doc->id))->assertForbidden();   // sales documents need sales.view

    [$other] = ownerWithBusiness();
    foreach (['documents.show', 'documents.preview', 'documents.pdf', 'documents.edit'] as $r) {
        $this->actingAs($other)->get(route($r, $doc->id))->assertNotFound();
    }
    $this->actingAs($other)->post(route('documents.void', $doc->id), ['reason' => 'x'])->assertNotFound();
    $this->actingAs($other)->post(route('documents.from-sale', $doc->transid))->assertNotFound();
    $this->actingAs($other)->get(route('documents.index'))->assertOk()->assertDontSee($doc->number);
    $this->actingAs($other)->post(route('documents.store', 'invoice'), invoicePayload())->assertSessionHasErrors('lines.0.product_id');
});

test('document settings: branding, logo, numbering and templates', function () {
    Storage::fake('local');
    $this->get(route('documents.settings.edit'))->assertOk()->assertSee('Numbering');
    $this->put(route('documents.settings.update'), ['business_name' => 'Duka la Mama', 'address' => 'Kariakoo, Dar es Salaam', 'phone' => '0754000000', 'email' => 'duka@example.test',
        'tin' => '123-456-789', 'vrn' => '40-012345-A', 'bank_details' => 'CRDB 0150', 'mobile_money_details' => 'Lipa 123456', 'currency' => 'TZS', 'language' => 'en',
        'payment_terms_days' => 14, 'quote_validity_days' => 30, 'link_expiry_days' => 7, 'terms' => 'Pay in 14 days', 'footer' => 'Asante', 'template' => 'modern', 'receipt_template' => 'thermal80',
        'signatory_name' => 'Mama Asha', 'signatory_title' => 'Director'])->assertSessionHas('success');
    $this->post(route('documents.settings.image'), ['kind' => 'logo', 'image' => UploadedFile::fake()->image('logo.png', 300, 120)])->assertSessionHas('success');
    $this->post(route('documents.settings.image'), ['kind' => 'logo', 'image' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])->assertSessionHasErrors('image');
    $this->put(route('documents.settings.numbering'), ['seq' => ['invoice' => ['prefix' => 'TI/{YY}/', 'padding' => 4, 'next_number' => 120, 'reset_yearly' => 0]]])->assertSessionHas('success');
    $this->put(route('documents.settings.numbering'), ['seq' => ['invoice' => ['prefix' => '<script>', 'padding' => 4, 'next_number' => 1]]])->assertSessionHasErrors();

    app(BusinessSettings::class)->set($this->bid, ['tax.enabled' => true, 'tax.rate' => 18]);
    $doc = app(DocumentService::class)->issue(app(DocumentService::class)->createDraft($this->bid, 'invoice', invoicePayload(), $this->owner), $this->owner);
    expect($doc->number)->toBe('TI/'.now()->format('y').'/0120');
    $html = $this->get(route('documents.preview', $doc->id))->assertOk()->getContent();
    expect($html)->toContain('Duka la Mama')->toContain('Tax Invoice')->toContain('40-012345-A')->toContain('Lipa 123456')->toContain('Mama Asha')->toContain('data:image/png;base64');

    $this->post(route('documents.templates.store'), ['name' => 'Green', 'base' => 'classic', 'accent_color' => '#0a7f3f', 'show_logo' => 1, 'show_qr' => 1])->assertSessionHas('success');
    $tpl = DocumentTemplate::where('businessid', $this->bid)->firstOrFail();
    $this->get(route('documents.templates.preview', $tpl->id))->assertOk()->assertSee('#0a7f3f');
    $this->put(route('documents.templates.update', $tpl->id), ['name' => 'Green 2', 'base' => 'thermal80', 'accent_color' => '#000000'])->assertSessionHas('success');
    expect($tpl->fresh()->layout)->toBe('thermal');
    $system = DocumentTemplate::whereNull('businessid')->first();
    $this->put(route('documents.templates.update', $system->id), ['name' => 'x', 'base' => 'classic', 'accent_color' => '#000000'])->assertNotFound();
    $this->delete(route('documents.templates.destroy', $tpl->id))->assertSessionHas('success');
});
