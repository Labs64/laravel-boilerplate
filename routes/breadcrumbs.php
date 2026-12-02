<?php

use App\Models\Auth\User\User;
use Diglactic\Breadcrumbs\Breadcrumbs;
use Diglactic\Breadcrumbs\Generator as Trail;
use Illuminate\Support\Facades\Gate;

/*
 * The start of every trail in the admin area: the dashboard for those who may see
 * it, Home for those who manage only some screens.
 */
Breadcrumbs::for('admin', function (Trail $trail) {
    Gate::allows('admin.access')
        ? $trail->push(__('views.admin.dashboard.title'), route('admin.dashboard'))
        : $trail->push(__('views.home.title'), route('home'));
});

Breadcrumbs::for('admin.users', function (Trail $trail) {
    $trail->parent('admin');
    $trail->push(__('views.admin.users.index.title'));
});

Breadcrumbs::for('admin.users.create', function (Trail $trail) {
    $trail->parent('admin');
    $trail->push(__('views.admin.users.index.title'), route('admin.users'));
    $trail->push(__('views.admin.users.create.title'));
});

Breadcrumbs::for('admin.users.show', function (Trail $trail, User $user) {
    $trail->parent('admin');
    $trail->push(__('views.admin.users.index.title'), route('admin.users'));
    $trail->push(__('views.admin.users.show.title', ['name' => $user->name]));
});

Breadcrumbs::for('admin.users.edit', function (Trail $trail, User $user) {
    $trail->parent('admin');
    $trail->push(__('views.admin.users.index.title'), route('admin.users'));
    $trail->push(__('views.admin.users.edit.title', ['name' => $user->name]));
});

Breadcrumbs::for('admin.roles.index', function (Trail $trail) {
    $trail->parent('admin');
    $trail->push(__('views.admin.roles.title'));
});

Breadcrumbs::for('admin.permissions', function (Trail $trail) {
    $trail->parent('admin');
    $trail->push(__('views.admin.permissions.title'), route('admin.permissions'));
});

foreach (['compare', 'review'] as $tab) {
    Breadcrumbs::for("admin.permissions.{$tab}", function (Trail $trail) use ($tab) {
        $trail->parent('admin.permissions');
        $trail->push(__("views.admin.permissions.tabs.{$tab}"));
    });
}

Breadcrumbs::for('admin.activity', function (Trail $trail) {
    $trail->parent('admin');
    $trail->push(__('views.admin.activity.title'));
});

foreach (['create', 'edit'] as $screen) {
    Breadcrumbs::for("admin.roles.{$screen}", function (Trail $trail) use ($screen) {
        $trail->parent('admin');
        $trail->push(__('views.admin.roles.title'), route('admin.roles.index'));
        $trail->push(__("views.admin.roles.{$screen}"));
    });
}

Breadcrumbs::for('admin.announcements.index', function (Trail $trail) {
    $trail->parent('admin');
    $trail->push(__('views.admin.announcements.title'));
});

foreach (['create', 'edit'] as $screen) {
    Breadcrumbs::for("admin.announcements.{$screen}", function (Trail $trail) use ($screen) {
        $trail->parent('admin');
        $trail->push(__('views.admin.announcements.title'), route('admin.announcements.index'));
        $trail->push(__("views.admin.announcements.{$screen}"));
    });
}
