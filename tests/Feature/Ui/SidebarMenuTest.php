<?php

/*
 * Business sidebar: related options grouped, each link behind its permission, distinct icons.
 */

/** Sidebar <ul> markup of a rendered page. */
function sidebarHtml(string $html): string
{
    preg_match('/<ul class="nk-menu" data-m24-sidebar>(.*?)<\/ul><!-- \.nk-menu -->/s', $html, $m);

    return $m[1] ?? '';
}

/** The <li class="nk-menu-item has-sub"> group whose title is $title. */
function sidebarGroup(string $menu, string $title): string
{
    foreach (preg_split('/(?=<li class="nk-menu-item has-sub">)/', $menu) as $chunk) {
        if (preg_match('/nk-menu-toggle">\s*<span class="nk-menu-icon">.*?<\/span>\s*<span class="nk-menu-text">'.preg_quote(e($title), '/').'<\/span>/s', $chunk)) {
            return substr($chunk, 0, (int) strpos($chunk, '</ul>'));   // this group's links only
        }
    }

    return '';
}

test('the owner sidebar groups related options under clear headings with their own icons', function () {
    [$owner] = ownerWithBusiness();
    $menu = sidebarHtml($this->actingAs($owner)->get(route('dashboard'))->assertOk()->getContent());
    expect($menu)->not->toBe('');

    foreach (['Sales', 'Purchases &amp; stock', 'Money', 'Reports', 'Business', 'My account'] as $heading) {
        expect($menu)->toContain('<h6 class="overline-title">'.$heading.'</h6>');
    }
    // Other income is its own entry, not inside Expenses; customers sit with sales; suppliers with purchases.
    $expenses = sidebarGroup($menu, 'Expenses');
    expect($expenses)->toContain(route('ops.recurring.index'))->not->toContain(route('ops.income.index'))
        ->and(sidebarGroup($menu, 'Customers'))->toContain(route('ops.receivables.index'))
        ->and(sidebarGroup($menu, 'Purchases'))->toContain(route('ops.suppliers.index'))->toContain(route('ops.payables.index'))
        ->and(sidebarGroup($menu, 'Inventory'))->toContain(route('products.print.barcodes'))->toContain(route('itemfamily.index'))
        ->and(sidebarGroup($menu, 'Settings'))->toContain(route('ops.settings.edit'))->toContain(route('documents.settings.edit'))
        ->and(sidebarGroup($menu, 'My account'))->toContain(route('profile.edit'))->toContain(route('preferences.edit'));
    expect($menu)->toContain(route('ops.income.index'))
        ->not->toContain('Emplayees')->not->toContain('ni-chat-circle')
        ->and(substr_count($menu, 'ni-grid-alt'))->toBe(0)
        ->and(substr_count($menu, route('service.index')))->toBe(1);   // was linked twice (Services + Expense Reasons)
});

test('a restricted employee only sees the groups and links their role allows', function () {
    [, $biz] = ownerWithBusiness();
    $cashier = memberWithRole($biz, 'cashier');
    $menu = sidebarHtml($this->actingAs($cashier)->get(route('ops.pos'))->assertOk()->getContent());

    expect($menu)->toContain(route('ops.pos'))
        ->not->toContain(route('roles.index'))->not->toContain(route('ops.settings.edit'))
        ->not->toContain(route('employee.index'))->not->toContain(route('banking.info'))
        ->toContain(route('profile.edit'))->toContain(route('logout'));
    // Headings without any allowed link are hidden.
    if (! authorizer()->allows($cashier, 'roles.manage', $biz->businessid) && ! authorizer()->allows($cashier, 'users.manage', $biz->businessid)) {
        expect($menu)->not->toContain('Roles &amp; permissions');
    }
});
