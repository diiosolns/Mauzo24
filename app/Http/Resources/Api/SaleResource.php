<?php

namespace App\Http\Resources\Api;

/** Sale or purchase header (`transactions`), with lines and payments when loaded. */
class SaleResource extends ApiResource
{
    public function toArray($request): array
    {
        $total = self::num($this->amounttotal) ?? 0.0;
        $paid = self::num($this->amountpaid) ?? 0.0;

        return [
            'id' => $this->id,
            'transid' => $this->transid,
            'transdate' => self::ts($this->transdate),
            'type' => $this->type,
            'category' => $this->category,             // Invoice | Return | …
            'status' => $this->status,
            'approval' => $this->approval,
            'customerid' => $this->customerid ? (int) $this->customerid : null,
            'party_name' => $this->m24_party ?? null,
            'amounttotal' => $total,
            'amountpaid' => $paid,
            'balance' => round(max(0, $total - $paid), 2),
            'payment' => $this->payment,               // legacy payment status (Paid / Partial / Unpaid)
            'payment_method' => $this->payment_method,
            'tax' => self::num($this->tax),
            'discount' => self::num($this->discount),
            'duedate' => self::date($this->duedate),
            'reference_transid' => $this->reference_transid,
            'external_ref' => $this->external_ref,
            'source' => $this->source,
            'location_id' => $this->location_id,
            'remarks' => $this->remarks,
            'cancel_reason' => $this->cancel_reason,
            'lines' => $this->when(isset($this->m24_lines), fn () => $this->m24_lines->map(fn ($l) => [
                'id' => $l->id,
                'product_id' => $l->itemid ? (int) $l->itemid : null,
                'name' => $l->name,
                'qty' => self::num($l->qnty),
                'unit_price' => self::num($l->unit_price),
                'discount' => self::num($l->discount_amount),
                'tax' => self::num($l->tax_amount),
                'total' => self::num($l->total_amount),
                'returned_qty' => self::num($l->returned_qty),
            ])->values()),
            'payments' => $this->when(isset($this->m24_payments), fn () => $this->m24_payments->map(fn ($p) => [
                'id' => $p->id,
                'receipt_no' => $p->receipt_no,
                'direction' => $p->direction,
                'method' => $p->method,
                'account_id' => $p->account_id,
                'amount' => self::num($p->amount),
                'reference' => $p->reference,
                'status' => $p->status,
                'paid_at' => self::ts($p->paid_at),
            ])->values()),
            'created_at' => self::ts($this->created_at),
            'updated_at' => self::ts($this->updated_at),
        ];
    }
}
