{{-- Exception messages can name internals, so this text is fixed. --}}
@include('errors.layout', [
    'code' => 500,
    'title' => __('views.errors.500.title'),
    'message' => __('views.errors.500.message'),
])
