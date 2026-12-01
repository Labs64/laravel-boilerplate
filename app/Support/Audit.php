<?php

namespace App\Support;

use App\Models\Auth\User\User;
use Illuminate\Database\Eloquent\Model;

/**
 * The audit trail: who did what to which user, role or licence. An entry
 * keeps the names of both, so that it still reads well after either is
 * deleted. Never pass a secret in $properties: the screen shows them.
 */
class Audit
{
    /**
     * @param  string  $event  "area.what", for example "users.updated"; the area is the log name
     * @param  array<string, mixed>  $properties
     */
    public static function log(string $event, ?Model $subject = null, array $properties = []): void
    {
        // While signed in as a user, the administrator is the one who acts.
        $impersonator = session('impersonator_id') ? User::find(session('impersonator_id')) : null;
        $causer = $impersonator ?? auth()->user();

        $logger = activity(explode('.', $event)[0])
            ->event($event)
            ->withProperties($properties + array_filter([
                'subject_label' => $subject?->getAttribute('email') ?? $subject?->getAttribute('name'),
                'causer_label' => $causer?->name,
                'as' => $impersonator ? auth()->user()?->name : null,
            ]));

        if ($causer) {
            $logger->causedBy($causer);
        }

        if ($subject) {
            $logger->performedOn($subject);
        }

        $logger->log($event);
    }
}
