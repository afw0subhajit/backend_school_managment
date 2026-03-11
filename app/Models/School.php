<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class School extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name', 'slug', 'email', 'phone', 'address',
        'logo_url', 'plan', 'is_active', 'trial_ends_at',
    ];

    protected $casts = [
        'is_active'     => 'boolean',
        'trial_ends_at' => 'datetime',
    ];

    const PLANS = ['trial', 'basic', 'pro', 'enterprise'];

    public function users()    { return $this->hasMany(User::class); }
    public function teachers() { return $this->hasMany(Teacher::class); }
    public function subjects() { return $this->hasMany(Subject::class); }
    public function classes()  { return $this->hasMany(SchoolClass::class); }
    public function sections() { return $this->hasMany(Section::class); }
    public function periods()  { return $this->hasMany(Period::class); }
    public function routines() { return $this->hasMany(Routine::class); }

    public function isActive(): bool
    {
        if (!$this->is_active) return false;
        if ($this->plan === 'trial' && $this->trial_ends_at && $this->trial_ends_at->isPast()) return false;
        return true;
    }
}