<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;

    protected $fillable = [
        'school_id', 'name', 'email', 'password', 'role', 'is_active',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'password'  => 'hashed',
        'is_active' => 'boolean',
    ];

    const SCHOOL_ROLES = [
        'super_admin', 'admin', 'teacher', 'accountant', 'receptionist',
        'parent', 'librarian', 'transport', 'exam_controller',
        'online_classes', 'it_support',
    ];

    const PLATFORM_ROLES = ['platform_admin'];

    const ALL_ROLES = [
        'platform_admin',
        'super_admin', 'admin', 'teacher', 'accountant', 'receptionist',
        'parent', 'librarian', 'transport', 'exam_controller',
        'online_classes', 'it_support',
    ];

    public function school()       { return $this->belongsTo(School::class); }
    public function isPlatformAdmin(): bool { return $this->role === 'platform_admin'; }
    public function isSuperAdmin(): bool    { return $this->role === 'super_admin'; }
}