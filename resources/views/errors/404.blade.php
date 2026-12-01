{{-- Exception messages can name internals, so this text is fixed. --}}
@include('errors.layout', [
    'code' => 404,
    'title' => __('views.errors.404.title'),
    'message' => __('views.errors.404.message'),
])
