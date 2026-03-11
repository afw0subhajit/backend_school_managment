<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

// Extends Laravel's built-in Controller so middleware, validation etc. all work
abstract class BaseController extends Controller
{
    /**
     * Get the school_id for the current authenticated request.
     * All tenant-scoped queries MUST use this — never trust user input directly.
     */
    protected function schoolId(Request $request): int
    {
        return (int) $request->input('_school_id', $request->user()?->school_id);
    }

    /**
     * Scope a query builder to the current school.
     * Usage: $this->scoped($request, Teacher::query())->get()
     */
    protected function scoped(Request $request, $query)
    {
        return $query->where('school_id', $this->schoolId($request));
    }
}