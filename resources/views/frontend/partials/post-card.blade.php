@php use App\Support\Marketing\Articles; @endphp
<article class="card post-card reveal">
    <div class="meta"><span class="tag-pill">{{ Articles::local($a['tag']) }}</span><span>{{ \Illuminate\Support\Carbon::parse($a['date'])->translatedFormat('j M Y') }}</span><span>· {{ __(':n min read', ['n' => $a['minutes']]) }}</span></div>
    <h3><a href="{{ route('blog.show', $a['slug']) }}">{{ Articles::local($a['title']) }}</a></h3>
    <p>{{ Articles::local($a['excerpt']) }}</p>
    <a class="more" href="{{ route('blog.show', $a['slug']) }}">{{ __('Read the article') }} {!! \App\Support\Marketing\Icons::svg('arrow', 'ico') !!}</a>
</article>
