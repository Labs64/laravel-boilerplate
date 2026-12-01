<?php

use App\Exceptions\ReportByEmail;
use App\Http\Middleware\Authorize;
use App\Http\Middleware\DetectLocale;
use App\Http\Middleware\EndRefusedSessions;
use App\Http\Middleware\Protection;
use App\Http\Middleware\ReadOnlyWhileImpersonating;
use App\Http\Middleware\RequireTwoFactorForAdministrators;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // DetectLocale comes first, so that messages are in the visitor's language.
        $middleware->web(append: [DetectLocale::class, EndRefusedSessions::class, AuthenticateSession::class, ReadOnlyWhileImpersonating::class]);

        // Listed here too: some admin routes of packages are not in the "web" group.
        $middleware->group('admin', ['auth', EndRefusedSessions::class, AuthenticateSession::class, 'authorize:view,backend', RequireTwoFactorForAdministrators::class]);

        $middleware->alias([
            'authorize' => Authorize::class,
            'protection' => Protection::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo('/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->report(fn (Throwable $e) => app(ReportByEmail::class)($e));

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
