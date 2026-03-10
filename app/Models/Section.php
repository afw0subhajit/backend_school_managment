<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Section extends Model
{
    protected $table      = 'sections';
    protected $primaryKey = 'id';

    protected $fillable = [
        'id',
        'class_id',
        'name',
    ];

    // ── Relationships ──────────────────────────────────────

    public function class()
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function routines()
    {
        return $this->hasMany(Routine::class, 'section_id');
    }
}