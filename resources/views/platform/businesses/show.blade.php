@extends('platform.layouts.app')
@section('title', $business->name)
@section('subtitle')
    {{ $business->businessid }} · {{ $typeName ?? __('Type #').$business->type }} {{ __('· registered') }} {{ \App\Support\Prefs::date($business->created_at) ?? 'before tracking' }}
@endsection
@php $tzs = fn ($v) => 'TZS '.number_format((float) $v, 2); @endphp
@section('actions')
    <div class="d-flex flex-wrap gap-2">
        @can('platform.businesses.manage')
            <a href="{{ route('platform.businesses.edit', $business) }}" class="btn btn-outline-primary"><em class="icon ni ni-edit"></em><span>{{ __('Edit profile') }}</span></a>
            @if ($business->status === 'Active' || $business->status === '' || $business->status === 'Inactive')
                <form method="POST" action="{{ route('platform.businesses.status', $business) }}" data-confirm="{{ __('Suspend :v1? Its users will be blocked until reactivated.', ['v1' => $business->name]) }}" data-confirm-reason="{{ __('Reason for suspension (shared with the owner)') }}" data-confirm-button="{{ __('Suspend') }}">
                    @csrf <input type="hidden" name="action" value="suspend"><button class="btn btn-warning" type="submit">{{ __('Suspend') }}</button>
                </form>
            @else
                <form method="POST" action="{{ route('platform.businesses.status', $business) }}" data-confirm="{{ __('Reactivate :v1?', ['v1' => $business->name]) }}" data-confirm-tone="success" data-confirm-button="{{ __('Reactivate') }}">
                    @csrf <input type="hidden" name="action" value="activate"><button class="btn btn-success" type="submit">{{ __('Reactivate') }}</button>
                </form>
            @endif
            @if ($business->status !== 'Archived')
                <form method="POST" action="{{ route('platform.businesses.status', $business) }}" data-confirm="{{ __('Archive :v1? Archived businesses are hidden from their users. Data is kept.', ['v1' => $business->name]) }}" data-confirm-reason="{{ __('Reason for archiving') }}" data-confirm-button="{{ __('Archive') }}">
                    @csrf <input type="hidden" name="action" value="archive"><button class="btn btn-outline-danger" type="submit">{{ __('Archive') }}</button>
                </form>
            @endif
        @endcan
    </div>
@endsection

@section('content')
<div class="row g-gs mb-4">
    <div class="col-lg-4">
        <div class="card h-100"><div class="card-body">
            <div class="d-flex justify-content-between mb-2"><h6 class="mb-0">{{ __('Profile') }}</h6>@include('platform.partials.status', ['status' => $business->status])</div>
            <dl class="row small mb-0">
                <dt class="col-5">{{ __('Owner') }}</dt><dd class="col-7">@if($business->owner)<a href="{{ route('platform.users.show', $business->owner) }}">{{ $business->owner->name }}</a><br>{{ $business->owner->phone }}@else — @endif</dd>
                <dt class="col-5">{{ __('Location') }}</dt><dd class="col-7">{{ $business->street }} {{ $business->city }}, {{ $business->country }}</dd>
                <dt class="col-5">{{ __('Contacts') }}</dt><dd class="col-7">{{ $business->phone ?: '—' }}<br>{{ $business->email ?: '' }}</dd>
                <dt class="col-5">{{ __('Currency') }}</dt><dd class="col-7">{{ $business->currency }}</dd>
            </dl>
        </div></div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100"><div class="card-body">
            <h6 class="mb-2">{{ __('Current subscription') }}</h6>
            @if ($current)
                <div class="d-flex align-items-center gap-2 mb-2"><span class="fs-5 fw-bold">{{ $current->plan->name }}</span> @include('platform.partials.status', ['status' => $current->status])</div>
                <dl class="row small mb-2">
                    <dt class="col-5">{{ __('Cycle') }}</dt><dd class="col-7">{{ $current->billing_cycle ? ucfirst($current->billing_cycle) : ($current->status === 'trial' ? __('Free trial') : '—') }}</dd>
                    <dt class="col-5">{{ __('Price') }}</dt><dd class="col-7">{{ $tzs($current->amount) }}</dd>
                    <dt class="col-5">{{ __('Period') }}</dt><dd class="col-7">{{ \App\Support\Prefs::date($current->starts_at) }} → {{ \App\Support\Prefs::date($current->ends_at) ?? 'no expiry' }}</dd>
                    @if ($current->grace_ends_at)<dt class="col-5">{{ __('Grace until') }}</dt><dd class="col-7">{{ \App\Support\Prefs::date($current->grace_ends_at) }}</dd>@endif
                    @if ($current->scheduledPrice)<dt class="col-5">{{ __('Scheduled') }}</dt><dd class="col-7">{{ __('Downgrade to') }} {{ $current->scheduledPrice->plan->name }} {{ __('at renewal') }}</dd>@endif
                </dl>
                <a href="{{ route('platform.subscriptions.show', $current) }}" class="btn btn-sm btn-outline-primary">{{ __('Manage subscription') }}</a>
            @else
                @include('platform.partials.empty', ['icon' => 'ni-repeat', 'title' => __('No subscription'), 'text' => __('Assign a plan below or run mauzo:platform-setup to grandfather legacy businesses.')])
            @endif
            @if ($pending)
                <div class="alert alert-warning small mt-3 mb-0">{{ __('Pending request:') }} <strong>{{ $pending->plan->name }}</strong> ({{ $pending->billing_cycle }}). <a href="{{ route('platform.subscriptions.show', $pending) }}">{{ __('Review') }}</a></div>
            @endif
        </div></div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100"><div class="card-body">
            <h6 class="mb-2">{{ __('Usage (aggregates only)') }}</h6>
            @if ($usage)
                <div class="row g-2 small">
                    @foreach (['members' => 'Users', 'products' => 'Products', 'customers' => 'Customers', 'transactions' => 'Transactions', 'transactions_30d' => 'Transactions (30d)', 'expenses' => 'Expenses', 'bank_accounts' => 'Bank accounts', 'wakala_agents' => 'Wakala agents', 'assets' => 'Assets'] as $key => $label)
                        <div class="col-6 d-flex justify-content-between border-bottom py-1"><span class="text-soft">{{ $label }}</span><span class="fw-bold">{{ \App\Support\Prefs::number($usage[$key]) }}</span></div>
                    @endforeach
                </div>
                <div class="small text-soft mt-2">{{ __('Last transaction:') }} {{ $usage['last_transaction_at'] ? \Carbon\Carbon::parse($usage['last_transaction_at'])->diffForHumans() : 'never' }} {{ __('· Last login:') }} {{ $usage['last_login_at'] ? \Carbon\Carbon::parse($usage['last_login_at'])->diffForHumans() : 'unknown' }}</div>
                <div class="small text-soft mt-1"><em class="icon ni ni-lock"></em> {{ __('Individual sales, customers and financial records are not visible on the platform.') }}</div>
            @else
                <p class="small text-soft">{{ __('You do not have permission to view usage statistics.') }}</p>
            @endif
        </div></div>
    </div>
