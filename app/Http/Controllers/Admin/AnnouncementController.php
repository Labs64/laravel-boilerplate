<?php

namespace App\Http\Controllers\Admin;

use App\Models\Announcement;
use ColorlibHQ\Gentelella\Crud\ResourceController;

/**
 * Announcements, built on the CRUD engine: this class is the whole screen.
 * See RoleController for more options.
 */
class AnnouncementController extends ResourceController
{
    public function __construct()
    {
        parent::__construct();

        $this->middleware('can:announcements.manage');
    }

    protected function setup(): void
    {
        $this->panel
            ->model(Announcement::class)
            ->route('admin/announcements')
            ->entity(__('views.admin.announcements.singular'), __('views.admin.announcements.plural'))
            ->columns([
                ['name' => 'title', 'label' => __('views.admin.announcements.name'), 'searchable' => true, 'strong' => true],
                ['name' => 'created_at', 'label' => __('views.admin.announcements.published'), 'type' => 'datetime'],
            ])
            ->fields([
                ['name' => 'title', 'label' => __('views.admin.announcements.name'), 'rules' => ['required', 'string', 'max:191']],
                ['name' => 'body', 'label' => __('views.admin.announcements.body'), 'type' => 'textarea', 'rules' => ['required', 'string', 'max:5000']],
            ]);
    }
}
