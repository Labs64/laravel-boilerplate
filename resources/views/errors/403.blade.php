{{-- abort(403, '...') is wording chosen by the application, so it is shown. --}}
@include('errors.layout', [
    'code' => 403,
    'title' => __('views.errors.403.title'),
    'message' => $exception->getMessage() ?: __('views.errors.403.message'),
])
