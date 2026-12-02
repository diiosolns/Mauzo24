<?php

namespace App\Services\Imports;

use App\Models\BankInfo;
use App\Models\Customer;
use App\Models\ItemFamily;
use App\Models\Product;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Inventory\ProductCatalog;
use App\Services\Purchases\PurchaseService;
use App\Services\Sales\SaleService;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Bulk entry from CSV files: products, sales and purchases.
 *
 *  - The template has a header row and an example row starting with "#"; rows starting with "#"
 *    are always ignored, so a forgotten example is never imported.
 *  - Every row is checked first. If any row has a problem, nothing is saved and every problem is
 *    reported with its line number.
 *  - Records are created through the same services as the screens (ProductCatalog, SaleService,
 *    PurchaseService), inside one database transaction: stock, payments, approvals, credit limits
 *    and plan limits behave exactly as when entering by hand, and a failure undoes the whole file.
 *  - Accepts files saved by Excel: comma or semicolon separators, UTF-8 with or without BOM, or
 *    Windows-1252; numbers like "1,500" or "1 500"; dates as YYYY-MM-DD, DD/MM/YYYY or DD-MM-YYYY.
 */
final class CsvImport
{
    public const MAX_ROWS = 2000;

    public const MAX_KB = 2048;

    public function __construct(
        private ProductCatalog $products,
        private SaleService $sales,
        private PurchaseService $purchases,
        private AuditLogger $audit,
    ) {}

    /** Column definitions per import type: key => [label, required, help, example]. */
    public static function columns(string $type): array
    {
        return match ($type) {
            'products' => [
                'name' => ['Product name', true, 'Unique name, as it appears on receipts', 'Sukari 1kg'],
                'category' => ['Category', false, 'Created automatically if it does not exist (max 20 characters)', 'Food'],
                'kind' => ['Kind', false, '"product" (default) or "service" (no stock)', 'product'],
                'barcode' => ['Barcode', false, 'Leave empty to generate one', ''],
                'unit' => ['Unit', false, 'e.g. pcs, kg, box', 'pcs'],
                'quantity' => ['Opening stock', false, 'Quantity you have today', '50'],
                'cost_price' => ['Cost price', false, 'Buying price per unit', '2500'],
                'selling_price' => ['Selling price', false, 'Price per unit to customers', '3000'],
                'reorder_level' => ['Re-order level', false, 'Warn when stock falls to this', '10'],
                'remarks' => ['Notes', false, '', ''],
            ],
            'sales' => [
                'sale_ref' => ['Sale reference', true, 'Rows with the same reference are one sale (one receipt)', 'S1'],
                'date' => ['Date', false, 'YYYY-MM-DD or DD/MM/YYYY; empty = today', now()->toDateString()],
                'customer' => ['Customer', false, 'Name or phone; required for sales not fully paid. New names are added as customers', ''],
                'product' => ['Product', true, 'Product name or barcode (must already exist)', 'Sukari 1kg'],
                'quantity' => ['Quantity', true, '', '2'],
                'unit_price' => ['Unit price', false, 'Empty = the product\'s selling price', '3000'],
                'discount' => ['Discount', false, 'Amount off this line', '0'],
                'amount_paid' => ['Amount paid', false, 'For the whole sale, on its first row. Empty = paid in full; 0 = on credit', ''],
                'payment_method' => ['Payment method', false, 'cash, mobile_money, bank_transfer, card or cheque (default cash)', 'cash'],
                'account' => ['Account', false, 'Cash / bank / mobile account name that received the money', ''],
                'remarks' => ['Notes', false, '', ''],
            ],
            'purchases' => [
                'purchase_ref' => ['Purchase reference', true, 'Rows with the same reference are one purchase (one supplier bill)', 'P1'],
                'date' => ['Date', false, 'YYYY-MM-DD or DD/MM/YYYY; empty = today', now()->toDateString()],
                'supplier' => ['Supplier', true, 'Name or phone. New names are added as suppliers', 'Bakhresa Wholesale'],
                'supplier_invoice' => ['Supplier invoice no.', false, 'On its first row', ''],
                'product' => ['Product', true, 'Product name or barcode (must already exist)', 'Sukari 1kg'],
                'quantity' => ['Quantity', true, '', '20'],
                'unit_cost' => ['Unit cost', false, 'Empty = the product\'s cost price', '2500'],
                'amount_paid' => ['Amount paid', false, 'For the whole purchase, on its first row. Empty or 0 = not paid yet', '0'],
                'payment_method' => ['Payment method', false, 'cash, mobile_money, bank_transfer, card or cheque (default cash)', 'cash'],
                'account' => ['Account', false, 'Cash / bank / mobile account name that paid', ''],
                'remarks' => ['Notes', false, '', ''],
            ],
            default => throw new RuntimeException('Unknown import type.'),
        };
    }

