<?php

namespace App\Rules;

use App\Models\Auth\User\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * No other account, deleted ones included, has the address in any case.
 * Laravel's "unique" rule would compare with case on SQLite and PostgreSQL.
 */
class UniqueEmail implements ValidationRule
{
    public function __construct(private ?int $ignoreUserId = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        $taken = User::withTrashed()
            ->whereEmailIs($value)
            ->when($this->ignoreUserId, fn ($query, int $id) => $query->whereKeyNot($id))
            ->exists();

        if ($taken) {
            $fail('validation.unique')->translate();
        }
    }
}
