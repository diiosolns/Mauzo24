<div class="faq">
    @foreach ($items as $i => [$q, $a])
        <details @if ($i === 0) open @endif>
            <summary>{{ $q }}</summary>
            <p>{{ $a }}</p>
        </details>
    @endforeach
</div>