    /** CSV template: header row + one "#" example row (ignored on import). */
    public static function template(string $type): string
    {
        $cols = self::columns($type);
        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF");   // BOM: Excel opens it as UTF-8
        fputcsv($out, array_keys($cols));
        $example = array_map(fn ($c) => $c[3], array_values($cols));
        $example[0] = '# '.$example[0];
        fputcsv($out, $example);
        rewind($out);

        return (string) stream_get_contents($out);
    }

    /**
     * Check (and, unless $dryRun, import) a file.
     *
     * @return array{ok: bool, errors: list<array{line: int|null, message: string}>, summary: array<string, int|float>, dry_run: bool}
     */
    public function run(string $type, UploadedFile $file, string $businessid, User $user, bool $dryRun): array
    {
        [$rows, $errors] = $this->read($file, array_keys(self::columns($type)), self::columns($type));
        if (! $errors && ! $rows) {
            $errors[] = ['line' => null, 'message' => __('The file has no rows to import (rows starting with # are ignored).')];
        }
        if ($errors) {
            return ['ok' => false, 'errors' => $errors, 'summary' => [], 'dry_run' => $dryRun];
        }

        [$plan, $errors, $summary] = match ($type) {
            'products' => $this->planProducts($rows, $businessid),
            'sales' => $this->planSales($rows, $businessid),
            'purchases' => $this->planPurchases($rows, $businessid),
        };
        if ($errors || $dryRun) {
            return ['ok' => ! $errors, 'errors' => $errors, 'summary' => $summary, 'dry_run' => $dryRun];
        }

        try {
            DB::transaction(function () use ($type, $plan, $businessid, $user, &$summary) {
                $summary = array_merge($summary, match ($type) {
                    'products' => $this->importProducts($plan, $businessid, $user),
                    'sales' => $this->importSales($plan, $businessid, $user),
                    'purchases' => $this->importPurchases($plan, $businessid, $user),
                });
            });
        } catch (\Throwable $e) {
            if (! $e instanceof RuntimeException) {
                report($e);
            }

            return ['ok' => false, 'errors' => [['line' => $e instanceof ImportRowException ? $e->line : null, 'message' => __('Nothing was imported: :v1', ['v1' => $e->getMessage()])]], 'summary' => [], 'dry_run' => false];
        }
        $this->audit->log('import.'.$type, null, new: $summary, meta: ['file' => $file->getClientOriginalName()], businessid: $businessid, userId: $user->id);

        return ['ok' => true, 'errors' => [], 'summary' => $summary, 'dry_run' => false];
    }

    // ── reading ───────────────────────────────────────────────────────────────

