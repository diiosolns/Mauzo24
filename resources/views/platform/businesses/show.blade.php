@extends('platform.layouts.app')
@section('title', $business->name)
@section('subtitle')
    {{ $business->businessid }} · {{ $typeName ?? 'Type #'.$business->type }} · registered {{ $business->created_at?->format('d M Y') ?? 'before tracking' }}
@endsection
@php $tzs = fn ($v) => 'TZS '.number_format((float) $v, 2); @endphp
@section('actions')
    <div class="d-flex flex-wrap gap-2">
        @can('platform.businesses.manage')
            <a href="{{ route('platform.businesses.edit', $business) }}" class="btn btn-outline-primary"><em class="icon ni ni-edit"></em><span>Edit profile</span></a>
            @if ($business->status === 'Active' || $business->status === '' || $business->status === 'Inactive')
                <form method="POST" action="{{ route('platform.businesses.status', $business) }}" data-confirm="Suspend {{ $business->name }}? Its users will be blocked until reactivated." data-confirm-reason="Reason for suspension (shared with the owner)" data-confirm-button="Suspend">
                    @csrf <input type="hidden" name="action" value="suspend"><button class="btn btn-warning" type="submit">Suspend</button>
                </form>
            @else
                <form method="POST" action="{{ route('platform.businesses.status', $business) }}" data-confirm="Reactivate {{ $business->name }}?" data-confirm-tone="success" data-confirm-button="Reactivate">
                    @csrf <input type="hidden" name="action" value="activate"><button class="btn btn-success" type="submit">Reactivate</button>
                </form>
            @endif
            @if ($business->status !== 'Archived')
                <form method="POST" action="{{ route('platform.businesses.status', $business) }}" data-confirm="Archive {{ $business->name }}? Archived businesses are hidden from their users. Data is kept." data-confirm-reason="Reason for archiving" data-confirm-button="Archive">
                    @csrf <input type="hidden" name="action" value="archive"><button class="btn btn-outline-danger" type="submit">Archive</button>
                </form>
            @endif
        @endcan
    </div>
@endsection

