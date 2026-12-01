<?php

namespace App\Models\Auth\User\Traits\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

trait UserScopes
{
    /**
     * Fetch users by a given role id or role name value.
     *
     * @param  $query  \Illuminate\Database\Eloquent\Builder
     * @return mixed
     */
    public function scopeWhereRole($query, $role)
    {
        if ($role instanceof Model) {
            $role = $role->getKey();
        }

        $query->whereHas('roles', function ($query) use ($role) {
            /** @var Builder $query */
            $query->orWhere('id', $role)->orWhere('name', $role);
        });

        return $query;
    }

    /**
     * Users whose name or e-mail contains the term. Wildcards in the term are
     * taken literally; the explicit escape character works on every database.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = mb_strtolower(trim((string) $term));

        if ($term === '') {
            return $query;
        }

        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';

        return $query->where(fn (Builder $query) => $query
            ->whereRaw("lower(name) like ? escape '!'", [$like])
            ->orWhereRaw("lower(email) like ? escape '!'", [$like]));
    }
}
