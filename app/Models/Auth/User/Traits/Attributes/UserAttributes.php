<?php

namespace App\Models\Auth\User\Traits\Attributes;

use App\Models\Auth\User\SocialAccount;

trait UserAttributes
{
    /**
     * Get user avatar by gravatar
     *
     * @param  int|null  $size
     * @return string
     */
    public function getGravatar($size = null)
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

    /**
     * Get user avatar by social
     */
    public function getSocialAvatar($provider = null)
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

    /**
     * Get User avatar
     */
    public function getAvatarAttribute()
    {
        $avatar = $this->getSocialAvatar();

        return ($avatar) ? $avatar : $this->getGravatar();
    }

    /**
     * Get User licensee number
     */
    public function getLicenseeNumberAttribute()
    {
        return $this->getAttribute(config('protection.defaults.licensee.number'));
    }

    /**
     * Get User licensee name
     *
     * @return mixed
     */
    public function getLicenseeNameAttribute()
    {
        return $this->getAttribute(config('protection.defaults.licensee.name'));
    }
}
