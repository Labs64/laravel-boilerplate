<?php

namespace App\Support;

/** Whether a host name or address means this machine. */
class LoopbackHost
{
    public static function is(?string $host): bool
    {
        $name = trim(strtolower((string) $host), '[]');

        return $name === 'localhost'
            || str_ends_with($name, '.localhost')
            || $name === '::1'
            || (str_starts_with($name, '127.') && filter_var($name, FILTER_VALIDATE_IP) !== false);
    }
}
