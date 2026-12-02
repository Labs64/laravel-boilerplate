<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * The terms and the privacy policy, from resources/markdown/legal. They exist
 * only while config('legal.pages') is on.
 */
class LegalController extends Controller
{
    public function __invoke(string $page): View
    {
        abort_unless(config('legal.pages'), 404);

        // HTML in the Markdown is shown as text, and links may only be web or mail addresses.
        $html = Str::markdown(File::get(resource_path("markdown/legal/{$page}.md")), [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
        ]);

        return view('legal', ['title' => __("views.legal.{$page}"), 'html' => $html]);
    }
}
