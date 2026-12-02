<?php

/*
 * Bulk entry from CSV: products, sales and purchases.
 */

use App\Models\AuditLog;
use App\Models\BankInfo;
use App\Models\Customer;
use App\Models\ItemFamily;
use App\Models\Operations\StockMovement;
use App\Models\Product;
use App\Models\Transaction;
use App\Services\Inventory\StockLedger;
use App\Support\Legacy\TransactionTypes;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;

beforeEach(function () {
    [$this->owner, $this->biz] = ownerWithBusiness();
    $this->bid = $this->biz->businessid;
    $this->actingAs($this->owner);
});

function csvFile(string $content, string $name = 'data.csv'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, $content);
}

function importCsv(string $type, string $content, string $action = 'import')
{
    return test()->post(route('imports.run', $type), ['file' => csvFile($content), 'action' => $action]);
}

test('templates download with the header row and an ignored example row', function () {
    foreach (['products' => 'name,category,kind', 'sales' => 'sale_ref,date,customer,product', 'purchases' => 'purchase_ref,date,supplier'] as $type => $start) {
        $res = $this->get(route('imports.template', $type))->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $lines = preg_split('/\R/', trim(substr($res->getContent(), 3)));   // after the BOM
        expect($lines[0])->toStartWith($start)->and($lines[1])->toStartWith('"# ');
    }
    $this->get(route('imports.show', 'products'))->assertOk()->assertSee('Download CSV template')->assertSee('selling_price');
});

test('products: check mode saves nothing, import creates products, categories and opening stock', function () {
    $csv = "name,category,kind,barcode,unit,quantity,cost_price,selling_price,reorder_level,remarks\n"
        ."# Sukari 1kg,Food,product,,pcs,50,2500,3000,10,\n"
        ."Sukari 1kg,Food,product,,pcs,50,\"2,500\",3000,10,\n"
        ."Mchele 5kg,Food,,889900112,bag,12,14000,16500,,Super\n"
        ."Delivery fee,,service,,,,0,2000,,\n";

    importCsv('products', $csv, 'check')->assertRedirect(route('imports.show', 'products'));
    expect(Product::where('businessid', $this->bid)->count())->toBe(0)
        ->and(session('import_result')['ok'])->toBeTrue()->and(session('import_result')['summary']['products'])->toBe(3);

    importCsv('products', $csv)->assertRedirect();
    $r = session('import_result');
    expect($r['ok'])->toBeTrue()->and($r['summary'])->toMatchArray(['products' => 3, 'new_categories' => 1]);
    $sukari = Product::where('businessid', $this->bid)->where('name', 'Sukari 1kg')->sole();
    expect((float) $sukari->qnty)->toBe(50.0)->and((float) $sukari->unitprice)->toBe(2500.0)->and((float) $sukari->selling_price)->toBe(3000.0)
        ->and($sukari->type)->toBe('Food')->and($sukari->barcode)->not->toBe('')
        ->and(Product::where('name', 'Mchele 5kg')->value('barcode'))->toBe('889900112')
        ->and(Product::where('name', 'Delivery fee')->value('cat'))->toBe('Service')
        ->and(ItemFamily::where('businessid', $this->bid)->where('type', 'Food')->count())->toBe(1)
        ->and(StockMovement::where('product_id', $sukari->id)->where('movement_type', 'opening')->exists())->toBeTrue()
        ->and(AuditLog::where('event', 'import.products')->exists())->toBeTrue();
    $this->get(route('imports.show', 'products'))->assertSee('Import complete');
});

