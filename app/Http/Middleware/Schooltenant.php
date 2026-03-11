<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SchoolTenant
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        // Must be authenticated
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        // Platform admin — bypass school scoping, allow everything
        if ($user->isPlatformAdmin()) {
            return $next($request);
        }

        // ── All school-level users MUST have a school_id ──────────
        if (!$user->school_id) {
            return response()->json([
                'message' => 'Your account is not assigned to any school. Contact your administrator.',
                'code'    => 'NO_SCHOOL_ASSIGNED',
            ], 403);
        }

        // Load school and check it is active
        $school = $user->school;

        if (!$school || !$school->isActive()) {
            return response()->json([
                'message' => 'Your school account is inactive or the trial has expired.',
                'code'    => 'SCHOOL_INACTIVE',
            ], 403);
        }

        // Inject school_id into request so all controllers can read it
        $request->merge(['_school_id' => (int) $user->school_id]);

        return $next($request);
    }
}