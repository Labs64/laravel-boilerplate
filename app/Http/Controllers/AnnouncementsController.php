<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use Illuminate\View\View;

/** An example area: the announcements administrators write, for the roles that may read them. */
class AnnouncementsController extends Controller
{
    public function __invoke(): View
    {
        return view('announcements', ['announcements' => Announcement::latest()->paginate(10)]);
    }
}
