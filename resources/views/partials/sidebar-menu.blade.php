{{--
    Business sidebar. Grouped by what people do: sell, buy and stock, money, reports, business settings,
    their own account. Each link keeps the permission it needs; a group or heading only shows when at least
    one of its links is allowed. The template script (NioApp.CurrentLink) highlights the current page and
    opens its group.
--}}
@php
    $user = auth()->user();
    $can = fn (?array $perms) => $perms === null || $user->canAny($perms);
    $uid = $user->id;
    $billing = \Illuminate\Support\Facades\Route::has('billing.index');

    // [label, url, icon, permissions|null, children]
    $sections = [
        [null, [
            [__('Dashboard'), null, 'ni-dashboard', ['dashboard.view', 'analytics.view', 'reports.view'], [
                [__('Overview'), route('dashboard'), ['dashboard.view']],
                [__('Analytics'), route('dashboard.analytics'), ['analytics.view']],
                [__('Monthly summary'), route('dashboard.dash2'), ['reports.view']],
            ]],
        ]],
        [__('Sales'), [
            [__('Sales'), null, 'ni-cart', ['sales.create', 'sales.view', 'sales.approve'], [
                [__('Point of sale'), route('ops.pos'), ['sales.create']],
                [__('New sale'), route('sales.add'), ['sales.create']],
                [__('All sales'), route('sales.index', $uid), ['sales.view']],
                [__('Approvals'), route('ops.sales.approvals'), ['sales.approve']],
                [__('Import sales (CSV)'), route('imports.show', 'sales'), ['sales.create']],
            ]],
            [__('Customers'), null, 'ni-users', ['customers.manage', 'suppliers.manage', 'sales.view', 'purchases.view', 'receivables.manage'], [
                [__('All customers'), route('customer.index', $uid), ['customers.manage', 'suppliers.manage', 'sales.view', 'purchases.view']],
                [__('Customer balances'), route('ops.receivables.index'), ['receivables.manage', 'sales.view']],
            ]],
            [__('Documents'), null, 'ni-file-docs', ['documents.view'], [
                [__('All documents'), route('documents.index'), ['documents.view']],
                [__('New quotation'), route('documents.create', 'quotation'), ['documents.create']],
                [__('New invoice'), route('documents.create', 'invoice'), ['documents.create']],
            ]],
        ]],
        [__('Purchases & stock'), [
            [__('Purchases'), null, 'ni-bag', ['purchases.create', 'purchases.view', 'purchases.receive', 'suppliers.manage'], [
                [__('New purchase'), route('purchases.add', $uid), ['purchases.create']],
                [__('All purchases'), route('purchases.index', $uid), ['purchases.view']],
                [__('Purchase orders'), route('ops.po.index'), ['purchases.view']],
                [__('Receive goods'), route('ops.grn.create'), ['purchases.receive']],
                [__('Suppliers'), route('ops.suppliers.index'), ['suppliers.manage', 'purchases.view']],
                [__('Supplier bills'), route('ops.payables.index'), ['purchases.view']],
                [__('Import purchases (CSV)'), route('imports.show', 'purchases'), ['purchases.create']],
            ]],
            [__('Inventory'), null, 'ni-package', ['inventory.view', 'inventory.count', 'production.view', 'inventory.adjust'], [
                [__('Products'), route('product.index', $uid), ['inventory.view']],
                [__('Product categories'), route('itemfamily.index'), ['inventory.view']],
                [__('Stock levels'), route('ops.stock.index'), ['inventory.view']],
                [__('Stock counts'), route('ops.counts.index'), ['inventory.count']],
                [__('Production'), route('ops.production.index'), ['production.view']],
                [__('Barcode labels'), route('products.print.barcodes'), ['inventory.view']],
                [__('Import products (CSV)'), route('imports.show', 'products'), ['inventory.adjust']],
            ]],
        ]],
        [__('Money'), [
            [__('Expenses'), null, 'ni-wallet-out', ['expenses.create', 'expenses.view'], [
                [__('New expense'), route('expense.add', $uid), ['expenses.create']],
                [__('All expenses'), route('expense.index', $uid), ['expenses.view']],
                [__('Recurring expenses'), route('ops.recurring.index'), ['expenses.view']],
                [__('Electricity'), route('ops.electricity.index'), ['expenses.view']],
            ]],
            [__('Other income'), route('ops.income.index'), 'ni-wallet-in', ['income.view'], []],
            [__('Banking'), null, 'ni-building', ['banking.view'], [
                [__('Cash & bank accounts'), route('ops.accounts.index'), ['banking.view']],
                [__('Bank transactions'), route('banking.index', $uid), ['banking.view']],
                [__('Bank details'), route('banking.info'), ['banking.view']],
                [__('Cash flow'), route('ops.accounts.cashflow'), ['banking.view']],
            ]],
            [__('Wakala'), null, 'ni-mobile', ['wakala.view'], [
                [__('Transactions'), route('wakala.transactions', $uid), ['wakala.view']],
                [__('Wakala details'), route('wakala.info', $uid), ['wakala.view']],
                [__('Summary'), route('ops.wakala.summary'), ['wakala.view']],
            ]],
            [__('Assets'), route('asset.index', $uid), 'ni-briefcase', ['assets.view'], []],
            [__('All transactions'), route('transaction.index'), 'ni-tranx', ['sales.view', 'purchases.view'], []],
        ]],
        [__('Reports'), [
            [__('Reports'), null, 'ni-bar-chart', ['reports.view', 'reports.export', 'reports.schedule'], [
                [__('All reports'), route('reports.index'), ['reports.view']],
                [__('Scheduled reports'), route('reports.schedules.index'), ['reports.schedule']],
                [__('Export history'), route('reports.history'), ['reports.export']],
                [__('Quick CSV exports'), route('exports.index'), ['reports.export']],
            ]],
        ]],
        [__('Business'), [
            [__('My businesses'), route('business.index', $uid), 'ni-home', null, []],
            [__('Employees'), route('employee.index', $uid), 'ni-user-list', ['users.manage'], []],
            [__('Roles & permissions'), route('roles.index'), 'ni-shield-check', ['roles.manage'], []],
            [__('Settings'), null, 'ni-setting', ['settings.view', 'settings.manage', 'documents.settings'], [
                [__('Operations settings'), route('ops.settings.edit'), ['settings.manage']],
                [__('Document settings'), route('documents.settings.edit'), ['documents.settings']],
                [__('Services & expense reasons'), route('service.index', $uid), ['settings.view', 'settings.manage']],
            ]],
            ...($billing ? [[__('Billing & subscription'), route('billing.index'), 'ni-wallet-alt', ['subscriptions.view'], []]] : []),
        ]],
        [__('My account'), [
            [__('My account'), null, 'ni-user-circle', null, [
                [__('My profile'), route('profile.edit'), null],
                [__('Preferences'), route('preferences.edit'), null],
                [__('Notifications'), route('notifications.index'), null],
                [__('Getting started'), route('dashboard', ['guide' => 1]), ['settings.manage', 'dashboard.view']],
            ]],
            ...($user->isPlatformAdmin() ? [[__('Platform admin'), route('platform.dashboard'), 'ni-shield-star', null, []]] : []),
        ]],
    ];
