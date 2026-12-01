{{--
    The guided tour of a page. Put it anywhere in the page's content:

        <x-tour name="users" :steps="[['element' => '.list-search', 'title' => ..., 'description' => ...]]" />

    "name" is remembered per user when the tour is finished. Steps whose element
    is missing are skipped. The button that starts the tour, and the first and
    last step, are the same everywhere.
--}}
@props(['name', 'steps'])
@php
    $all = [
        ['element' => '.guided-tour', 'title' => __('views.tour.start.title'), 'description' => __('views.tour.start.description')],
        ...$steps,
        ['title' => __('views.tour.about.title'), 'description' => __('views.tour.about.description')],
    ];
@endphp
@push('tour')
    <div id="guided-tour-steps" hidden
         data-tour="{{ $name }}"
         data-url="{{ route('tours.complete', $name) }}"
         data-steps="{{ json_encode($all) }}"
         @if(auth()->user()?->hasCompletedTour($name)) data-completed @endif></div>
@endpush
