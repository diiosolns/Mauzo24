@extends('frontend.layout')
@php
    use App\Support\Marketing\Icons;
    use App\Support\Marketing\Articles;
    $trial = $pricing['min_trial'];
    $from = $pricing['from_price'];
@endphp
@section('description', __('Mauzo24 runs your shop from your phone or computer: point of sale, stock, purchases, expenses, banking, Wakala, invoices and reports — in Kiswahili and English.'))

@section('content')
{{-- Hero --}}
<section class="hero">
    <div class="container hero-grid">
        <div>
            <span class="pill"><span>{{ __('New') }}</span> {{ __('Built for growing businesses, wherever they are') }}</span>
            <h1>{{ __('Run your shop, your stock and your money') }} <span class="hl">{{ __('in one place') }}</span></h1>
            <p class="lead">{{ __('Mauzo24 records every sale, purchase and expense as it happens, keeps your stock right and shows your real profit — on your phone or computer, in Kiswahili or English.') }}</p>
            <div class="hero-ctas">
                <a class="btn btn-primary" href="{{ route('register') }}">{{ $trial > 0 ? __('Start your :days-day free trial', ['days' => $trial]) : __('Create your account') }} {{ Icons::svg('arrow') }}</a>
                <a class="btn btn-ghost" href="{{ route('contactus', ['subject' => 'demo']) }}">{{ __('Book a free demo') }}</a>
            </div>
            <ul class="ticks">
                @if ($trial > 0)<li>{{ Icons::svg('check') }}{{ __('No card needed') }}</li>@endif
                <li>{{ Icons::svg('check') }}{{ __('Kiswahili & English') }}</li>
                <li>{{ Icons::svg('check') }}{{ __('Works on any phone') }}</li>
                @if ($from)<li>{{ Icons::svg('check') }}{{ __('From :currency :amount a month', ['currency' => $pricing['currency'], 'amount' => number_format($from)]) }}</li>@endif
            </ul>
        </div>

        {{-- Product picture drawn in HTML: dashboard + phone POS --}}
        <div class="mock" aria-hidden="true">
            <div class="mock-window">
                <div class="mock-bar"><i></i><i></i><i></i><small>{{ __('Business dashboard') }}</small></div>
                <div class="mock-body">
                    <div class="kpis">
                        <div class="kpi"><small>{{ __('Sales today') }}</small><b>TZS 1,284,500</b><em>▲ 12%</em></div>
                        <div class="kpi"><small>{{ __('Net profit') }}</small><b>TZS 312,900</b><em>▲ 8%</em></div>
                        <div class="kpi"><small>{{ __('Stock value') }}</small><b>TZS 9.4M</b><em>{{ __('3 low') }}</em></div>
                    </div>
                    <div class="bars">@foreach ([38, 52, 46, 70, 58, 82, 64, 90, 76, 96, 72, 88] as $h)<span style="height: {{ $h }}%"></span>@endforeach</div>
                    <div class="rows">
                        <div><span>#INV-2026-0418 · Mama Neema</span><span class="tag">{{ __('Paid') }}</span></div>
                        <div><span>#INV-2026-0417 · Duka la Juma</span><span class="tag credit">{{ __('Credit') }}</span></div>
                        <div><span>#INV-2026-0416 · {{ __('Walk-in customer') }}</span><span class="tag">{{ __('Paid') }}</span></div>
                    </div>
                </div>
            </div>
            <div class="mock-phone">
                <div class="screen">
                    <b>{{ __('New sale') }}</b>
                    <div class="line"><span>Sukari 1kg × 2</span><span>6,000</span></div>
                    <div class="line"><span>Mafuta 1L</span><span>7,500</span></div>
                    <div class="line"><span>Unga 2kg</span><span>4,800</span></div>
                    <div class="line"><b>{{ __('Total') }}</b><b>18,300</b></div>
                    <div class="pay">M-Pesa · {{ __('Paid') }}</div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Made for --}}
<section class="section-sm">
    <div class="container">
        <p class="center muted mb-3">{{ __('Made for the businesses that keep communities running') }}</p>
        <div class="strip">
            @foreach ([['store', __('Retail shops')], ['truck', __('Wholesalers')], ['heart', __('Pharmacies')], ['box', __('Hardware stores')], ['receipt', __('Restaurants & cafés')], ['phone', __('Wakala agents')], ['users', __('Salons & services')]] as [$i, $label])
                <span class="chip">{{ Icons::svg($i) }}{{ $label }}</span>
            @endforeach
        </div>
    </div>
</section>

