{{-- Document status + live payment state. $doc, $state (optional) --}}
@php
    $cfg = config('documents.statuses.'.$doc->status, ['label' => ucfirst($doc->status), 'class' => 'secondary']);
    $payMap = ['paid' => ['Paid', 'success'], 'partial' => ['Partly paid', 'warning'], 'unpaid' => ['Unpaid', 'secondary'], 'overdue' => ['Overdue', 'danger'],
        'credit_available' => ['Credit available', 'info'], 'applied' => ['Credit applied', 'success']];
@endphp
<span class="badge text-bg-{{ $cfg['class'] }}-soft">{{ $doc->isExpired() ? __('Expired') : $cfg['label'] }}</span>
@if (($state ?? null) && ! $doc->isVoid())
    @if ($state['awaiting_approval'])<span class="badge text-bg-warning-soft">{{ __('Awaiting approval') }}</span>
    @elseif (isset($payMap[$state['state']]))<span class="badge text-bg-{{ $payMap[$state['state']][1] }}-soft">{{ __($payMap[$state['state']][0]) }}</span>@endif
@endif
