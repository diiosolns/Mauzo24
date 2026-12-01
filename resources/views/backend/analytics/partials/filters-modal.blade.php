{{-- Advanced filters. Submits a GET to the dashboard so every card, chart and list uses the same filters (and the URL can be bookmarked). --}}
<div class="modal fade" id="m24dFilters" tabindex="-1" aria-labelledby="m24dFiltersTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <form class="modal-content" method="GET" action="{{ route('dashboard') }}" data-loading id="m24dFilterForm">
            <div class="modal-header">
                <h5 class="modal-title" id="m24dFiltersTitle">{{ __('Dashboard filters') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="fPeriod">{{ __('Date period') }}</label>
                        <select id="fPeriod" name="period" class="form-select">
                            @foreach (config('analytics.periods') as $value => $label)
                                <option value="{{ $value }}" @selected($filter->period === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="fBusiness">{{ __('Business') }}</label>
                        <select id="fBusiness" name="business" class="form-select" @disabled($businesses->count() < 2)>
                            @foreach ($businesses as $b)
                                <option value="{{ $b->businessid }}" @selected($filter->businessid === $b->businessid)>{{ $b->name }}</option>
                            @endforeach
                        </select>
                        @if ($businesses->count() < 2)<input type="hidden" name="business" value="{{ $filter->businessid }}"><div class="form-note">{{ __('You have access to one business.') }}</div>@endif
                    </div>
                    <div class="col-md-6" data-custom-range>
                        <label class="form-label" for="fFrom">{{ __('From') }}</label>
                        <input type="date" id="fFrom" name="from" class="form-control" value="{{ $filter->from->toDateString() }}" max="{{ now()->toDateString() }}">
                    </div>
                    <div class="col-md-6" data-custom-range>
                        <label class="form-label" for="fTo">{{ __('To') }}</label>
                        <input type="date" id="fTo" name="to" class="form-control" value="{{ $filter->to->toDateString() }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="fCategory">{{ __('Product category') }}</label>
                        <select id="fCategory" name="category" class="form-select">
                            <option value="">{{ __('All categories') }}</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat }}" @selected($filter->category === $cat)>{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="fCustomer">{{ __('Customer / supplier') }}</label>
                        <select id="fCustomer" name="customer" class="form-select" data-search-url="{{ route('dashboard.customers', ['business' => $filter->businessid]) }}">
                            <option value="">{{ __('All customers') }} &amp; {{ __('suppliers') }}</option>
                            @if ($selectedCustomer)<option value="{{ $selectedCustomer->id }}" selected>{{ $selectedCustomer->name }} ({{ $selectedCustomer->type }})</option>@endif
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="fType">{{ __('Transaction type') }}</label>
                        <select id="fType" name="type" class="form-select">
                            @foreach (config('analytics.transaction_types') as $value => $label)
                                <option value="{{ $value }}" @selected($filter->type === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="fPayment">{{ __('Payment status') }}</label>
                        <select id="fPayment" name="payment_status" class="form-select">
                            @foreach (config('analytics.payment_statuses') as $value => $label)
                                <option value="{{ $value }}" @selected($filter->paymentStatus === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <p class="small text-soft mt-3 mb-0">{{ __('Expenses are not linked to customers, categories or credit terms, so they are left out when one of those filters is active. Balances (owed by customers / to suppliers) are shown as of the end of the period; stock figures are current.') }}</p>
            </div>
            <div class="modal-footer">
                <a href="{{ route('dashboard', ['business' => $filter->businessid]) }}" class="btn btn-light">{{ __('Reset') }}</a>
                <button type="submit" class="btn btn-primary">{{ __('Apply filters') }}</button>
            </div>
        </form>
    </div>
</div>
