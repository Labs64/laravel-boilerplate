{{-- Search form of a server-rendered list. Keeps the chosen sort order. --}}
@props(['label'])
<form method="GET" class="list-search" role="search">
    @foreach(request()->only(['sort', 'direction']) as $key => $value)
        <input type="hidden" name="{{ $key }}" value="{{ is_string($value) ? $value : '' }}">
    @endforeach
    <input class="form-control" type="search" name="q" value="{{ is_string(request('q')) ? request('q') : '' }}" placeholder="{{ $label }}" aria-label="{{ $label }}">
    <button type="submit" class="btn btn-outline">{{ __('views.table.search') }}</button>
</form>
