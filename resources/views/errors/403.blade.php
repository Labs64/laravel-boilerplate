{{--
    A signed-in user stays in the application and learns which permission is
    missing. abort(403, '...') is wording chosen by the application, so it is shown;
    the framework's own "This action is unauthorized." is not.
--}}
@php
    $reason = $exception->getMessage();
    $reason = $reason === 'This action is unauthorized.' ? '' : $reason;
    $user = auth()->user();
@endphp

@if($user)
    @include('errors.refused', [
        'reason' => $reason,
        'permission' => \App\Support\MissingPermission::label(request()),
    ])
@else
    @include('errors.layout', [
        'code' => 403,
        'title' => __('views.errors.403.title'),
        'message' => $reason ?: __('views.errors.403.message'),
    ])
@endif
