<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemIncidentReport extends Model
{
    protected $fillable = [
        'title',
        'severity',
        'cause',
        'impact',
        'system_response',
        'final_outcome',
        'resolved_at',
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
    ];
}