test('products: any bad row stops the whole file and every problem is listed with its line', function () {
    productFor($this->biz, ['name' => 'Existing', 'barcode' => 'B-1']);
    $csv = "name,category,quantity,cost_price,selling_price,barcode\n"
        ."Good one,Food,5,100,150,\n"            // line 2 (fine)
        .",Food,1,1,1,\n"                       // line 3: no name
        ."Existing,,1,1,1,\n"                   // line 4: duplicate name
        ."New,,abc,1,1,\n"                      // line 5: bad number
        ."Other,,1,-5,1,B-1\n"                  // line 6: negative + used barcode
        ."Good one,,1,1,1,\n";                  // line 7: duplicate inside the file
    importCsv('products', $csv);
    $r = session('import_result');
    $lines = collect($r['errors'])->pluck('line')->unique()->values()->all();
    expect($r['ok'])->toBeFalse()->and($lines)->toBe([3, 4, 5, 6, 7])
        ->and(Product::where('businessid', $this->bid)->count())->toBe(1);   // only the pre-existing one

    importCsv('products', "category,quantity\nFood,1\n");
    expect(session('import_result')['errors'][0]['message'])->toContain('Missing column(s): name');
    importCsv('products', "name\n# only an example\n");
    expect(session('import_result')['errors'][0]['message'])->toContain('no rows');
});

test('products: Excel files with semicolons, a BOM or Windows-1252 text import correctly', function () {
    importCsv('products', "\xEF\xBB\xBFname;quantity;cost_price\nKalamu;1 000;150\n");
    expect(Product::where('name', 'Kalamu')->value('qnty'))->toEqual(1000);
    importCsv('products', "name,quantity\nCaf\xE9 au lait,3\n");   // Windows-1252 é
    expect(Product::where('businessid', $this->bid)->where('name', 'Café au lait')->exists())->toBeTrue();
});

test('sales: rows with the same reference become one sale; stock, payments, credit and customers are handled', function () {
    $sugar = productFor($this->biz, ['name' => 'Sukari 1kg', 'qnty' => 50, 'unitprice' => 2500, 'selling_price' => 3000, 'barcode' => '1001']);
    $rice = productFor($this->biz, ['name' => 'Mchele 5kg', 'qnty' => 10, 'unitprice' => 14000, 'selling_price' => 16500, 'barcode' => '1002']);
    app(StockLedger::class)->recordOpening($sugar, $this->owner->id);
    app(StockLedger::class)->recordOpening($rice, $this->owner->id);
    $till = BankInfo::create(['businessid' => $this->bid, 'userid' => $this->owner->id, 'bank' => 'Cash', 'accno' => 'T1', 'accname' => 'Till', 'balance' => 0, 'acctype' => 'Cash', 'status' => 'Active', 'kind' => 'cash']);
    $yesterday = now()->subDay()->format('d/m/Y');

    $csv = "sale_ref,date,customer,product,quantity,unit_price,discount,amount_paid,payment_method,account,remarks\n"
        ."S1,{$yesterday},,Sukari 1kg,2,,,,cash,Till,\n"                // paid in full at the selling price
        ."S1,,,1002,1,16000,500,,,,\n"                                   // same sale, by barcode, custom price + discount
        ."S2,,Mama Neema,Sukari 1kg,5,3000,,5000,mpesa,,on credit\n";   // partly paid → new customer
    importCsv('sales', $csv, 'check');
    expect(session('import_result')['summary'])->toMatchArray(['sales' => 2, 'lines' => 3, 'new_customers' => 1])
        ->and(Transaction::where('businessid', $this->bid)->count())->toBe(0);

    importCsv('sales', $csv);
    $r = session('import_result');
    expect($r['ok'])->toBeTrue()->and($r['summary']['sales'])->toBe(2);
    $sales = Transaction::where('businessid', $this->bid)->where('source', 'import')->orderBy('id')->get();
    expect($sales)->toHaveCount(2)
        ->and((float) $sales[0]->amounttotal)->toBe(6000.0 + 15500.0)->and($sales[0]->payment)->toBe('Paid')
        ->and(Carbon::parse($sales[0]->transdate)->toDateString())->toBe(now()->subDay()->toDateString())
        ->and((float) $sales[1]->amountpaid)->toBe(5000.0)->and($sales[1]->payment)->toBe('Pending')
        ->and(Customer::where('businessid', $this->bid)->where('name', 'Mama Neema')->where('type', 'Customer')->exists())->toBeTrue()
        ->and((float) $sugar->fresh()->qnty)->toBe(43.0)->and((float) $rice->fresh()->qnty)->toBe(9.0)
        ->and((float) $till->fresh()->balance)->toBe(21500.0);
});

