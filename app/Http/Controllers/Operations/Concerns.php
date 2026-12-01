<?php

namespace App\Http\Controllers\Operations;

use App\Models\BankInfo;
use App\Services\Finance\InsufficientBalance;
use App\Services\Inventory\InsufficientStock;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * Shared helpers for the Phase 5 operations controllers: run a service call and
 * turn domain errors into a friendly flash message (validation and permission
 * errors keep their normal behaviour).
 */
trait Concerns
{
    protected function attempt(callable $fn, string|callable $success, string|callable|null $redirect = null)
    {
        try {
            $result = $fn();
        } catch (ValidationException|AuthorizationException $e) {
            throw $e;
        } catch (InsufficientStock|InsufficientBalance|\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
        $message = is_callable($success) ? $success($result) : $success;

        return $redirect ? redirect()->to(is_callable($redirect) ? $redirect($result) : $redirect)->with('success', $message) : back()->with('success', $message);
    }

    /** Active cash / bank / mobile-money accounts of the current business. */
    protected function accounts()
    {
        return BankInfo::where('businessid', $this->businessId())->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 'Closed'))->orderBy('accname')->get();
    }

    protected function accountRule(): array
    {
        return ['nullable', 'integer', \Illuminate\Validation\Rule::exists('bank_info', 'id')->where('businessid', $this->businessId())];
    }

    protected function paymentMethods(bool $withCreditNote = false): array
    {
        return array_merge(array_keys(config('operations.payment_methods')), $withCreditNote ? ['credit_note'] : []);
    }
}
