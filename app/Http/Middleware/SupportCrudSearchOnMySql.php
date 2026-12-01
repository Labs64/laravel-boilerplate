<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Workaround for colorlibhq/gentelella-laravel (1.0.5): table search writes
 * "like ? escape '\'", which MariaDB and MySQL reject unless a backslash is an
 * ordinary character in string literals. This switches that on for the two
 * read-only table requests. Remove it once the package supports MySQL.
 */
class SupportCrudSearchOnMySql
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('*.data', '*.export') && in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("SET SESSION sql_mode = CONCAT(@@sql_mode, ',NO_BACKSLASH_ESCAPES')");
        }

        return $next($request);
    }
}