    /** @return array{0: list<array{line: int, data: array<string, string>}>, 1: list<array>} */
    private function read(UploadedFile $file, array $keys, array $cols): array
    {
        $raw = (string) file_get_contents($file->getRealPath());
        if (str_starts_with($raw, "\xEF\xBB\xBF")) {
            $raw = substr($raw, 3);
        } elseif (! mb_check_encoding($raw, 'UTF-8')) {
            $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1252');
        }
        $firstLine = strtok($raw, "\n") ?: '';
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $h = fopen('php://temp', 'r+');
        fwrite($h, $raw);
        rewind($h);
        $header = fgetcsv($h, 0, $delimiter, '"', '');
        if (! $header) {
            return [[], [['line' => 1, 'message' => __('The file is empty.')]]];
        }
        $header = array_map(fn ($c) => strtolower(trim(str_replace([' ', '-'], '_', (string) $c))), $header);
        $missing = array_values(array_filter($keys, fn ($k) => $cols[$k][1] && ! in_array($k, $header, true)));
        if ($missing) {
            return [[], [['line' => 1, 'message' => __('Missing column(s): :v1. Download the template and keep its first row.', ['v1' => implode(', ', $missing)])]]];
        }
        $unknown = array_values(array_diff(array_filter($header), $keys));
        $rows = [];
        $line = 1;
        while (($r = fgetcsv($h, 0, $delimiter, '"', '')) !== false) {
            $line++;
            if ($r === [null] || ! array_filter($r, fn ($v) => trim((string) $v) !== '')) {
                continue;   // blank line
            }
            if (str_starts_with(ltrim((string) $r[0]), '#')) {
                continue;   // example / comment row
            }
            $data = [];
            foreach ($header as $i => $k) {
                if (in_array($k, $keys, true)) {
                    $data[$k] = trim((string) ($r[$i] ?? ''));
                }
            }
            $rows[] = ['line' => $line, 'data' => $data];
            if (count($rows) > self::MAX_ROWS) {
                return [[], [['line' => null, 'message' => __('Too many rows: at most :v1 per file. Split the file and import the parts one after the other.', ['v1' => self::MAX_ROWS])]]];
            }
        }
        fclose($h);
        $errors = $unknown ? [['line' => 1, 'message' => __('Unknown column(s) ignored: :v1', ['v1' => implode(', ', $unknown)]), 'warning' => true]] : [];

        return [$rows, array_values(array_filter($errors, fn ($e) => empty($e['warning'])))];
    }

    private function number(?string $v): ?float
    {
        $v = trim((string) $v);
        if ($v === '') {
            return null;
        }
        $v = str_replace([' ', "\u{00A0}", ','], '', $v);   // thousands separators

        return is_numeric($v) ? (float) $v : throw new ImportValueException;
    }

