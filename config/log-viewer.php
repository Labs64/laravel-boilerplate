<?php

use Opcodes\LogViewer\Http\Middleware\AuthorizeLogViewer;
use Opcodes\LogViewer\Http\Middleware\EnsureFrontendRequestsAreStateful;

/*
 * Only the values that differ from the package defaults. Publish the full file
 * with: php artisan vendor:publish --tag=log-viewer-config
 */
return [
    'route_path' => 'admin/log-viewer',

    // "admin" signs the visitor in and requires access to the admin area.
    'middleware' => ['web', 'admin', AuthorizeLogViewer::class],

    'api_middleware' => [
        EnsureFrontendRequestsAreStateful::class,
        'admin',
        AuthorizeLogViewer::class,
    ],

    'include_files' => ['*.log', '**/*.log'],
];
