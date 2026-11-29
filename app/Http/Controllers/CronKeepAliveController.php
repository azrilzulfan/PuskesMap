<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class CronKeepAliveController extends Controller
{
    /**
     * Handle stateless keep-alive requests from external cron schedulers.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $expectedSecret = (string) config('services.cron.secret', '');
        $providedToken = $request->bearerToken();

        if ($expectedSecret === '' || $providedToken === null || ! hash_equals($expectedSecret, $providedToken)) {
            return response()->json(['status' => 'unauthorized'], 401);
        }

        // Execute a lightweight query so managed PostgreSQL instances remain awake.
        try {
            DB::select('SELECT 1');
        } catch (Throwable) {
            return response()->json([
                'status' => 'error',
                'message' => 'Database connectivity check failed.',
            ], 503);
        }

        return response()->json([
            'status' => 'ok',
            'database' => 'connected',
            'checked_at' => now()->toIso8601String(),
        ], 200);
    }
}
