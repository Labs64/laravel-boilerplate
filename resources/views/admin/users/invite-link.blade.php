{{-- The invitation link when the mailer keeps mail on disk, so it can be passed on. --}}
@if(session('invite_link'))
    <div class="alert alert-warning" role="status">
        <div class="alert-body">
            <p>{{ __('views.admin.users.invite.dev_note', ['mailer' => session('invite_mailer')]) }}</p>
            <a href="{{ session('invite_link') }}">{{ __('views.admin.users.invite.dev_link') }}</a>
        </div>
    </div>
@endif
