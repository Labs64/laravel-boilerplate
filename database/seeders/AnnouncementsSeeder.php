<?php

namespace Database\Seeders;

use App\Models\Announcement;
use Illuminate\Database\Seeder;

/** Sample announcements, which also explain the sample installation to whoever tries it. */
class AnnouncementsSeeder extends Seeder
{
    public function run(): void
    {
        Announcement::query()->delete();

        Announcement::create([
            'title' => 'How areas work',
            'body' => "Each item under Workspace in the sidebar is an area of the application. An administrator decides which roles may open it, under Administration › Permissions.\n\nThis list is an area too: untick \"Read announcements\" for a role, and it disappears for its users.",
        ])->forceFill(['created_at' => now()->subDay()])->save();

        Announcement::create([
            'title' => 'Welcome to Laravel Boilerplate',
            'body' => 'Your home page shows your areas, your plan and how well your account is protected. Administrators write announcements like this one under Administration › Announcements.',
        ]);
    }
}
