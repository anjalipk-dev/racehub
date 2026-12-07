<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    protected $fillable = [
        'name',
        'location',
        'event_date',
        'distance',
        'category',
        'description',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'distance' => 'decimal:2',
        ];
    }
}
