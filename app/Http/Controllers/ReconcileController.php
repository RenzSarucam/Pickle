<?php

namespace App\Http\Controllers;

use App\Models\OpenPlaySession;
use App\Services\SessionTimerService;
use App\Services\TemporaryUploadCleanup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReconcileController extends Controller
{
    public function __invoke(Request $request, SessionTimerService $timer): JsonResponse
    {
        $secret = (string) config('services.scheduler.secret');
        abort_if($secret === '', 503);
        $token = $request->bearerToken();
        abort_unless(is_string($token) && hash_equals($secret, $token), 401);

        foreach (OpenPlaySession::whereIn('status', ['active', 'closing'])->pluck('id') as $id) {
            $timer->reconcile($id);
        }
        app(TemporaryUploadCleanup::class)->run();

        return response()->json(['ok' => true]);
    }
}
