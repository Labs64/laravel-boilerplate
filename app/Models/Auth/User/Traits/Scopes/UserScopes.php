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
     * The user with this address, whatever its case. MariaDB and MySQL compare
     * without case and use the index; SQLite and PostgreSQL compare lower(email),
     * which also finds addresses stored in mixed case before new ones were kept
     * in lower case. Those are not rewritten: an address can be a licensee number.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeWhereEmailIs(Builder $query, string $email): Builder
    {
        $email = static::normalizeEmail($email);

        return in_array($query->getModel()->getConnection()->getDriverName(), ['mysql', 'mariadb'], true)
            ? $query->where('email', $email)
            : $query->whereRaw('lower(email) = ?', [$email]);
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
