<?php

namespace App\Http\Controllers;

use App\Http\Requests\BusinessRequest;
use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\BusinessType;
use App\Models\Country;
use App\Services\Audit\AuditLogger;
use App\Services\Tenancy\BusinessIdGenerator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BusinessController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * Businesses the user can access (owned first). Previously only owned ones.
     */
    public function index()
    {
        $period = 'Today';

        $businesses = Business::whereIn('businessid', $this->context()->accessibleBusinessIds())
            ->with('products', 'transactions')
            ->get();

        $types = BusinessType::where('status', 'Active')->get();
        $countries = Country::get();

        return view('backend.business.index', [
            'businesses' => $businesses,
            'types' => $types,
            'countries' => $countries,
            'period' => $period,
        ]);
    }

    public function store(BusinessRequest $request, BusinessIdGenerator $ids)
    {
        $user = Auth::user();

        // Phase 2: plan limit on businesses per owner (limit of the active business's plan)
        $gate = app(\App\Services\Subscriptions\FeatureGate::class);
        $active = $this->context()->id();
        if ($active && ! $gate->canAdd($active, 'limit.businesses', Business::where('userid', $user->id)->count())) {
            return redirect()->route('business.index')->with('error', __('Your plan allows :v1 business(es). Upgrade to add more.', ['v1' => $gate->limit($active,'limit.businesses')]));
        }

        $business = DB::transaction(function () use ($request, $ids, $user) {
            $business = Business::create([
                'businessid' => BusinessIdGenerator::PLACEHOLDER,
                'userid' => $user->id,
                'name' => $request->input('name'),
                'country' => $request->input('country'),
                'city' => $request->input('city'),
                'street' => $request->input('street'),
                'website' => '',
                'currency' => $request->input('currency'),
                'type' => (int) $request->input('type', 2),
                'phone' => (string) $request->input('phone', ''),
                'email' => (string) $request->input('email', ''),
                'img' => 'def.png',
                'status' => 'Active',
                'expdate' => $user->expdate,
            ]);

            $business->businessid = $ids->forBusiness($business);
            $business->save();

            return $business;
        });

        $this->context()->grantMembership($business->businessid, $user, 'Owner', 'owner');
        app(\App\Services\Platform\BusinessAdministration::class)->recordStatus($business, null, 'Active', 'Created by owner', $user);
        if (app(\App\Services\Platform\PlatformSettings::class)->bool('flags.trial_on_registration') && \App\Models\Platform\SubscriptionPlan::exists()) {
            app(\App\Services\Subscriptions\SubscriptionService::class)->startTrial($business->businessid, $user);
        }
        app(\App\Services\Notifications\Notifier::class)->toPlatform('businesses.view', new \App\Notifications\BusinessRegistered($business, 'owner (additional business)'));
        $this->audit->log('business.created', $business, new: $business->only(['businessid', 'name']), businessid: $business->businessid);

        return redirect()->route('business.index')->with('success', __('Business added successfully'));
    }

    public function update(BusinessRequest $request, $id)
    {
        $business = Business::find($id);

        if (! $business) {
            return redirect()->back()->with('error', __('Business not found.'));
        }

        $this->authorize('update', $business);

        $old = $business->only(['name', 'country', 'city', 'street', 'currency', 'type', 'phone', 'email']);

        $business->update([
            'name' => $request->input('name'),
            'country' => $request->input('country'),
            'city' => $request->input('city'),
            'street' => $request->input('street'),
            'website' => '',
            'currency' => $request->input('currency'),
            'type' => (int) $request->input('type', $business->type),
            'phone' => (string) $request->input('phone', ''),
            'email' => (string) $request->input('email', ''),
        ]);

        $this->audit->log('business.updated', $business, $old, $business->only(array_keys($old)), businessid: $business->businessid);

        return redirect()->back()->with('success', __('Business updated successfully.'));
    }

    /**
     * Owner-only. Related records (products, transactions, ...) are NOT deleted;
     * they stay keyed by businessid. The active business cannot be deleted.
     */
    public function destroy($id)
    {
        $business = Business::findOrFail($id);

        $this->authorize('delete', $business);

        if ((string) $business->businessid === (string) $this->context()->id()) {
            return redirect()->route('business.index')
                ->with('error', __('Switch to another business before deleting this one.'));
        }

        DB::transaction(function () use ($business) {
            BusinessMembership::where('businessid', $business->businessid)->delete();
            $business->delete();
        });
        $this->context()->forget();

        $this->audit->log('business.deleted', $business, $business->toArray(), businessid: $business->businessid);

        return redirect()->route('business.index')->with('success', __('Business deleted successfully.'));
    }
}
