<?php

namespace App\Http\Controllers;

use App\Services\StaffAccess;
use App\Support\AppRelease;
use Illuminate\Http\Request;

class ReleaseController extends Controller
{
    public function __invoke(Request $request, AppRelease $release)
    {
        StaffAccess::authorize($request->user());

        return response()->json(['version' => $release->current()])
            ->header('Cache-Control', 'private, no-store, max-age=0')
            ->header('Vercel-CDN-Cache-Control', 'no-store');
    }
}
