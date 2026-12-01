@unless ($breadcrumbs->isEmpty())
    <nav class="breadcrumb" aria-label="Breadcrumb">
        @foreach ($breadcrumbs as $breadcrumb)
            @if (! $loop->first)
                <span class="sep" aria-hidden="true">›</span>
            @endif
            @if ($breadcrumb->url && ! $loop->last)
                <a href="{{ $breadcrumb->url }}">{{ $breadcrumb->title }}</a>
            @else
                <span class="current" @if($loop->last) aria-current="page" @endif>{{ $breadcrumb->title }}</span>
            @endif
        @endforeach
    </nav>
@endunless
