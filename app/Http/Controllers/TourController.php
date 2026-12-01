<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;

class TourController extends Controller
{
    /** Remembers that the signed-in user has finished a guided tour. */
    public function __invoke(Request $request, string $tour): Response
    {
        $request->user()->completeTour($tour);

        return response()->noContent();
    }
}
