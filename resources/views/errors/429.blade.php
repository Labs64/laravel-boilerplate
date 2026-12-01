{{-- Exception messages can name internals, so this text is fixed. --}}
@include('errors.layout', [
    'code' => 429,
    'title' => __('views.errors.429.title'),
    'message' => __('views.errors.429.message'),
])
