<?php

namespace App\Models\Auth\Role\Traits\Relations;

use App\Models\Auth\User\User;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

trait RoleRelations
{
    /**
     * The people who have the role.
     *
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'users_roles', 'role_id', 'user_id');
    }
}
