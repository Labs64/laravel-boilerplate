{{-- Shown once APP_LOCALES adds a language; the choice is kept in the session. --}}
@php($locales = collect(explode(',', (string) config('app.locales')))->push(config('app.locale'))->filter()->unique())

@if($locales->count() > 1)
    <form class="locale-switcher" method="POST" action="{{ route('locale.update') }}">
        @csrf
        <label for="locale">{{ __('views.locale.label') }}</label>
        <select class="form-control form-control-inline" id="locale" name="locale" data-locale-select>
            @foreach($locales as $locale)
                <option value="{{ $locale }}" @selected(app()->getLocale() === $locale)>{{ strtoupper($locale) }}</option>
            @endforeach
        </select>
        <noscript><button class="btn btn-outline btn-sm" type="submit">{{ __('views.locale.apply') }}</button></noscript>
    </form>
@endif
