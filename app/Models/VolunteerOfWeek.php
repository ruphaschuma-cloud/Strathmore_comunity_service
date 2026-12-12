<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VolunteerOfWeek extends Model
{
    protected $table = 'volunteer_of_week';
    protected $guarded = [];
    protected $casts = ['consent' => 'boolean', 'start_date' => 'date', 'end_date' => 'date'];

    public function user() { return $this->belongsTo(User::class); }
}
