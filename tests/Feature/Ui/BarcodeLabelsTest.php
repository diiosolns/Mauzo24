<?php

/*
 * Barcode label sheet (/products/barcodes/print). Barcodes are inline SVG so they work on
 * servers without the GD / Imagick extension (the PNG output needs one of them).
 */

test('barcode labels are drawn as inline SVG, one per active product, for this business only', function () {
    [$owner, $biz] = ownerWithBusiness();
    $a = productFor($biz, ['name' => 'Album LG', 'barcode' => '00000191']);
    $b = productFor($biz, ['name' => 'Bahasha A4', 'barcode' => '00000081']);
    [, $other] = ownerWithBusiness();
    productFor($other, ['name' => 'Someone else', 'barcode' => '99999999']);

    $html = $this->actingAs($owner)->get(route('products.print.barcodes'))->assertOk()->getContent();
    expect(substr_count($html, '<svg'))->toBe(2)
        ->and($html)->not->toContain('data:image/png')            // no GD-dependent images
        ->toContain('00000191 - Album LG')->toContain('00000081 - Bahasha A4')
        ->not->toContain('Someone else')->not->toContain('99999999')
        ->toContain('window.print()');
});

test('products without a printable barcode get a placeholder instead of breaking the sheet', function () {
    [$owner, $biz] = ownerWithBusiness();
    productFor($biz, ['name' => 'Loose sugar', 'barcode' => '']);
    productFor($biz, ['name' => 'Album LG', 'barcode' => '00000191']);
    productFor($biz, ['name' => 'Odd code', 'barcode' => 'Ä-ü']);   // outside plain ASCII (legacy latin1 column)

    $html = $this->actingAs($owner)->get(route('products.print.barcodes'))->assertOk()->getContent();
    expect($html)->toContain('No barcode')->toContain('Loose sugar')->toContain('Album LG')
        ->and(substr_count($html, '<svg'))->toBeGreaterThanOrEqual(1);
});

test('product names on labels are escaped', function () {
    [$owner, $biz] = ownerWithBusiness();
    productFor($biz, ['name' => '<img src=x onerror=alert(1)>', 'barcode' => '12345678']);
    $this->actingAs($owner)->get(route('products.print.barcodes'))->assertOk()
        ->assertDontSee('<img src=x onerror=alert(1)>', false)->assertSee('&lt;img', false);
});

test('dark theme styles the outlined soft tiles and soft buttons used by the Quick Links menu', function () {
    $css = file_get_contents(public_path('backend/assets/css/mauzo-theme.css'));
    foreach (['primary', 'secondary', 'success', 'info', 'warning', 'danger', 'purple', 'pink', 'light', 'lighter', 'dark', 'darker'] as $tone) {
        expect($css)->toContain('html[data-m24-theme="dark"] .text-bg-'.$tone.'-soft-outline');
    }
    expect($css)->toContain('html[data-m24-theme="dark"] .btn-soft.btn-secondary');
});
