<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Named SchoolClass because "Class" is a reserved word in PHP
class SchoolClass extends Model
{
    protected $table      = 'classes';
    protected $primaryKey = 'id';

    protected $fillable = [
        'id',
        'name',
    ];

    // ── Relationships ──────────────────────────────────────

    public function sections()
    {
        return $this->hasMany(Section::class, 'class_id');
    }

    public function routines()
    {
        return $this->hasMany(Routine::class, 'class_id');
    }
}