@section('content')
<div class="row g-gs mb-4">
    <div class="col-lg-4">
        <div class="card h-100"><div class="card-body">
            <div class="d-flex justify-content-between mb-2"><h6 class="mb-0">Profile</h6>@include('platform.partials.status', ['status' => $business->status])</div>
            <dl class="row small mb-0">
                <dt class="col-5">Owner</dt><dd class="col-7">@if($business->owner)<a href="{{ route('platform.users.show', $business->owner) }}">{{ $business->owner->name }}</a><br>{{ $business->owner->phone }}@else — @endif</dd>
                <dt class="col-5">Location</dt><dd class="col-7">{{ $business->street }} {{ $business->city }}, {{ $business->country }}</dd>
                <dt class="col-5">Contacts</dt><dd class="col-7">{{ $business->phone ?: '—' }}<br>{{ $business->email ?: '' }}</dd>
                <dt class="col-5">Currency</dt><dd class="col-7">{{ $business->currency }}</dd>
            </dl>
        </div></div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100"><div class="card-body">
            <h6 class="mb-2">Current subscription</h6>
            @if ($current)
                <div class="d-flex align-items-center gap-2 mb-2"><span class="fs-5 fw-bold">{{ $current->plan->name }}</span> @include('platform.partials.status', ['status' => $current->status])</div>
                <dl class="row small mb-2">
                    <dt class="col-5">Cycle</dt><dd class="col-7">{{ $current->billing_cycle ? ucfirst($current->billing_cycle) : ($current->status === 'trial' ? 'Free trial' : '—') }}</dd>
                    <dt class="col-5">Price</dt><dd class="col-7">{{ $tzs($current->amount) }}</dd>
                    <dt class="col-5">Period</dt><dd class="col-7">{{ $current->starts_at?->format('d M Y') }} → {{ $current->ends_at?->format('d M Y') ?? 'no expiry' }}</dd>
                    @if ($current->grace_ends_at)<dt class="col-5">Grace until</dt><dd class="col-7">{{ $current->grace_ends_at->format('d M Y') }}</dd>@endif
                    @if ($current->scheduledPrice)<dt class="col-5">Scheduled</dt><dd class="col-7">Downgrade to {{ $current->scheduledPrice->plan->name }} at renewal</dd>@endif
                </dl>
                <a href="{{ route('platform.subscriptions.show', $current) }}" class="btn btn-sm btn-outline-primary">Manage subscription</a>
            @else
                @include('platform.partials.empty', ['icon' => 'ni-repeat', 'title' => 'No subscription', 'text' => 'Assign a plan below or run mauzo:platform-setup to grandfather legacy businesses.'])
            @endif
            @if ($pending)
                <div class="alert alert-warning small mt-3 mb-0">Pending request: <strong>{{ $pending->plan->name }}</strong> ({{ $pending->billing_cycle }}). <a href="{{ route('platform.subscriptions.show', $pending) }}">Review</a></div>
            @endif
        </div></div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100"><div class="card-body">
            <h6 class="mb-2">Usage (aggregates only)</h6>
            @if ($usage)
                <div class="row g-2 small">
                    @foreach (['members' => 'Users', 'products' => 'Products', 'customers' => 'Customers', 'transactions' => 'Transactions', 'transactions_30d' => 'Transactions (30d)', 'expenses' => 'Expenses', 'bank_accounts' => 'Bank accounts', 'wakala_agents' => 'Wakala agents', 'assets' => 'Assets'] as $key => $label)
                        <div class="col-6 d-flex justify-content-between border-bottom py-1"><span class="text-soft">{{ $label }}</span><span class="fw-bold">{{ number_format($usage[$key]) }}</span></div>
                    @endforeach
                </div>
                <div class="small text-soft mt-2">Last transaction: {{ $usage['last_transaction_at'] ? \Carbon\Carbon::parse($usage['last_transaction_at'])->diffForHumans() : 'never' }} · Last login: {{ $usage['last_login_at'] ? \Carbon\Carbon::parse($usage['last_login_at'])->diffForHumans() : 'unknown' }}</div>
                <div class="small text-soft mt-1"><em class="icon ni ni-lock"></em> Individual sales, customers and financial records are not visible on the platform.</div>
            @else
                <p class="small text-soft">You do not have permission to view usage statistics.</p>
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
                <div class="card"><div class="card-header"><h6 class="mb-0">Members</h6></div>
                    <div class="table-responsive"><table class="table mb-0">
                        <thead class="table-light"><tr><th>Name</th><th>Phone</th><th>Role here</th><th>Membership</th><th>Account</th></tr></thead>
                        <tbody>
                        @forelse ($members as $m)
                            <tr>
                                <td>@if($m->user)<a href="{{ route('platform.users.show', $m->user) }}">{{ $m->user->name }}</a>@else #{{ $m->user_id }} @endif</td>
                                <td>{{ $m->user?->phone }}</td><td>{{ $m->role }}</td>
                                <td>@include('platform.partials.status', ['status' => $m->status])</td>
                                <td>@include('platform.partials.status', ['status' => $m->user?->status ?? 'Active'])</td>
                            </tr>
                        @empty
                            <tr><td colspan="5">@include('platform.partials.empty', ['title' => 'No members recorded'])</td></tr>
                        @endforelse
                        @foreach ($legacyUsers as $u)
                            <tr class="text-soft"><td><a href="{{ route('platform.users.show', $u) }}">{{ $u->name }}</a></td><td>{{ $u->phone }}</td><td>{{ $u->role }}</td><td colspan="2" class="small">Active pointer only (no membership)</td></tr>
                        @endforeach
                        </tbody>
                    </table></div>
                </div>
            </div>
            <div class="col-lg-4">
                @can('platform.businesses.manage')
                <form method="POST" action="{{ route('platform.businesses.transfer', $business) }}" class="card" data-confirm="Transfer ownership of {{ $business->name }}? The new owner gets full control." data-confirm-tone="primary" data-confirm-button="Transfer">
                    @csrf
                    <div class="card-body">
                        <h6>Transfer ownership</h6>
                        <div class="mb-2"><label class="form-label small" for="new_owner_phone">New owner's phone (registered user)</label><input id="new_owner_phone" name="new_owner_phone" class="form-control" required></div>
                        <div class="mb-2"><label class="form-label small" for="transfer_reason">Reason</label><input id="transfer_reason" name="reason" class="form-control" required maxlength="500"></div>
                        <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="keep_previous" value="1" id="keep_previous" checked><label class="form-check-label small" for="keep_previous">Keep current owner as a Worker</label></div>
                        <button class="btn btn-primary w-100" type="submit">Transfer ownership</button>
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
                        <h6>Assign / change plan</h6>
                        <p class="small text-soft">Creates an invoice. Upgrades are credited with unused days; cheaper plans are scheduled for the next renewal.</p>
                        <div class="mb-2"><label class="form-label small" for="plan_price_id">Plan &amp; cycle</label>
                            <select name="plan_price_id" id="plan_price_id" class="form-select" required>
                                @foreach ($prices as $pr)<option value="{{ $pr->id }}">{{ $pr->label() }}</option>@endforeach
                            </select></div>
                        <div class="mb-2"><label class="form-label small" for="notes">Notes</label><input name="notes" id="notes" class="form-control" maxlength="500"></div>
                        <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="approve_now" value="1" id="approve_now"><label class="form-check-label small" for="approve_now">Approve immediately (activate before payment)</label></div>
                        <button class="btn btn-primary w-100" type="submit">Create subscription</button>
                    </div>
                </form>
                @if (!$current)
                <form method="POST" action="{{ route('platform.subscriptions.trial') }}" class="mt-3" data-confirm="Start a free trial for {{ $business->name }}?" data-confirm-tone="primary">
                    @csrf <input type="hidden" name="businessid" value="{{ $business->businessid }}">
                    <button class="btn btn-outline-primary w-100" type="submit">Start free trial</button>
                </form>
                @endif
            </div>
            @endcan
            <div class="col-lg-8">
                <div class="card mb-3"><div class="card-header"><h6 class="mb-0">Subscriptions</h6></div>
                    <div class="table-responsive"><table class="table mb-0 small">
                        <thead class="table-light"><tr><th>#</th><th>Plan</th><th>Status</th><th>Period</th><th>Amount</th></tr></thead>
                        <tbody>@forelse ($subscriptions as $s)
                            <tr><td><a href="{{ route('platform.subscriptions.show', $s) }}">#{{ $s->id }}</a></td><td>{{ $s->plan->name }} <span class="text-soft">{{ $s->billing_cycle }}</span></td><td>@include('platform.partials.status', ['status' => $s->status])</td>
                                <td>{{ $s->starts_at?->format('d M Y') ?? '—' }} → {{ $s->ends_at?->format('d M Y') ?? '—' }}</td><td>{{ $tzs($s->amount) }}</td></tr>
                        @empty <tr><td colspan="5">@include('platform.partials.empty', ['title' => 'No subscription history'])</td></tr> @endforelse</tbody>
                    </table></div>
                </div>
                <div class="card mb-3"><div class="card-header"><h6 class="mb-0">Invoices</h6></div>
                    <div class="table-responsive"><table class="table mb-0 small">
                        <thead class="table-light"><tr><th>Invoice</th><th>Type</th><th>Amount</th><th>Paid</th><th>Status</th><th>Due</th></tr></thead>
                        <tbody>@forelse ($invoices as $i)
                            <tr><td><a href="{{ route('platform.invoices.show', $i) }}">{{ $i->invoice_number }}</a></td><td>{{ $i->kind }}</td><td>{{ $tzs($i->amount) }}</td><td>{{ $tzs($i->amount_paid) }}</td><td>@include('platform.partials.status', ['status' => $i->status])</td><td>{{ $i->due_at?->format('d M Y') }}</td></tr>
                        @empty <tr><td colspan="6">@include('platform.partials.empty', ['title' => 'No invoices'])</td></tr> @endforelse</tbody>
                    </table></div>
                </div>
                <div class="card"><div class="card-header"><h6 class="mb-0">Payments</h6></div>
                    <div class="table-responsive"><table class="table mb-0 small">
                        <thead class="table-light"><tr><th>Reference</th><th>Method</th><th>Provider ref</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
                        <tbody>@forelse ($payments as $p)
                            <tr><td><a href="{{ route('platform.payments.show', $p) }}">{{ $p->reference }}</a></td><td>{{ config('platform.payment_methods.'.$p->method, $p->method) }}</td><td>{{ $p->provider_reference }}</td><td>{{ $tzs($p->amount) }}</td><td>@include('platform.partials.status', ['status' => $p->status])</td><td>{{ $p->paid_at?->format('d M Y') }}</td></tr>
                        @empty <tr><td colspan="6">@include('platform.partials.empty', ['title' => 'No payments'])</td></tr> @endforelse</tbody>
                    </table></div>
                </div>
            </div>
        </div>
    </div>

    <div class="tab-pane fade" id="tab-history" role="tabpanel">
        <div class="row g-gs">
            <div class="col-lg-6"><div class="card"><div class="card-header"><h6 class="mb-0">Business status</h6></div>
                <ul class="list-group list-group-flush">
                    @forelse ($statusHistory as $h)
                        <li class="list-group-item small"><div class="d-flex justify-content-between"><span>{{ $h->from_status ?: 'new' }} → <strong>{{ $h->to_status }}</strong></span><span class="text-soft">{{ $h->created_at?->format('d M Y H:i') }}</span></div>
                            @if($h->reason)<div class="text-soft">{{ $h->reason }}</div>@endif<div class="text-soft">by {{ $h->actor?->name ?? 'system' }}</div></li>
                    @empty <li class="list-group-item">@include('platform.partials.empty', ['title' => 'No status changes recorded'])</li> @endforelse
                </ul></div></div>
            <div class="col-lg-6"><div class="card"><div class="card-header"><h6 class="mb-0">Subscription events</h6></div>
                <ul class="list-group list-group-flush">
                    @forelse ($events as $e)
                        <li class="list-group-item small"><div class="d-flex justify-content-between"><span class="fw-medium">{{ str_replace('_', ' ', $e->event) }}</span><span class="text-soft">{{ $e->created_at?->format('d M Y H:i') }}</span></div>
                            <div class="text-soft">{{ $e->from_status ?? '—' }} → {{ $e->to_status ?? '—' }} · {{ $e->toPlan?->name }} · by {{ $e->actor?->name ?? 'system' }}</div>@if($e->notes)<div>{{ $e->notes }}</div>@endif</li>
                    @empty <li class="list-group-item">@include('platform.partials.empty', ['title' => 'No subscription events'])</li> @endforelse
                </ul></div></div>
        </div>
    </div>

    <div class="tab-pane fade" id="tab-activity" role="tabpanel">
        <div class="card">
            @can('platform.audit.view')
            <div class="table-responsive"><table class="table mb-0 small">
                <thead class="table-light"><tr><th>Time</th><th>Event</th><th>User</th><th>Subject</th><th>IP</th></tr></thead>
                <tbody>@forelse ($activity as $a)
                    <tr><td>{{ $a->created_at?->format('d M Y H:i') }}</td><td>{{ $a->event }}</td><td>{{ $a->user_id ? '#'.$a->user_id : 'system' }}</td><td>{{ $a->auditable_type ? class_basename($a->auditable_type).'#'.$a->auditable_id : '' }}</td><td>{{ $a->ip_address }}</td></tr>
                @empty <tr><td colspan="5">@include('platform.partials.empty', ['icon' => 'ni-activity', 'title' => 'No audit entries for this business'])</td></tr> @endforelse</tbody>
            </table></div>
            <div class="card-body">{{ $activity->links() }}</div>
            @else
            <div class="card-body small text-soft">You do not have permission to view audit history.</div>
            @endcan
        </div>
    </div>
</div>
@endsection
