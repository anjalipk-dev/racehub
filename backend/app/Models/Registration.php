<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Registration extends Model
{
    protected $fillable = [
    'participant_name',
    'email',
    'emergency_contact',
    'event_id',
    'event_name',
    'running_category',
    'registration_reference',
   ];
}
