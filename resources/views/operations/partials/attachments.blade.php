{{-- Receipt / document attachments. $type (expense|income|purchase|goods_receipt|asset), $id, $canAttach --}}
@php $files = \App\Models\Operations\Attachment::where('businessid', app(\App\Services\Tenancy\BusinessContext::class)->id())->where('attachable_type', $type)->where('attachable_id', (string) $id)->get(); @endphp
<div class="card mb-4"><div class="card-body">
    <h6 class="card-title">{{ __('Attachments') }}</h6>
    @forelse ($files as $f)
        <div class="d-flex justify-content-between align-items-center border-bottom py-1 small">
            <a href="{{ route('ops.attachments.download', $f->id) }}"><em class="icon ni ni-file"></em> {{ $f->original_name }}</a>
            <span class="text-soft">{{ \App\Support\Prefs::number($f->size / 1024, 0) }} {{ __('KB') }}
                @if ($canAttach ?? false)<form method="POST" action="{{ route('ops.attachments.destroy', $f->id) }}" class="d-inline" data-confirm="{{ __('Remove :v1?', ['v1' => $f->original_name]) }}">@csrf @method('DELETE')<button class="btn btn-link btn-sm p-0 ms-2 text-danger">{{ __('Remove') }}</button></form>@endif</span>
        </div>
    @empty <p class="small text-soft">{{ __('No files attached.') }}</p> @endforelse
    @if ($canAttach ?? false)
        <form method="POST" action="{{ route('ops.attachments.store') }}" enctype="multipart/form-data" class="d-flex gap-2 mt-2">@csrf
            <input type="hidden" name="type" value="{{ $type }}"><input type="hidden" name="id" value="{{ $id }}">
            <input type="file" name="file" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp,.pdf" required aria-label="{{ __('File') }}">
            <button class="btn btn-sm btn-light text-nowrap">{{ __('Upload') }}</button>
        </form>
        <div class="form-note">{{ __('Photo or PDF of the receipt, up to') }} {{ (int) (config('operations.attachments.max_kb') / 1024) }} {{ __('MB.') }}</div>
    @endif
</div></div>
