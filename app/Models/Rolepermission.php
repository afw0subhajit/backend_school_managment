<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RolePermission extends Model
{
    protected $fillable = ['school_id', 'role', 'module', 'enabled'];

    protected $casts = ['enabled' => 'boolean'];

    const MODULES = [
        'dashboard', 'timetable', 'auto_schedule', 'availability',
        'teachers', 'subjects', 'classes', 'periods',
        'fee_management', 'library', 'transport', 'examination',
        'online_class', 'analytics', 'reports', 'user_management',
        'settings', 'permissions',
    ];

    // Modules that are NEVER locked for super_admin
    // But default for everyone else is FALSE — must be explicitly enabled
    const SUPER_ADMIN_ALWAYS = ['dashboard','timetable','teachers','subjects',
                                 'classes','periods','auto_schedule','availability',
                                 'analytics','reports','user_management','settings','permissions'];

    /**
     * Build permissions map for a specific school.
     * Default: ALL OFF except super_admin who gets everything.
     */
    public static function getPermissionsMap(int $schoolId): array
    {
        $rows = static::where('school_id', $schoolId)->get();
        $map  = [];

        foreach (User::SCHOOL_ROLES as $role) {
            $map[$role] = [];
            foreach (static::MODULES as $module) {
                if ($role === 'super_admin') {
                    $map[$role][$module] = true;
                    continue;
                }
                $row = $rows->first(fn($r) => $r->role === $role && $r->module === $module);
                // Default: FALSE — must be explicitly enabled by super_admin
                $map[$role][$module] = $row ? (bool) $row->enabled : false;
            }
        }

        return $map;
    }

    /**
     * Save a full permissions map for a school.
     * Only super_admin of that school can call this.
     */
    public static function savePermissionsMap(int $schoolId, array $map): void
    {
        foreach (User::SCHOOL_ROLES as $role) {
            if ($role === 'super_admin') continue; // never write SA perms to DB

            foreach (static::MODULES as $module) {
                $enabled = $map[$role][$module] ?? false;

                static::updateOrCreate(
                    ['school_id' => $schoolId, 'role' => $role, 'module' => $module],
                    ['enabled'   => (bool) $enabled]
                );
            }
        }
    }
}