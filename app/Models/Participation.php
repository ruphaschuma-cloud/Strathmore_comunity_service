<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Participation extends Model
{
    protected $guarded = [];
    protected $casts = ['actual_start' => 'datetime', 'actual_end' => 'datetime', 'reviewed_at' => 'datetime'];

    public function registration() { return $this->belongsTo(Registration::class); }

    /** Hours come from actual times minus breaks, never from the advertised duration. */
    public function getHoursAttribute(): float
    {
        if ($this->attendance !== 'attended' || ! $this->actual_start || ! $this->actual_end) return 0.0;
        $mins = $this->actual_start->diffInMinutes($this->actual_end) - $this->break_minutes;
        return round(max($mins, 0) / 60, 2);
    }
}
