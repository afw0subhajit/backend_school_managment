<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\School;
use App\Models\RolePermission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    // ── POST /api/auth/login ────────────────────────────────
    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
            'role' => 'nullable|string|in:' . implode(',', User::ALL_ROLES),
        ]);

        // $user = User::with('school')->where('email', $data['email'])->first();

        // if (!$user || !Hash::check($data['password'], $user->password)) {
        //     throw ValidationException::withMessages([
        //         'email' => ['Invalid email or password.'],
        //     ]);
        // }

        $user = User::with('school')->where('email', $data['email'])->first();

        if (!$user || $data['password'] !== $user->password) {
            throw ValidationException::withMessages([
                'email' => ['Invalid email or password.'],
            ]);
        }

        if (!$user->is_active) {
            throw ValidationException::withMessages([
                'email' => ['This account has been deactivated.'],
            ]);
        }

        // Verify role matches if provided
        if (!empty($data['role']) && $user->role !== $data['role']) {
            throw ValidationException::withMessages([
                'role' => ['You do not have the ' . str_replace('_', ' ', $data['role']) . ' role.'],
            ]);
        }

        // Check school status for school-level users
        if ($user->school_id && $user->school) {
            if (!$user->school->isActive()) {
                throw ValidationException::withMessages([
                    'email' => ['Your school account is inactive or trial has expired.'],
                ]);
            }
        }

        // Revoke old tokens, issue fresh
        $user->tokens()->delete();
        $token = $user->createToken('auth-token')->plainTextToken;

        // Build permissions for this user's role in their school
        $permissions = [];
        if ($user->school_id) {
            $allPerms = RolePermission::getPermissionsMap($user->school_id);
            $permissions = $allPerms[$user->role] ?? [];
        } elseif ($user->isPlatformAdmin()) {
            // Platform admin gets everything
            foreach (RolePermission::MODULES as $mod) {
                $permissions[$mod] = true;
            }
        }

        return response()->json([
            'user' => $this->formatUser($user),
            'token' => $token,
            'permissions' => $permissions,
        ]);
    }

    // ── POST /api/auth/logout ───────────────────────────────
    public function logout(Request $request)
    {
        $request->user()?->currentAccessToken()?->delete();
        return response()->json(['message' => 'Logged out.']);
    }

    // ── GET /api/auth/me ────────────────────────────────────
    public function me(Request $request)
    {
        $user = $request->user()->load('school');
        $permissions = [];
        if ($user->school_id) {
            $allPerms = RolePermission::getPermissionsMap($user->school_id);
            $permissions = $allPerms[$user->role] ?? [];
        }
        return response()->json([
            'user' => $this->formatUser($user),
            'permissions' => $permissions,
        ]);
    }

    // ── GET /api/auth/permissions ───────────────────────────
    // Returns full matrix for the user's school
    public function getPermissions(Request $request)
    {
        $user = $request->user();

        if ($user->isPlatformAdmin()) {
            return response()->json([]);
        }

        return response()->json(
            RolePermission::getPermissionsMap($user->school_id)
        );
    }

    // ── POST /api/auth/permissions ──────────────────────────
    // Super Admin only — saves permission matrix for their school
    public function savePermissions(Request $request)
    {
        $user = $request->user();

        if (!$user->isSuperAdmin()) {
            return response()->json(['message' => 'Only Super Admin can manage permissions.'], 403);
        }

        $data = $request->validate([
            'permissions' => 'required|array',
            'permissions.*' => 'array',
            'permissions.*.*' => 'boolean',
        ]);

        RolePermission::savePermissionsMap($user->school_id, $data['permissions']);

        return response()->json([
            'message' => 'Permissions saved.',
            'permissions' => RolePermission::getPermissionsMap($user->school_id),
        ]);
    }

    // ── POST /api/auth/register-school ─────────────────────
    // Self-service school registration — creates school + super_admin user
    public function registerSchool(Request $request)
    {
        $data = $request->validate([
            'school_name' => 'required|string|max:200',
            'school_email' => 'required|email|unique:schools,email',
            'admin_name' => 'required|string|max:150',
            'admin_email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'phone' => 'nullable|string|max:30',
        ]);

        // Generate unique slug
        $slug = Str::slug($data['school_name']);
        $base = $slug;
        $i = 1;
        while (School::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        // Create school
        $school = School::create([
            'name' => $data['school_name'],
            'slug' => $slug,
            'email' => $data['school_email'],
            'phone' => $data['phone'] ?? null,
            'plan' => 'trial',
            'is_active' => true,
            'trial_ends_at' => now()->addDays(30),
        ]);

        // Create super_admin for the school
        $user = User::create([
            'school_id' => $school->id,
            'name' => $data['admin_name'],
            'email' => $data['admin_email'],
            'password' => $data['password'],
            'role' => 'super_admin',
            'is_active' => true,
        ]);

        $token = $user->createToken('auth-token')->plainTextToken;

        // Super admin gets all permissions — no DB rows needed
        $permissions = [];
        foreach (RolePermission::MODULES as $mod) {
            $permissions[$mod] = true;
        }

        return response()->json([
            'message' => 'School registered! 30-day trial started.',
            'user' => $this->formatUser($user->load('school')),
            'token' => $token,
            'permissions' => $permissions,
        ], 201);
    }

    // ── GET /api/platform/schools ───────────────────────────
    // Platform admin: list all schools
    public function listSchools(Request $request)
    {
        $this->requirePlatformAdmin($request);

        $schools = School::withCount('users')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn($s) => [
                'id' => $s->id,
                'name' => $s->name,
                'slug' => $s->slug,
                'email' => $s->email,
                'plan' => $s->plan,
                'is_active' => $s->is_active,
                'users_count' => $s->users_count,
                'trial_ends_at' => $s->trial_ends_at,
                'created_at' => $s->created_at,
            ]);

        return response()->json($schools);
    }

    // ── PATCH /api/platform/schools/{id} ────────────────────
    public function updateSchool(Request $request, int $id)
    {
        $this->requirePlatformAdmin($request);

        $school = School::findOrFail($id);
        $data = $request->validate([
            'is_active' => 'sometimes|boolean',
            'plan' => 'sometimes|in:' . implode(',', School::PLANS),
        ]);

        $school->update($data);
        return response()->json(['message' => 'School updated.', 'school' => $school]);
    }

    // ── Helpers ─────────────────────────────────────────────
    private function formatUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'school_id' => $user->school_id,
            'school' => $user->school ? [
                'id' => $user->school->id,
                'name' => $user->school->name,
                'slug' => $user->school->slug,
                'plan' => $user->school->plan,
                'is_active' => $user->school->is_active,
                'trial_ends_at' => $user->school->trial_ends_at,
            ] : null,
        ];
    }

    private function requirePlatformAdmin(Request $request): void
    {
        if (!$request->user()?->isPlatformAdmin()) {
            abort(403, 'Platform admin access required.');
        }
    }
}