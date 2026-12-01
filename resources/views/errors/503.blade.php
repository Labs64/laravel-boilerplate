{{-- Exception messages can name internals, so this text is fixed. --}}
@include('errors.layout', [
    'code' => 503,
    'title' => __('views.errors.503.title'),
    'message' => __('views.errors.503.message'),
])
