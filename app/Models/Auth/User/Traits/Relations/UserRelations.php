<?php

namespace App\Models\Auth\User\Traits\Relations;

use App\Models\Auth\Role\Role;
use App\Models\Auth\User\SocialAccount;
use App\Models\Protection\ProtectionShopToken;
use App\Models\Protection\ProtectionValidation;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

trait UserRelations
{
    /**
     * Relation with role
     *
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'users_roles', 'user_id', 'role_id');
    }

    /**
     * Relation with social provider
     *
     * @return HasMany<SocialAccount, $this>
     */
    public function providers(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }

    /**
     * Relation with protection validation
     *
     * @return HasOne<ProtectionValidation, $this>
     */
    public function protectionValidation(): HasOne
    {
        return $this->hasOne(ProtectionValidation::class);
    }

    /**
     * Relation with protection shop tokens
     *
     * @return HasMany<ProtectionShopToken, $this>
     */
    public function protectionShopTokens(): HasMany
    {
        return $this->hasMany(ProtectionShopToken::class);
    }
}
