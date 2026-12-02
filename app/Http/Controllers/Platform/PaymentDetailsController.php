<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Platform\PlatformPaymentAccount;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Platform → Payment details: Lipa Namba, mobile money numbers and bank accounts shown on Billing. */
class PaymentDetailsController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function index()
    {
        return view('platform.payment-details.index', [
            'accounts' => PlatformPaymentAccount::orderBy('sort_order')->orderBy('id')->get(),
            'types' => PlatformPaymentAccount::TYPES,
            'edit' => request('edit') ? PlatformPaymentAccount::find(request('edit')) : null,
        ]);
    }

    public function store(Request $request)
    {
        $account = PlatformPaymentAccount::create($this->validated($request) + ['updated_by' => $request->user()->id]);
        $this->audit->log('platform.payment_details_added', $account, new: $account->only(['type', 'provider', 'account_name', 'account_number']));

        return redirect()->route('platform.payment-details.index')->with('success', __('Payment details added. They now appear on every business\'s Billing page.'));
    }

    public function update(Request $request, PlatformPaymentAccount $account)
    {
        $old = $account->only(['type', 'provider', 'account_name', 'account_number', 'is_active']);
        $account->update($this->validated($request) + ['updated_by' => $request->user()->id]);
        $this->audit->log('platform.payment_details_updated', $account, $old, $account->only(array_keys($old)));

        return redirect()->route('platform.payment-details.index')->with('success', __('Payment details updated.'));
    }

    public function toggle(Request $request, PlatformPaymentAccount $account)
    {
        $account->update(['is_active' => ! $account->is_active, 'updated_by' => $request->user()->id]);
        $this->audit->log('platform.payment_details_'.($account->is_active ? 'shown' : 'hidden'), $account);

        return back()->with('success', $account->is_active ? __('Shown on the Billing page.') : __('Hidden from the Billing page.'));
    }

    public function destroy(PlatformPaymentAccount $account)
    {
        $this->audit->log('platform.payment_details_deleted', $account, old: $account->only(['type', 'provider', 'account_name', 'account_number']));
        $account->delete();

        return redirect()->route('platform.payment-details.index')->with('success', __('Payment details deleted.'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(PlatformPaymentAccount::TYPES))],
            'provider' => ['required', 'string', 'max:60'],
            'account_name' => ['required', 'string', 'max:120'],
            'account_number' => ['required', 'string', 'max:60'],
            'branch' => ['nullable', 'string', 'max:100'],
            'swift_code' => ['nullable', 'string', 'max:20'],
            'instructions' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
        ], [], [
            'provider' => __('provider / bank'), 'account_name' => __('account name'), 'account_number' => __('number'),
        ]);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = $request->boolean('is_active', true);
        if ($data['type'] !== 'bank') {
            $data['branch'] = null;
            $data['swift_code'] = null;
        }

        return $data;
    }
}
