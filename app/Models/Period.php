<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Period extends Model
{
    protected $table      = 'periods';
    protected $primaryKey = 'id';

    protected $fillable = [
        'id',
        'number',
        'label',
        'start_time',
        'end_time',
    ];

    protected $casts = [
        'number' => 'integer',
    ];

    // ── Relationships ──────────────────────────────────────

    public function routines()
    {
        return $this->hasMany(Routine::class, 'period_id');
    }
}