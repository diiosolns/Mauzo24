{{-- Status badge for documents. $status, $category (optional) --}}
@php
    $st = $status ?? 'Closed';
    $map = ['Closed' => ['Posted', 'success'], 'Open' => ['Posted', 'success'], 'Pending' => ['Awaiting approval', 'warning'], 'Cancelled' => ['Cancelled', 'danger'],
        'Rejected' => ['Rejected', 'danger'], 'Reversed' => ['Reversed', 'danger'], 'active' => ['Active', 'success'], 'reversed' => ['Reversed', 'danger'],
        'draft' => ['Draft', 'secondary'], 'ordered' => ['Ordered', 'info'], 'partially_received' => ['Partly received', 'warning'], 'received' => ['Received', 'success'],
        'cancelled' => ['Cancelled', 'danger'], 'posted' => ['Posted', 'success'], 'Active' => ['Active', 'success'], 'Disposed' => ['Disposed', 'secondary'],
        'balanced' => ['Balanced', 'success'], 'difference' => ['Difference', 'warning']];
    [$label, $tone] = $map[$st] ?? [$st, 'secondary'];
@endphp
<span class="badge text-bg-{{ $tone }}-soft">{{ __($label) }}</span>@if (($category ?? null) === 'Return')<span class="badge text-bg-info-soft ms-1">{{ __('Return') }}</span>@endif
