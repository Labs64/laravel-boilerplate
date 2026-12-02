{{--
    The guided tour of a page, by GuideChimp. Put it anywhere in the page's content:

        <x-tour name="users"
                :steps="[['element' => '.list-search', 'title' => ..., 'description' => ...]]"
                :beacons="[['element' => '#doctor', 'title' => ..., 'description' => ...]]" />

    "name" is remembered per user when the tour is finished; the "Start tour" button
    in the header starts it. Steps whose element is missing are skipped, and the
    last step, the credit for GuideChimp, is the same everywhere.

    Beacons are optional: a pulsing dot on something that needs the user, which
    opens a one-step tip when clicked. Pass only the ones that apply now (for
    example while two-factor authentication is off). They are shown until the
    user finishes the page's tour.
--}}
@props(['name', 'steps', 'beacons' => []])
@php
    $all = [
        ...$steps,
        ['title' => __('views.tour.about.title'), 'description' => __('views.tour.about.description')],
    ];
@endphp
@push('tour')
    <div id="guided-tour-steps" hidden
         data-tour="{{ $name }}"
         data-url="{{ route('tours.complete', $name) }}"
         data-steps="{{ json_encode($all) }}"
         data-beacons="{{ json_encode(array_values($beacons)) }}"
         @if(auth()->user()?->hasCompletedTour($name)) data-completed @endif></div>
@endpush
