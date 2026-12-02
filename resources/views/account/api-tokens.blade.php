<div class="card public-panel" id="account-api-tokens">
    <h2>{{ __('views.account.api_tokens.header') }}</h2>
    <p>{{ __('views.account.api_tokens.intro', ['url' => url('/api/v1')]) }}</p>

    @if(session('api_token'))
        <div class="alert alert-success" role="status">
            <div class="alert-body">
                <p>{{ __('views.account.api_tokens.created') }}</p>
                <code class="api-token" data-api-token>{{ session('api_token') }}</code>
            </div>
        </div>
    @endif

    @foreach($user->tokens as $token)
        <div class="account-provider">
            <span>
                {{ $token->name }}
                <small class="text-muted">
                    {{ $token->abilities ? implode(', ', $token->abilities) : __('views.account.api_tokens.profile_only') }}
                    &middot;
                    {{ $token->last_used_at ? __('views.account.api_tokens.last_used', ['time' => $token->last_used_at->diffForHumans()]) : __('views.account.api_tokens.never_used') }}
                </small>
            </span>
            <form method="POST" action="{{ route('api-tokens.destroy', $token->id) }}" data-confirm="{{ __('views.account.api_tokens.delete_confirm', ['name' => $token->name]) }}" data-confirm-title="{{ __('views.account.api_tokens.delete') }}" data-confirm-action="{{ __('views.account.api_tokens.delete') }}">
                @csrf
                @method('DELETE')
                <button class="btn btn-outline btn-sm" type="submit">{{ __('views.account.api_tokens.delete') }}</button>
            </form>
        </div>
    @endforeach

    <form method="POST" action="{{ route('api-tokens.store') }}">
        @csrf
        <div class="form-group">
            <label class="form-label" for="api_token_name">{{ __('views.account.api_tokens.name') }}</label>
            <input class="form-control @error('name', 'apiToken') is-invalid @enderror" id="api_token_name" type="text" name="name" maxlength="100" required>
        </div>
        @if($grantable)
            <fieldset class="form-group">
                <legend class="form-label">{{ __('views.account.api_tokens.abilities') }}</legend>
                <div class="check-list">
                    @foreach($grantable as $permission)
                        <label class="form-check">
                            <input type="checkbox" name="abilities[]" value="{{ $permission }}">
                            {{ __(config('permissions.list')[$permission]) }}
                        </label>
                    @endforeach
                </div>
            </fieldset>
        @endif
        <button class="btn btn-primary" type="submit">{{ __('views.account.api_tokens.create') }}</button>
    </form>
</div>
