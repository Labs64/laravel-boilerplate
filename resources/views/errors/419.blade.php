{{-- Exception messages can name internals, so this text is fixed. --}}
@include('errors.layout', [
    'code' => 419,
    'title' => __('views.errors.419.title'),
    'message' => __('views.errors.419.message'),
])
