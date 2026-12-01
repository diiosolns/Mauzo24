<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\BusinessProfileRequest;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\BusinessType;
use App\Models\Country;
use App\Models\Platform\BusinessSubscription;
use App\Models\Platform\PaymentTransaction;
use App\Models\Platform\SubscriptionEvent;
use App\Models\Platform\SubscriptionInvoice;
use App\Models\Platform\SubscriptionPlanPrice;
use App\Models\User;
use App\Services\Platform\BusinessAdministration;
use App\Services\Platform\PlatformMetrics;
use App\Services\Subscriptions\SubscriptionService;
use Illuminate\Http\Request;
use RuntimeException;

class BusinessController extends Controller
{
    public function __construct(private BusinessAdministration $admin) {}

    public function index(Request $request, PlatformMetrics $metrics)
    {
        $q = Business::query()->with('owner');

        if ($term = trim((string) $request->query('q'))) {
            $q->where(function ($w) use ($term) {
                $like = '%'.$term.'%';
                $w->where('name', 'like', $like)->orWhere('businessid', 'like', $like)->orWhere('phone', 'like', $like)
                    ->orWhere('email', 'like', $like)->orWhere('city', 'like', $like)
                    ->orWhereIn('userid', User::where('name', 'like', $like)->orWhere('phone', 'like', $like)->select('id'));
            });
        }
        if ($status = $request->query('status')) {
            $q->where('status', $status);
        }
        $currentIds = $metrics->currentSubscriptionIds();
        if ($sub = $request->query('subscription')) {
            $q->whereIn('businessid', BusinessSubscription::whereIn('id', $currentIds)->where('status', $sub)->select('businessid'));
        }
        if ($plan = $request->query('plan')) {
            $q->whereIn('businessid', BusinessSubscription::whereIn('id', $currentIds)->where('plan_id', $plan)->select('businessid'));
        }

        $sort = in_array($request->query('sort'), ['name', 'created_at', 'businessid'], true) ? $request->query('sort') : 'created_at';
        $businesses = $q->orderBy($sort, $sort === 'name' ? 'asc' : 'desc')->orderByDesc('id')->paginate(20)->withQueryString();
        $subscriptions = BusinessSubscription::with('plan')->whereIn('id', $currentIds)
            ->whereIn('businessid', $businesses->pluck('businessid'))->get()->keyBy('businessid');

        return view('platform.businesses.index', [
            'businesses' => $businesses,
            'subscriptions' => $subscriptions,
            'plans' => \App\Models\Platform\SubscriptionPlan::orderBy('sort_order')->get(),
        ]);
    }

    public function create()
    {
        return view('platform.businesses.form', [
            'business' => new Business(['country' => 'Tanzania', 'city' => 'Dar es Salaam', 'currency' => 'TZS', 'type' => 2]),
            'types' => BusinessType::orderBy('type')->get(),
            'countries' => Country::orderBy('name')->get(),
        ]);
    }

    public function store(BusinessProfileRequest $request)
    {
        $ownerId = $request->owner_mode === 'existing' ? User::where('phone', $request->owner_phone)->orderBy('id')->value('id') : null;
        $newOwner = $request->owner_mode === 'new' ? [
            'name' => $request->owner_name, 'phone' => $request->new_owner_phone,
            'email' => $request->owner_email, 'password' => $request->owner_password,
        ] : null;

        $business = $this->admin->register($request->businessData(), $ownerId, $newOwner, $request->user(), $request->boolean('start_trial', true));

        return redirect()->route('platform.businesses.show', $business)->with('success', __('Business :v1 registered.', ['v1' => $business->businessid]));
    }

    public function show(Business $business, SubscriptionService $subs)
    {
        $bid = $business->businessid;
        $memberIds = BusinessMembership::where('businessid', $bid)->pluck('user_id');

        return view('platform.businesses.show', [
            'business' => $business->load('owner'),
            'members' => BusinessMembership::with('user')->where('businessid', $bid)->orderByRaw("CASE WHEN role = 'Owner' THEN 0 ELSE 1 END")->get(),
            'legacyUsers' => User::where('businessid', $bid)->whereNotIn('id', $memberIds)->get(),
            'current' => $subs->current($bid),
            'pending' => $subs->pending($bid),
            'subscriptions' => BusinessSubscription::with('plan')->where('businessid', $bid)->latest('id')->get(),
            'invoices' => SubscriptionInvoice::where('businessid', $bid)->latest('id')->limit(20)->get(),
            'payments' => PaymentTransaction::where('businessid', $bid)->latest('id')->limit(20)->get(),
            'events' => SubscriptionEvent::with(['actor', 'toPlan'])->where('businessid', $bid)->latest('id')->limit(30)->get(),
            'statusHistory' => $business->statusHistory()->with('actor')->latest('id')->get(),
            'activity' => AuditLog::where('businessid', $bid)->latest('id')->paginate(15, ['*'], 'activity')->withQueryString(),
            'usage' => auth()->user() && app(\App\Services\Platform\PlatformAccess::class)->can(auth()->user(), 'businesses.usage') ? $this->admin->usage($business) : null,
            'prices' => SubscriptionPlanPrice::with('plan')->where('is_active', true)->whereHas('plan', fn ($p) => $p->where('is_active', true))->get()->sortBy(fn ($p) => [$p->plan->sort_order, $p->months]),
            'typeName' => BusinessType::find($business->type)?->type,
        ]);
    }

    public function edit(Business $business)
    {
        return view('platform.businesses.form', [
            'business' => $business,
            'types' => BusinessType::orderBy('type')->get(),
            'countries' => Country::orderBy('name')->get(),
        ]);
    }

    public function update(BusinessProfileRequest $request, Business $business)
    {
        $old = $business->only(array_keys($request->businessData()));
        $business->update($request->businessData());
        app(\App\Services\Audit\AuditLogger::class)->log('platform.business_updated', $business, $old, $business->only(array_keys($old)),
            businessid: $business->businessid, userId: $request->user()->id);

        return redirect()->route('platform.businesses.show', $business)->with('success', __('Business profile updated.'));
    }

    public function status(Request $request, Business $business)
    {
        $data = $request->validate([
            'action' => ['required', 'in:activate,suspend,archive'],
            'reason' => ['nullable', 'string', 'max:500', 'required_unless:action,activate'],
        ]);

        try {
            $this->admin->changeStatus($business, $data['action'], $data['reason'] ?? null, $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Business is now :v1.', ['v1' => strtolower($business->fresh()->status)]));
    }

    public function transfer(Request $request, Business $business)
    {
        $data = $request->validate([
            'new_owner_phone' => ['required', 'string', 'exists:users,phone'],
            'keep_previous' => ['nullable', 'boolean'],
            'reason' => ['required', 'string', 'max:500'],
        ]);
        $newOwner = User::where('phone', $data['new_owner_phone'])->orderBy('id')->firstOrFail();

        try {
            $this->admin->transferOwnership($business, $newOwner, $request->boolean('keep_previous'), $data['reason'], $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Ownership transferred to {$newOwner->name}.");
    }
}