@endphp
<ul class="nk-menu" data-m24-sidebar>
    @foreach ($sections as [$heading, $items])
        @php
            $visible = [];
            foreach ($items as [$label, $url, $icon, $perms, $children]) {
                if (! $can($perms)) { continue; }
                $kids = array_values(array_filter($children, fn ($c) => $can($c[2])));
                if ($children && ! $kids) { continue; }
                $visible[] = [$label, $url, $icon, $kids];
            }
        @endphp
        @continue(! $visible)
        @if ($heading)
            <li class="nk-menu-heading"><h6 class="overline-title">{{ $heading }}</h6></li>
        @endif
        @foreach ($visible as [$label, $url, $icon, $kids])
            @if ($kids)
                <li class="nk-menu-item has-sub">
                    <a href="#" class="nk-menu-link nk-menu-toggle">
                        <span class="nk-menu-icon"><em class="icon ni {{ $icon }}"></em></span>
                        <span class="nk-menu-text">{{ $label }}</span>
                    </a>
                    <ul class="nk-menu-sub">
                        @foreach ($kids as [$kLabel, $kUrl])
                            <li class="nk-menu-item"><a href="{{ $kUrl }}" class="nk-menu-link"><span class="nk-menu-text">{{ $kLabel }}</span></a></li>
                        @endforeach
                    </ul>
                </li>
            @else
                <li class="nk-menu-item">
                    <a href="{{ $url }}" class="nk-menu-link">
                        <span class="nk-menu-icon"><em class="icon ni {{ $icon }}"></em></span>
                        <span class="nk-menu-text">{{ $label }}</span>
                    </a>
                </li>
            @endif
        @endforeach
    @endforeach

    <li class="nk-menu-item">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <a href="{{ route('logout') }}" onclick="event.preventDefault(); this.closest('form').submit();" class="nk-menu-link">
                <span class="nk-menu-icon"><em class="icon ni ni-signout"></em></span>
                <span class="nk-menu-text">{{ __('Log Out') }}</span>
            </a>
        </form>
    </li>
</ul><!-- .nk-menu -->