    private function date(?string $v): ?Carbon
    {
        $v = trim((string) $v);
        if ($v === '') {
            return null;
        }
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd.m.Y', 'Y/m/d'] as $f) {
            $d = \DateTime::createFromFormat('!'.$f, $v);
            if ($d && $d->format($f) === $v) {
                return Carbon::instance($d);
            }
        }
        throw new ImportValueException;
    }

    private function method(?string $v): string
    {
        $v = strtolower(trim((string) $v));
        $aliases = ['' => 'cash', 'mpesa' => 'mobile_money', 'm-pesa' => 'mobile_money', 'mobile' => 'mobile_money', 'airtel' => 'mobile_money', 'airtel money' => 'mobile_money',
            'tigo' => 'mobile_money', 'tigo pesa' => 'mobile_money', 'halopesa' => 'mobile_money', 'mobile money' => 'mobile_money', 'bank' => 'bank_transfer', 'bank transfer' => 'bank_transfer'];
        $v = $aliases[$v] ?? str_replace(' ', '_', $v);

        return array_key_exists($v, config('operations.payment_methods', [])) ? $v : throw new ImportValueException;
    }

    /** @param list<array> $errors */
    private function check(array &$errors, int $line, string $field, callable $fn): mixed
    {
        try {
            return $fn();
        } catch (ImportValueException) {
            $errors[] = ['line' => $line, 'message' => __('":v1" has an invalid value.', ['v1' => $field])];

            return null;
        }
    }

    private function productLookup(string $businessid): array
    {
        $byName = [];
        $byCode = [];
        foreach (Product::where('businessid', $businessid)->where('status', 'Closed')->get(['id', 'name', 'barcode', 'selling_price', 'unitprice', 'cat']) as $p) {
            $byName[mb_strtolower(trim((string) $p->name))] = $p;
            if ($p->barcode) {
                $byCode[mb_strtolower(trim((string) $p->barcode))] = $p;
            }
        }

        return [$byName, $byCode];
    }

    // ── products ──────────────────────────────────────────────────────────────

    private function planProducts(array $rows, string $businessid): array
    {
        $errors = [];
        $plan = [];
        [$byName, $byCode] = $this->productLookup($businessid);
        $seenNames = [];
        $seenCodes = [];
        $newCategories = [];
        $known = ItemFamily::where('businessid', $businessid)->where('cat', 'Product')->pluck('type')->map(fn ($t) => mb_strtolower(trim($t)))->all();

        foreach ($rows as ['line' => $line, 'data' => $d]) {
            $name = $d['name'] ?? '';
            $key = mb_strtolower($name);
            if ($name === '') {
                $errors[] = ['line' => $line, 'message' => __('Product name is required.')];

                continue;
            }
            if (mb_strlen($name) > 100) {
                $errors[] = ['line' => $line, 'message' => __('Product name is longer than :v1 characters.', ['v1' => 100])];
            }
            if (isset($byName[$key]) || isset($seenNames[$key])) {
                $errors[] = ['line' => $line, 'message' => __('":v1" already exists.', ['v1' => $name])];
            }
            $seenNames[$key] = true;
            $code = $d['barcode'] ?? '';
            if ($code !== '') {
                $ck = mb_strtolower($code);
                if (isset($byCode[$ck]) || isset($seenCodes[$ck])) {
                    $errors[] = ['line' => $line, 'message' => __('Barcode :v1 is already used.', ['v1' => $code])];
                }
                $seenCodes[$ck] = true;
            }
            $category = $d['category'] ?? '';
            if (mb_strlen($category) > 20) {
                $errors[] = ['line' => $line, 'message' => __('Category is longer than :v1 characters.', ['v1' => 20])];
            } elseif ($category !== '' && ! in_array(mb_strtolower($category), $known, true)) {
                $newCategories[mb_strtolower($category)] = $category;
            }
            $kind = strtolower($d['kind'] ?? '');
            if (! in_array($kind, ['', 'product', 'service', 'item'], true)) {
                $errors[] = ['line' => $line, 'message' => __('Kind must be "product" or "service".')];
            }
            $qty = $this->check($errors, $line, 'quantity', fn () => $this->number($d['quantity'] ?? null));
            $cost = $this->check($errors, $line, 'cost_price', fn () => $this->number($d['cost_price'] ?? null));
            $sell = $this->check($errors, $line, 'selling_price', fn () => $this->number($d['selling_price'] ?? null));
            $reorder = $this->check($errors, $line, 'reorder_level', fn () => $this->number($d['reorder_level'] ?? null));
            foreach (['quantity' => $qty, 'cost_price' => $cost, 'selling_price' => $sell, 'reorder_level' => $reorder] as $f => $v) {
                if ($v !== null && $v < 0) {
                    $errors[] = ['line' => $line, 'message' => __('":v1" cannot be negative.', ['v1' => $f])];
                }
            }
            $service = $kind === 'service';
            $plan[] = ['line' => $line, 'data' => [
                'name' => $name, 'type' => $category, 'cat' => $service ? 'Service' : 'Item', 'barcode' => $code ?: null,
                'unit' => ($d['unit'] ?? '') ?: null, 'qnty' => $service ? 0 : (float) ($qty ?? 0), 'unitprice' => (float) ($cost ?? 0),
                'selling_price' => $sell, 'reorder_level' => $reorder, 'remarks' => ($d['remarks'] ?? '') ?: null,
            ]];
        }

        return [['products' => $plan, 'categories' => array_values($newCategories)], $errors, [
            'products' => count($plan), 'new_categories' => count($newCategories),
            'stock_value' => round(array_sum(array_map(fn ($p) => $p['data']['qnty'] * $p['data']['unitprice'], $plan)), 2),
        ]];
    }

    private function importProducts(array $plan, string $businessid, User $user): array
    {
        foreach ($plan['categories'] as $c) {
            ItemFamily::create(['businessid' => $businessid, 'userid' => $user->id, 'type' => $c, 'cat' => 'Product']);
        }
        foreach ($plan['products'] as $p) {
            try {
                $this->products->create($businessid, $p['data'], $user);
            } catch (RuntimeException $e) {
                throw new ImportRowException($p['line'], __('line :v1: :v2', ['v1' => $p['line'], 'v2' => $e->getMessage()]));
            }
        }

        return [];
    }

    // ── sales and purchases ───────────────────────────────────────────────────

    /** Group rows by reference and resolve products, parties, accounts and payments. */
    private function planDocuments(array $rows, string $businessid, string $refKey, string $partyKey, string $partyType, bool $partyRequired, string $priceKey, string $defaultPrice): array
    {
        $errors = [];
        [$byName, $byCode] = $this->productLookup($businessid);
        $parties = Customer::where('businessid', $businessid)->where('type', $partyType)->get(['id', 'name', 'phone']);
        $accounts = BankInfo::where('businessid', $businessid)->get(['id', 'accname', 'bank', 'accno'])
            ->flatMap(fn ($a) => array_filter([mb_strtolower(trim((string) $a->accname)) => $a->id, mb_strtolower(trim((string) $a->accno)) => $a->id], fn ($v, $k) => $k !== '', ARRAY_FILTER_USE_BOTH));
        $docs = [];
        $newParties = [];

        foreach ($rows as ['line' => $line, 'data' => $d]) {
            $ref = $d[$refKey] ?? '';
            if ($ref === '') {
                $errors[] = ['line' => $line, 'message' => __('":v1" is required.', ['v1' => $refKey])];

                continue;
            }
            $doc = &$docs[$ref];
            $doc ??= ['ref' => $ref, 'line' => $line, 'lines' => [], 'party' => null, 'party_new' => null, 'date' => null, 'paid' => null, 'method' => 'cash', 'account_id' => null, 'remarks' => null, 'invoice' => null];

            // Header values: taken from the first row of the group that fills them.
            if (($d['date'] ?? '') !== '' && ! $doc['date']) {
                $doc['date'] = $this->check($errors, $line, 'date', fn () => $this->date($d['date']));
                if ($doc['date'] && $doc['date']->isAfter(now()->endOfDay())) {
                    $errors[] = ['line' => $line, 'message' => __('The date cannot be in the future.')];
                }
            }
            $partyName = $d[$partyKey] ?? '';
            if ($partyName !== '' && ! $doc['party'] && ! $doc['party_new']) {
                $k = mb_strtolower($partyName);
                $digits = preg_replace('/\D+/', '', $partyName);
                $match = $parties->first(fn ($c) => mb_strtolower(trim((string) $c->name)) === $k || ($digits !== '' && strlen($digits) >= 9 && preg_replace('/\D+/', '', (string) $c->phone) === $digits));
                if ($match) {
                    $doc['party'] = $match->id;
                } elseif (mb_strlen($partyName) > 200) {
                    $errors[] = ['line' => $line, 'message' => __(':v1 name is too long.', ['v1' => __($partyType)])];
                } else {
                    $doc['party_new'] = $partyName;
                    $newParties[$k] = $partyName;
                }
            }
            if (($d['amount_paid'] ?? '') !== '' && $doc['paid'] === null) {
                $doc['paid'] = $this->check($errors, $line, 'amount_paid', fn () => $this->number($d['amount_paid']));
                if ($doc['paid'] !== null && $doc['paid'] < 0) {
                    $errors[] = ['line' => $line, 'message' => __('":v1" cannot be negative.', ['v1' => 'amount_paid'])];
                }
            }
            if (($d['payment_method'] ?? '') !== '') {
                $doc['method'] = $this->check($errors, $line, 'payment_method', fn () => $this->method($d['payment_method'])) ?? 'cash';
            }
            if (($d['account'] ?? '') !== '' && ! $doc['account_id']) {
                $doc['account_id'] = $accounts[mb_strtolower($d['account'])] ?? null;
                if (! $doc['account_id']) {
                    $errors[] = ['line' => $line, 'message' => __('Account ":v1" was not found (Banking → Cash & bank accounts).', ['v1' => $d['account']])];
                }
            }
            if (($d['remarks'] ?? '') !== '') {
                $doc['remarks'] = trim(($doc['remarks'] ? $doc['remarks'].' · ' : '').$d['remarks']);
            }
            if (($d['supplier_invoice'] ?? '') !== '' && ! $doc['invoice']) {
                $doc['invoice'] = mb_substr($d['supplier_invoice'], 0, 100);
            }

            // Line
            $pk = mb_strtolower($d['product'] ?? '');
            $product = $pk === '' ? null : ($byCode[$pk] ?? $byName[$pk] ?? null);
            if (! $product) {
                $errors[] = ['line' => $line, 'message' => ($d['product'] ?? '') === '' ? __('Product is required.')
                    : __('Product ":v1" was not found. Add it first (Products → Import CSV), or check the spelling / barcode.', ['v1' => $d['product']])];

                continue;
            }
            $qty = $this->check($errors, $line, 'quantity', fn () => $this->number($d['quantity'] ?? null));
            if (! $qty || $qty <= 0) {
                $errors[] = ['line' => $line, 'message' => __('Quantity must be greater than zero.')];

                continue;
            }
            $price = $this->check($errors, $line, $priceKey, fn () => $this->number($d[$priceKey] ?? null)) ?? (float) ($product->{$defaultPrice} ?? $product->unitprice ?? 0);
            $discount = $this->check($errors, $line, 'discount', fn () => $this->number($d['discount'] ?? null)) ?? 0.0;
            if ($price < 0 || $discount < 0) {
                $errors[] = ['line' => $line, 'message' => __('Prices and discounts cannot be negative.')];
            }
            $doc['lines'][] = ['line' => $line, 'product_id' => $product->id, 'name' => $product->name, 'qty' => $qty, 'price' => $price, 'discount' => $discount];
            unset($doc);
        }
        unset($doc);

        foreach ($docs as $doc) {
            if ($partyRequired && ! $doc['party'] && ! $doc['party_new']) {
                $errors[] = ['line' => $doc['line'], 'message' => __(':v1 is required for :v2.', ['v1' => __($partyType), 'v2' => $doc['ref']])];
            }
        }

        return [array_values($docs), $errors, $newParties];
    }

    private function partyId(array $doc, string $businessid, User $user, string $type, array &$created): ?int
    {
        if ($doc['party']) {
            return $doc['party'];
        }
        if (! $doc['party_new']) {
            return null;
        }
        $k = mb_strtolower($doc['party_new']);
        if (! isset($created[$k])) {
            $isPhone = preg_match('/^\+?[\d\s-]{9,}$/', $doc['party_new']);
            $created[$k] = Customer::create(['businessid' => $businessid, 'userid' => $user->id, 'type' => $type, 'status' => 'Active',
                'name' => $doc['party_new'], 'phone' => $isPhone ? mb_substr($doc['party_new'], 0, 20) : null])->id;
        }

        return $created[$k];
    }

    private function planSales(array $rows, string $businessid): array
    {
        [$docs, $errors, $newParties] = $this->planDocuments($rows, $businessid, 'sale_ref', 'customer', 'Customer', false, 'unit_price', 'selling_price');
        $total = 0.0;
        foreach ($docs as $doc) {
            $docTotal = array_sum(array_map(fn ($l) => $l['qty'] * $l['price'] - $l['discount'], $doc['lines']));
            $total += $docTotal;
            if ($doc['paid'] !== null && $docTotal > $doc['paid'] + 0.009 && ! $doc['party'] && ! $doc['party_new']) {
                $errors[] = ['line' => $doc['line'], 'message' => __('Sale :v1 is not fully paid, so it needs a customer.', ['v1' => $doc['ref']])];
            }
        }

        return [$docs, $errors, ['sales' => count($docs), 'lines' => array_sum(array_map(fn ($d) => count($d['lines']), $docs)), 'total' => round($total, 2), 'new_customers' => count($newParties)]];
    }

    private function importSales(array $docs, string $businessid, User $user): array
    {
        $created = [];
        $held = 0;
        foreach ($docs as $doc) {
            $items = array_map(fn ($l) => ['product_id' => $l['product_id'], 'qty' => $l['qty'], 'unit_price' => $l['price'], 'discount' => $l['discount']], $doc['lines']);
            $total = array_sum(array_map(fn ($l) => $l['qty'] * $l['price'] - $l['discount'], $doc['lines']));
            $paid = $doc['paid'] ?? $total;   // empty = paid in full
            try {
                $sale = $this->sales->create($businessid, [
                    'items' => $items, 'customer_id' => $this->partyId($doc, $businessid, $user, 'Customer', $created),
                    'payments' => $paid > 0 ? [['method' => $doc['method'], 'amount' => $paid, 'account_id' => $doc['account_id']]] : [],
                    'transdate' => $doc['date']?->copy()->setTimeFrom(now())->toDateTimeString(),
                    'remarks' => trim('CSV import '.$doc['ref'].($doc['remarks'] ? ' · '.$doc['remarks'] : '')), 'source' => 'import',
                ], $user);
            } catch (RuntimeException $e) {
                throw new ImportRowException($doc['line'], __('sale :v1 (line :v2): :v3', ['v1' => $doc['ref'], 'v2' => $doc['line'], 'v3' => $e->getMessage()]));
            }
            $held += $sale->status === 'Pending' ? 1 : 0;
        }

        return ['held_for_approval' => $held];
    }

    private function planPurchases(array $rows, string $businessid): array
    {
        [$docs, $errors, $newParties] = $this->planDocuments($rows, $businessid, 'purchase_ref', 'supplier', 'Supplier', true, 'unit_cost', 'unitprice');
        $total = 0.0;
        foreach ($docs as $doc) {
            $docTotal = array_sum(array_map(fn ($l) => $l['qty'] * $l['price'], $doc['lines']));
            $total += $docTotal;
            if (($doc['paid'] ?? 0) > $docTotal + 0.009) {
                $errors[] = ['line' => $doc['line'], 'message' => __('Purchase :v1: the amount paid is more than its total.', ['v1' => $doc['ref']])];
            }
        }

        return [$docs, $errors, ['purchases' => count($docs), 'lines' => array_sum(array_map(fn ($d) => count($d['lines']), $docs)), 'total' => round($total, 2), 'new_suppliers' => count($newParties)]];
    }

    private function importPurchases(array $docs, string $businessid, User $user): array
    {
        $created = [];
        foreach ($docs as $doc) {
            $lines = array_map(fn ($l) => ['product_id' => $l['product_id'], 'qty' => $l['qty'], 'unit_cost' => $l['price']], $doc['lines']);
            try {
                $this->purchases->receive($businessid, (int) $this->partyId($doc, $businessid, $user, 'Supplier', $created), $lines, [
                    'supplier_invoice_no' => $doc['invoice'], 'received_date' => $doc['date']?->toDateString(),
                    'notes' => trim('CSV import '.$doc['ref'].($doc['remarks'] ? ' · '.$doc['remarks'] : '')),
                    'payment' => ($doc['paid'] ?? 0) > 0 ? ['amount' => $doc['paid'], 'method' => $doc['method'], 'account_id' => $doc['account_id'], 'paid_at' => $doc['date']?->copy()->setTimeFrom(now())] : null,
                ], $user);
            } catch (RuntimeException $e) {
                throw new ImportRowException($doc['line'], __('purchase :v1 (line :v2): :v3', ['v1' => $doc['ref'], 'v2' => $doc['line'], 'v3' => $e->getMessage()]));
            }
        }

        return [];
    }
}
