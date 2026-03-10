<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Subject extends Model
{
    protected $table      = 'subjects';
    protected $primaryKey = 'id';

    protected $fillable = [
        'id',
        'name',
        'code',
        'color',
    ];

    protected $attributes = [
        'color' => '#6366f1',
    ];

    // ── Relationships ──────────────────────────────────────

    public function teachers()
    {
        return $this->belongsToMany(
            Teacher::class,
            'teacher_subjects',
            'subject_id',
            'teacher_id'
        );
    }

    public function routines()
    {
        return $this->hasMany(Routine::class, 'subject_id');
    }
}