test('sales: unknown products, unpaid sales without a customer and too little stock stop the import', function () {
    $sugar = productFor($this->biz, ['name' => 'Sukari 1kg', 'qnty' => 3]);
    app(StockLedger::class)->recordOpening($sugar, $this->owner->id);
    importCsv('sales', "sale_ref,product,quantity,amount_paid\nS1,Unknown thing,1,\nS2,Sukari 1kg,1,0\n");
    $msgs = collect(session('import_result')['errors'])->pluck('message')->implode(' | ');
    expect($msgs)->toContain('Unknown thing')->toContain('needs a customer');

    importCsv('sales', "sale_ref,product,quantity\nS1,Sukari 1kg,2\nS2,Sukari 1kg,5\n");   // second sale exceeds stock
    $r = session('import_result');
    expect($r['ok'])->toBeFalse()->and($r['errors'][0]['message'])->toContain('Nothing was imported')->toContain('S2')
        ->and(Transaction::where('businessid', $this->bid)->count())->toBe(0)       // the first sale was rolled back too
        ->and((float) $sugar->fresh()->qnty)->toBe(3.0);
});

test('purchases: goods are received, the supplier bill is created and the payment recorded', function () {
    $sugar = productFor($this->biz, ['name' => 'Sukari 1kg', 'qnty' => 0, 'totalprice' => 0, 'unitprice' => 2500]);
    $supplier = customerFor($this->biz, 'Supplier');
    $csv = "purchase_ref,date,supplier,supplier_invoice,product,quantity,unit_cost,amount_paid,payment_method,account,remarks\n"
        ."P1,,{$supplier->name},INV-77,Sukari 1kg,20,2400,48000,cash,,\n"
        ."P2,,Bakhresa Wholesale,,Sukari 1kg,10,,0,,,\n";
    importCsv('purchases', $csv);
    $r = session('import_result');
    expect($r['ok'])->toBeTrue()->and($r['summary'])->toMatchArray(['purchases' => 2, 'new_suppliers' => 1]);
    $bills = Transaction::where('businessid', $this->bid)->whereIn('type', TransactionTypes::PURCHASE_ALIASES)->orderBy('id')->get();
    expect($bills)->toHaveCount(2)
        ->and((float) $bills[0]->amounttotal)->toBe(48000.0)->and($bills[0]->payment)->toBe('Paid')->and($bills[0]->external_ref)->toBe('INV-77')
        ->and((float) $bills[1]->amounttotal)->toBe(25000.0)->and($bills[1]->payment)->toBe('Pending')
        ->and((float) $sugar->fresh()->qnty)->toBe(30.0)
        ->and(Customer::where('businessid', $this->bid)->where('type', 'Supplier')->where('name', 'Bakhresa Wholesale')->exists())->toBeTrue();

    importCsv('purchases', "purchase_ref,supplier,product,quantity\nP9,,Sukari 1kg,1\n");
    expect(collect(session('import_result')['errors'])->pluck('message')->implode(' '))->toContain('Supplier is required');
});

test('imports respect permissions and business isolation', function () {
    $cashier = memberWithRole($this->biz, 'cashier');
    $this->actingAs($cashier)->get(route('imports.show', 'purchases'))->assertForbidden();
    $this->actingAs($cashier)->get(route('imports.show', 'products'))->assertForbidden();
    $this->actingAs($cashier)->post(route('imports.run', 'products'), ['file' => csvFile("name\nX\n")])->assertForbidden();
    $this->get('/imports/customers')->assertNotFound();

    // Products of another business are never matched.
    [$otherOwner, $other] = ownerWithBusiness();
    productFor($other, ['name' => 'Their product']);
    $this->actingAs($this->owner);
    importCsv('sales', "sale_ref,product,quantity\nS1,Their product,1\n");
    expect(session('import_result')['errors'][0]['message'])->toContain('was not found');
});