{{-- Features --}}
<section class="section section-soft" id="features">
    <div class="container">
        <div class="section-head reveal">
            <span class="eyebrow">{{ __('Everything in one system') }}</span>
            <h2>{{ __('All the tools a growing business needs') }}</h2>
            <p>{{ __('Stop juggling exercise books, calculators and spreadsheets. Every module shares the same records, so the numbers always agree.') }}</p>
        </div>
        <div class="grid grid-3">
            @foreach ([
                ['pos', '', __('Point of sale'), __('Scan or search, take cash, M-Pesa, bank or credit, split payments and print or WhatsApp the receipt.')],
                ['box', 'g', __('Stock control'), __('Every movement recorded with a reason: receiving, sales, returns, transfers, counts and expiry alerts.')],
                ['truck', 'o', __('Purchases & suppliers'), __('Purchase orders, goods received, supplier bills and what you still owe each supplier.')],
                ['wallet', 'b', __('Expenses & income'), __('Rent, salaries, recurring costs and other income, with receipts attached and approvals for staff.')],
                ['bank', '', __('Cash, bank & mobile money'), __('Balances for every till, bank and mobile account, transfers between them and reconciliation.')],
                ['phone', 'g', __('Wakala agency'), __('Float, deposits, withdrawals and commission for mobile-money agents, day by day.')],
                ['doc', 'o', __('Invoices & receipts'), __('Quotations, invoices, receipts, delivery notes and statements as PDF, with a QR code to verify them.')],
                ['chart', 'b', __('Reports & dashboard'), __('Sales, profit, stock value and debts at a glance, plus 50 reports to Excel, PDF or CSV.')],
                ['shield', 'r', __('Staff roles & control'), __('Give each employee only the access they need. Approvals for discounts and credit, and a full audit trail.')],
            ] as [$icon, $tone, $title, $text])
                <article class="card feature reveal">
                    <div class="icon-badge {{ $tone }}">{{ Icons::svg($icon) }}</div>
                    <h3>{{ $title }}</h3>
                    <p>{{ $text }}</p>
                </article>
            @endforeach
        </div>
    </div>
</section>

{{-- Spotlights --}}
<section class="section">
    <div class="container">
        <div class="spot reveal">
            <div class="spot-text">
                <span class="eyebrow">{{ __('Selling') }}</span>
                <h2>{{ __('Fast checkout, even on a busy day') }}</h2>
                <p class="lead">{{ __('The point of sale works in the browser of any phone, tablet or computer. Each sale updates stock and cash immediately.') }}</p>
                <ul class="checks">
                    <li>{{ Icons::svg('check') }}<span>{{ __('Barcode scanning with the phone camera') }}</span></li>
                    <li>{{ Icons::svg('check') }}<span>{{ __('Cash, M-Pesa, Airtel Money, Tigo Pesa, bank and credit — or several at once') }}</span></li>
                    <li>{{ Icons::svg('check') }}<span>{{ __('Thermal or A4 receipts, or send them on WhatsApp') }}</span></li>
                    <li>{{ Icons::svg('check') }}<span>{{ __('Returns, exchanges and cancellations that put stock back correctly') }}</span></li>
                </ul>
            </div>
            <div class="visual">
                <div class="card mini-receipt">
                    <div class="center"><b>DUKA LA NEEMA</b><br><small class="muted">{{ __('Main branch') }}</small></div>
                    <hr>
                    <div class="r"><span>Sukari 1kg × 2</span><span>6,000</span></div>
                    <div class="r"><span>Mafuta ya kupikia 1L</span><span>7,500</span></div>
                    <div class="r"><span>Sabuni ya unga 1kg</span><span>4,500</span></div>
                    <hr>
                    <div class="r"><b>{{ __('Total') }}</b><b>TZS 18,000</b></div>
                    <div class="r"><span>M-Pesa</span><span>18,000</span></div>
                    <hr>
                    <div class="center"><small class="muted">{{ __('Thank you — karibu tena!') }}</small></div>
                </div>
            </div>
        </div>

        <div class="spot rev reveal">
            <div class="spot-text">
                <span class="eyebrow">{{ __('Knowing your numbers') }}</span>
                <h2>{{ __('See your real profit, not just the cash in the drawer') }}</h2>
                <p class="lead">{{ __('Mauzo24 separates sales, cost of goods and expenses, so you know what you actually earn — and who still owes you.') }}</p>
                <ul class="checks">
                    <li>{{ Icons::svg('check') }}<span>{{ __('Gross and net profit for any day, month or year') }}</span></li>
                    <li>{{ Icons::svg('check') }}<span>{{ __('Customer debts and supplier bills with their age') }}</span></li>
                    <li>{{ Icons::svg('check') }}<span>{{ __('Best-selling products and best customers') }}</span></li>
                    <li>{{ Icons::svg('check') }}<span>{{ __('Reports by e-mail every day, week or month') }}</span></li>
                </ul>
            </div>
            <div class="visual">
                <div class="grid grid-2">
                    <div class="card"><small class="muted">{{ __('Gross profit') }}</small><div class="stat-big">32%</div><div class="meter"><span style="width:32%"></span></div></div>
                    <div class="card"><small class="muted">{{ __('Customers owe you') }}</small><div class="stat-big">1.2M</div><small class="muted">{{ __('8 invoices') }}</small></div>
                    <div class="card"><small class="muted">{{ __('Expenses this month') }}</small><div class="stat-big">640K</div><div class="meter"><span style="width:58%"></span></div></div>
                    <div class="card"><small class="muted">{{ __('Low stock') }}</small><div class="stat-big">3</div><small class="muted">{{ __('items to re-order') }}</small></div>
                </div>
            </div>
        </div>

        <div class="spot reveal">
            <div class="spot-text">
                <span class="eyebrow">{{ __('Growing') }}</span>
                <h2>{{ __('One account for all your branches and staff') }}</h2>
                <p class="lead">{{ __('Open a second shop, add your manager and cashiers, and switch between businesses in one click. Each business keeps its own books.') }}</p>
                <ul class="checks">
                    <li>{{ Icons::svg('check') }}<span>{{ __('Ready-made roles: manager, cashier, inventory officer, accountant') }}</span></li>
                    <li>{{ Icons::svg('check') }}<span>{{ __('Approvals for discounts, credit sales and expenses') }}</span></li>
                    <li>{{ Icons::svg('check') }}<span>{{ __('Nothing is deleted: mistakes are reversed and recorded') }}</span></li>
                    <li>{{ Icons::svg('check') }}<span>{{ __('Automatic daily backups of your data') }}</span></li>
                </ul>
            </div>
            <div class="visual">
                <div class="card">
                    @foreach ([[__('Owner'), __('Full access'), 'g'], [__('Manager'), __('Approves discounts and credit'), ''], [__('Cashier'), __('Sells and takes payments'), 'b'], [__('Inventory officer'), __('Receives and counts stock'), 'o']] as [$role, $what, $tone])
                        <div class="contact-item"><div class="icon-badge {{ $tone }}" style="margin:0">{{ Icons::svg('users') }}</div><div><b>{{ $role }}</b><br><span class="muted">{{ $what }}</span></div></div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>

