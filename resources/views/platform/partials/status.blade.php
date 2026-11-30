@php
    $s = strtolower((string) $status);
    $tone = [
        'active' => 'success', 'trial' => 'info', 'grace' => 'warning', 'pending' => 'warning', 'expired' => 'danger',
        'suspended' => 'danger', 'cancelled' => 'secondary', 'archived' => 'secondary', 'paid' => 'success', 'unpaid' => 'warning',
        'partially_paid' => 'info', 'void' => 'secondary', 'refunded' => 'secondary', 'partially_refunded' => 'info',
        'verified' => 'success', 'rejected' => 'danger', 'failed' => 'danger', 'inactive' => 'secondary',
    ][$s] ?? 'light';
@endphp
<span class="badge text-bg-{{ $tone }}-soft text-capitalize">{{ str_replace('_', ' ', $status ?: 'none') }}</span>
