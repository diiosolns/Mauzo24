@extends($layout)
@section('title', 'Permission change history')
@section('subtitle', 'Every role, permission and assignment change, newest first')
@section('actions')<a href="{{ $r('index') }}" class="btn btn-light">All roles</a>@endsection

@section('content')
<div class="card">
    <div class="card-body border-bottom">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-6"><label class="form-label small" for="q">Search</label><input type="search" id="q" name="q" class="form-control" value="{{ request('q') }}" placeholder="Role, person or permission"></div>
            <div class="col-md-3"><label class="form-label small" for="action">Action</label>
                <select id="action" name="action" class="form-select"><option value="">Any</option>
                    @foreach (['created', 'copied', 'updated', 'permissions_changed', 'enabled', 'disabled', 'deleted', 'assigned', 'revoked'] as $a)<option value="{{ $a }}" @selected(request('action') === $a)>{{ str_replace('_', ' ', $a) }}</option>@endforeach
                </select></div>
            <div class="col-md-3 d-flex gap-2"><button class="btn btn-primary flex-grow-1" type="submit">Filter</button><a href="{{ $r('history') }}" class="btn btn-light">Reset</a></div>
        </form>
    </div>
    @if ($changes->isEmpty())
        @include('platform.partials.empty', ['icon' => 'ni-history', 'title' => 'No changes recorded yet'])
    @else
    <ul class="list-group list-group-flush">
        @foreach ($changes as $c)
            <li class="list-group-item">
                <div class="d-flex justify-content-between flex-wrap gap-2">
                    <span><span class="badge text-bg-light text-capitalize">{{ str_replace('_', ' ', $c->action) }}</span> {{ $c->summary }}</span>
                    <span class="small text-soft">{{ $c->created_at?->format('d M Y H:i') }} · {{ $c->actor?->name ?? 'system' }}</span>
                </div>
            </li>
        @endforeach
    </ul>
    <div class="card-body">{{ $changes->links() }}</div>
    @endif
</div>
@endsection
