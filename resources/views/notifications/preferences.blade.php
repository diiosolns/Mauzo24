@extends($layout)
@section('title', 'Notification preferences')
@section('subtitle', 'Choose how you want to be told about each kind of event')
@section('actions')<a href="{{ route('notifications.index') }}" class="btn btn-light">Back to notifications</a>@endsection

@section('content')
<form method="POST" action="{{ route('notifications.preferences.update') }}" class="card">
    @csrf @method('PUT')
    @unless ($hasEmail)
        <div class="alert alert-info m-3 mb-0 small">Your account has no valid e-mail address, so only in-app notifications can be delivered. Add one on your profile to receive e-mails.</div>
    @endunless
    <div class="table-responsive"><table class="table mb-0">
        <thead class="table-light"><tr><th>Notification</th><th class="text-center">In-app</th><th class="text-center">E-mail</th></tr></thead>
        <tbody>
        @foreach ($catalog as $key => $def)
            @php $p = $prefs[$key] ?? null; @endphp
            <tr>
                <td>{{ $def['label'] }}</td>
                <td class="text-center"><input type="hidden" name="prefs[{{ $key }}][database]" value="0"><input class="form-check-input" type="checkbox" name="prefs[{{ $key }}][database]" value="1" @checked(!$p || $p->via_database) aria-label="{{ $def['label'] }} in-app"></td>
                <td class="text-center"><input type="hidden" name="prefs[{{ $key }}][mail]" value="0"><input class="form-check-input" type="checkbox" name="prefs[{{ $key }}][mail]" value="1" @checked(!$p || $p->via_mail) @disabled(!$hasEmail) aria-label="{{ $def['label'] }} e-mail"></td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    <div class="card-footer text-end"><button class="btn btn-primary" type="submit">Save preferences</button></div>
</form>
@endsection
