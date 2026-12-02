<?php

namespace App\Http\Controllers;

use App\Models\Auth\User\User;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * API tokens on the account page (config/api.php). A token gets only
 * permissions its user has; the API checks them again on every request.
 */
class ApiTokenController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        abort_unless(config('api.enabled'), 404);

        /** @var User $user */
        $user = $request->user();

        // Its own error bag: the profile form above has a "name" field too.
        $data = $request->validateWithBag('apiToken', [
            'name' => ['required', 'string', 'max:100'],
            'abilities' => ['array'],
            'abilities.*' => ['string', Rule::in(self::grantable($user))],
        ]);

        $abilities = array_values(array_unique($data['abilities'] ?? []));
        $token = $user->createToken($data['name'], $abilities);

        Audit::log('security.token_created', $user, ['token' => $data['name'], 'abilities' => $abilities]);

        // Shown once: only its hash is stored.
        return redirect()->to(route('account').'#account-api-tokens')
            ->with('api_token', $token->plainTextToken);
    }

    public function destroy(Request $request, int $token): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $record = $user->tokens()->whereKey($token)->firstOrFail();
        $record->delete();

        Audit::log('security.token_deleted', $user, ['token' => $record->name]);

        return redirect()->to(route('account').'#account-api-tokens')
            ->withFlashSuccess(__('views.account.api_tokens.deleted'));
    }

    /**
     * The permissions this user may give a token.
     *
     * @return list<string>
     */
    public static function grantable(User $user): array
    {
        return array_values(array_filter(
            array_keys(config('permissions.list')),
            fn (string $permission) => $user->hasPermission($permission),
        ));
    }
}