{{-- How it works --}}
<section class="section section-soft">
    <div class="container">
        <div class="section-head reveal">
            <span class="eyebrow">{{ __('Get started in minutes') }}</span>
            <h2>{{ __('Three steps to a better-run business') }}</h2>
        </div>
        <div class="grid grid-3 steps">
            <div class="step card reveal"><h3>{{ __('Create your account') }}</h3><p>{{ __('Register with your phone number. Your business is ready immediately, with a free trial.') }}</p></div>
            <div class="step card reveal"><h3>{{ __('Add your products') }}</h3><p>{{ __('Enter products with their buying and selling prices and the stock you have today.') }}</p></div>
            <div class="step card reveal"><h3>{{ __('Start selling') }}</h3><p>{{ __('Use the point of sale, record expenses and watch the dashboard fill in. We help you on WhatsApp.') }}</p></div>
        </div>
    </div>
</section>

{{-- Pricing preview --}}
@if ($pricing['plans'])
<section class="section" id="pricing">
    <div class="container">
        <div class="section-head reveal">
            <span class="eyebrow">{{ __('Simple pricing') }}</span>
            <h2>{{ __('Plans that grow with your business') }}</h2>
            <p>{{ __('Pay monthly, quarterly or yearly by mobile money or bank. Every plan includes support in Kiswahili and English.') }}</p>
        </div>
        @include('frontend.partials.plans', ['pricing' => $pricing])
        <p class="center mt-3"><a href="{{ route('pricing') }}">{{ __('Compare all plans in detail') }} →</a></p>
    </div>
</section>
@endif

{{-- Resources --}}
<section class="section section-soft">
    <div class="container">
        <div class="section-head reveal">
            <span class="eyebrow">{{ __('Resources') }}</span>
            <h2>{{ __('Practical tips for business owners') }}</h2>
        </div>
        <div class="grid grid-3">
            @foreach ($articles as $a)
                @include('frontend.partials.post-card', ['a' => $a])
            @endforeach
        </div>
    </div>
</section>

{{-- FAQ --}}
<section class="section">
    <div class="container">
        <div class="section-head"><span class="eyebrow">{{ __('Questions') }}</span><h2>{{ __('Frequently asked questions') }}</h2></div>
        @include('frontend.partials.faq', ['items' => [
            [__('Do I need to install anything?'), __('No. Mauzo24 runs in the web browser of your phone, tablet or computer. Sign in from anywhere with your phone number and password.')],
            [__('Can my staff use it in Kiswahili?'), __('Yes. Every screen, receipt and report is available in Kiswahili and English, and each user chooses their own language.')],
            [__('How do I pay for my subscription?'), __('By mobile money or bank transfer. Enter the transaction reference on the Billing page and your plan is activated once the payment is confirmed.')],
            [__('Is my data safe?'), __('Each business only sees its own data, every change is recorded, and the system makes automatic backups every night.')],
            [__('Can I move from my exercise book or Excel?'), __('Yes. Start by entering your products and opening stock — our team can help you on WhatsApp or by phone.')],
        ]])
    </div>
</section>

@include('frontend.partials.cta')
@endsection