</div>

<ul class="nav nav-tabs mb-3" role="tablist">
    @foreach (['users' => 'Users', 'billing' => 'Subscription & billing', 'history' => 'Status history', 'activity' => 'Activity & audit'] as $id => $label)
        <li class="nav-item" role="presentation"><button class="nav-link {{ $loop->first ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tab-{{ $id }}" type="button" role="tab">{{ $label }}</button></li>
    @endforeach
</ul>
<div class="tab-content">
    <div class="tab-pane fade show active" id="tab-users" role="tabpanel">
        <div class="row g-gs">
            <div class="col-lg-8">
                <div class="card"><div class="card-header"><h6 class="mb-0">{{ __('Members') }}</h6></div>
                    <div class="table-responsive"><table class="table mb-0">
                        <thead class="table-light"><tr><th>{{ __('Name') }}</th><th>{{ __('Phone') }}</th><th>{{ __('Role here') }}</th><th>{{ __('Membership') }}</th><th>{{ __('Account') }}</th></tr></thead>
                        <tbody>
                        @forelse ($members as $m)
                            <tr>
                                <td>@if($m->user)<a href="{{ route('platform.users.show', $m->user) }}">{{ $m->user->name }}</a>@else #{{ $m->user_id }} @endif</td>
                                <td>{{ $m->user?->phone }}</td><td>{{ __((string) $m->role) }}</td>
                                <td>@include('platform.partials.status', ['status' => $m->status])</td>
                                <td>@include('platform.partials.status', ['status' => $m->user?->status ?? 'Active'])</td>
                            </tr>
                        @empty
                            <tr><td colspan="5">@include('platform.partials.empty', ['title' => __('No members recorded')])</td></tr>
                        @endforelse
                        @foreach ($legacyUsers as $u)
                            <tr class="text-soft"><td><a href="{{ route('platform.users.show', $u) }}">{{ $u->name }}</a></td><td>{{ $u->phone }}</td><td>{{ __((string) $u->role) }}</td><td colspan="2" class="small">{{ __('Active pointer only (no membership)') }}</td></tr>
                        @endforeach
                        </tbody>
                    </table></div>
                </div>
            </div>
            <div class="col-lg-4">
                @can('platform.businesses.manage')
                <form method="POST" action="{{ route('platform.businesses.transfer', $business) }}" class="card" data-confirm="{{ __('Transfer ownership of :v1? The new owner gets full control.', ['v1' => $business->name]) }}" data-confirm-tone="primary" data-confirm-button="{{ __('Transfer') }}">
                    @csrf
                    <div class="card-body">
                        <h6>{{ __('Transfer ownership') }}</h6>
                        <div class="mb-2"><label class="form-label small" for="new_owner_phone">{{ __('New owner\'s phone (registered user)') }}</label><input id="new_owner_phone" name="new_owner_phone" class="form-control" required></div>
                        <div class="mb-2"><label class="form-label small" for="transfer_reason">{{ __('Reason') }}</label><input id="transfer_reason" name="reason" class="form-control" required maxlength="500"></div>
                        <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="keep_previous" value="1" id="keep_previous" checked><label class="form-check-label small" for="keep_previous">{{ __('Keep current owner as a Worker') }}</label></div>
                        <button class="btn btn-primary w-100" type="submit">{{ __('Transfer ownership') }}</button>
                    </div>
                </form>
                @endcan
            </div>
        </div>
    </div>

    <div class="tab-pane fade" id="tab-billing" role="tabpanel">
        <div class="row g-gs">
            @can('platform.subscriptions.manage')
            <div class="col-lg-4">
                <form method="POST" action="{{ route('platform.subscriptions.store') }}" class="card">
                    @csrf <input type="hidden" name="businessid" value="{{ $business->businessid }}">
                    <div class="card-body">
                        <h6>{{ __('Assign / change plan') }}</h6>
                        <p class="small text-soft">{{ __('Creates an invoice. Upgrades are credited with unused days; cheaper plans are scheduled for the next renewal.') }}</p>
                        <div class="mb-2"><label class="form-label small" for="plan_price_id">{{ __('Plan') }} &amp; {{ __('cycle') }}</label>
                            <select name="plan_price_id" id="plan_price_id" class="form-select" required>
                                @foreach ($prices as $pr)<option value="{{ $pr->id }}">{{ $pr->label() }}</option>@endforeach
                            </select></div>
                        <div class="mb-2"><label class="form-label small" for="notes">{{ __('Notes') }}</label><input name="notes" id="notes" class="form-control" maxlength="500"></div>
                        <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="approve_now" value="1" id="approve_now"><label class="form-check-label small" for="approve_now">{{ __('Approve immediately (activate before payment)') }}</label></div>
                        <button class="btn btn-primary w-100" type="submit">{{ __('Create subscription') }}</button>
                    </div>
                </form>
                @if (!$current)
                <form method="POST" action="{{ route('platform.subscriptions.trial') }}" class="mt-3" data-confirm="{{ __('Start a free trial for :v1?', ['v1' => $business->name]) }}" data-confirm-tone="primary">
                    @csrf <input type="hidden" name="businessid" value="{{ $business->businessid }}">
                    <button class="btn btn-outline-primary w-100" type="submit">{{ __('Start free trial') }}</button>
                </form>
                @endif
            </div>
            @endcan
            <div class="col-lg-8">
                <div class="card mb-3"><div class="card-header"><h6 class="mb-0">{{ __('Subscriptions') }}</h6></div>
                    <div class="table-responsive"><table class="table mb-0 small">
                        <thead class="table-light"><tr><th>#</th><th>{{ __('Plan') }}</th><th>{{ __('Status') }}</th><th>{{ __('Period') }}</th><th>{{ __('Amount') }}</th></tr></thead>
                        <tbody>@forelse ($subscriptions as $s)
                            <tr><td><a href="{{ route('platform.subscriptions.show', $s) }}">#{{ $s->id }}</a></td><td>{{ $s->plan->name }} <span class="text-soft">{{ $s->billing_cycle }}</span></td><td>@include('platform.partials.status', ['status' => $s->status])</td>
                                <td>{{ \App\Support\Prefs::date($s->starts_at) ?? '—' }} → {{ \App\Support\Prefs::date($s->ends_at) ?? '—' }}</td><td>{{ $tzs($s->amount) }}</td></tr>
                        @empty <tr><td colspan="5">@include('platform.partials.empty', ['title' => __('No subscription history')])</td></tr> @endforelse</tbody>
                    </table></div>
                </div>
                <div class="card mb-3"><div class="card-header"><h6 class="mb-0">{{ __('Invoices') }}</h6></div>
                    <div class="table-responsive"><table class="table mb-0 small">
                        <thead class="table-light"><tr><th>{{ __('Invoice') }}</th><th>{{ __('Type') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Paid') }}</th><th>{{ __('Status') }}</th><th>{{ __('Due') }}</th></tr></thead>
                        <tbody>@forelse ($invoices as $i)
                            <tr><td><a href="{{ route('platform.invoices.show', $i) }}">{{ $i->invoice_number }}</a></td><td>{{ $i->kind }}</td><td>{{ $tzs($i->amount) }}</td><td>{{ $tzs($i->amount_paid) }}</td><td>@include('platform.partials.status', ['status' => $i->status])</td><td>{{ \App\Support\Prefs::date($i->due_at) }}</td></tr>
                        @empty <tr><td colspan="6">@include('platform.partials.empty', ['title' => __('No invoices')])</td></tr> @endforelse</tbody>
                    </table></div>
                </div>
                <div class="card"><div class="card-header"><h6 class="mb-0">{{ __('Payments') }}</h6></div>
                    <div class="table-responsive"><table class="table mb-0 small">
                        <thead class="table-light"><tr><th>{{ __('Reference') }}</th><th>{{ __('Method') }}</th><th>{{ __('Provider ref') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Status') }}</th><th>{{ __('Date') }}</th></tr></thead>
                        <tbody>@forelse ($payments as $p)
                            <tr><td><a href="{{ route('platform.payments.show', $p) }}">{{ $p->reference }}</a></td><td>{{ config('platform.payment_methods.'.$p->method, $p->method) }}</td><td>{{ $p->provider_reference }}</td><td>{{ $tzs($p->amount) }}</td><td>@include('platform.partials.status', ['status' => $p->status])</td><td>{{ \App\Support\Prefs::date($p->paid_at) }}</td></tr>
                        @empty <tr><td colspan="6">@include('platform.partials.empty', ['title' => __('No payments')])</td></tr> @endforelse</tbody>
                    </table></div>
                </div>
            </div>
        </div>
    </div>

    <div class="tab-pane fade" id="tab-history" role="tabpanel">
        <div class="row g-gs">
            <div class="col-lg-6"><div class="card"><div class="card-header"><h6 class="mb-0">{{ __('Business status') }}</h6></div>
                <ul class="list-group list-group-flush">
                    @forelse ($statusHistory as $h)
                        <li class="list-group-item small"><div class="d-flex justify-content-between"><span>{{ $h->from_status ?: 'new' }} → <strong>{{ $h->to_status }}</strong></span><span class="text-soft">{{ \App\Support\Prefs::datetime($h->created_at) }}</span></div>
                            @if($h->reason)<div class="text-soft">{{ $h->reason }}</div>@endif<div class="text-soft">{{ __('by') }} {{ $h->actor?->name ?? 'system' }}</div></li>
                    @empty <li class="list-group-item">@include('platform.partials.empty', ['title' => __('No status changes recorded')])</li> @endforelse
                </ul></div></div>
            <div class="col-lg-6"><div class="card"><div class="card-header"><h6 class="mb-0">{{ __('Subscription events') }}</h6></div>
                <ul class="list-group list-group-flush">
                    @forelse ($events as $e)
                        <li class="list-group-item small"><div class="d-flex justify-content-between"><span class="fw-medium">{{ str_replace('_', ' ', $e->event) }}</span><span class="text-soft">{{ \App\Support\Prefs::datetime($e->created_at) }}</span></div>
                            <div class="text-soft">{{ $e->from_status ?? '—' }} → {{ $e->to_status ?? '—' }} · {{ $e->toPlan?->name }} {{ __('· by') }} {{ $e->actor?->name ?? 'system' }}</div>@if($e->notes)<div>{{ $e->notes }}</div>@endif</li>
                    @empty <li class="list-group-item">@include('platform.partials.empty', ['title' => __('No subscription events')])</li> @endforelse
                </ul></div></div>
        </div>
    </div>

    <div class="tab-pane fade" id="tab-activity" role="tabpanel">
        <div class="card">
            @can('platform.audit.view')
            <div class="table-responsive"><table class="table mb-0 small">
                <thead class="table-light"><tr><th>{{ __('Time') }}</th><th>{{ __('Event') }}</th><th>{{ __('User') }}</th><th>{{ __('Subject') }}</th><th>{{ __('IP') }}</th></tr></thead>
                <tbody>@forelse ($activity as $a)
                    <tr><td>{{ \App\Support\Prefs::datetime($a->created_at) }}</td><td>{{ $a->event }}</td><td>{{ $a->user_id ? '#'.$a->user_id : 'system' }}</td><td>{{ $a->auditable_type ? class_basename($a->auditable_type).'#'.$a->auditable_id : '' }}</td><td>{{ $a->ip_address }}</td></tr>
                @empty <tr><td colspan="5">@include('platform.partials.empty', ['icon' => 'ni-activity', 'title' => __('No audit entries for this business')])</td></tr> @endforelse</tbody>
            </table></div>
            <div class="card-body">{{ $activity->links() }}</div>
            @else
            <div class="card-body small text-soft">{{ __('You do not have permission to view audit history.') }}</div>
            @endcan
        </div>
    </div>
</div>
@endsection
