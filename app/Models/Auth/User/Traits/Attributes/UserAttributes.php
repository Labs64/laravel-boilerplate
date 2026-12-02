<?php

namespace App\Models\Auth\User\Traits\Attributes;

use App\Models\Auth\User\SocialAccount;

trait UserAttributes
{
    /** The Gravatar address of the user. */
    public function getGravatar(?int $size = null): string
    {
        $settings = config('gravatar.default');
        $host = $settings['secure'] ? 'secure.gravatar.com' : 'www.gravatar.com';
        $extension = $settings['forceExtension'] ? '.'.$settings['forceExtension'] : '';

        // Empty settings are left out of the query.
        $query = http_build_query(array_filter([
            's' => $size ?: $settings['size'],
            'd' => $settings['fallback'],
            'r' => $settings['maximumRating'],
            'forcedefault' => $settings['forceDefault'] ? 'y' : null,
        ]));

        return "https://{$host}/avatar/".hash('sha256', strtolower(trim($this->email))).$extension.'?'.$query;
    }

    /** The avatar of the linked provider, by default the one used to sign in. */
    public function getSocialAvatar(?string $provider = null): ?string
    {
        $provider = ($provider) ? $provider : session(config('auth.socialite.session_name'));

        if (! $provider) {
            return null;
        }

        /** @var SocialAccount|null $socialAccount */
        $socialAccount = $this->providers->where('provider', $provider)->first();

        if (! $socialAccount) {
            return null;
        }

        return $avatar = $socialAccount->avatar;
    }

    /** The provider's avatar, or else Gravatar. */
    public function getAvatarAttribute(): string
    {
        $avatar = $this->getSocialAvatar();

        return ($avatar) ? $avatar : $this->getGravatar();
    }

    /** The NetLicensing licensee number: the attribute named in protection.defaults.licensee.number. */
    public function getLicenseeNumberAttribute(): mixed
    {
        return $this->getAttribute(config('protection.defaults.licensee.number'));
    }

    /** The NetLicensing licensee name: the attribute named in protection.defaults.licensee.name. */
    public function getLicenseeNameAttribute(): mixed
    {
        return $this->getAttribute(config('protection.defaults.licensee.name'));
    }
}
