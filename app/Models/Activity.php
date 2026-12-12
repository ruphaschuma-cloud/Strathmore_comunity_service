<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Activity extends Model
{
    public const TRANSITIONS = [
        'draft' => ['published'],
        'published' => ['closed', 'completed'],
        'closed' => ['published', 'completed'],
        'completed' => ['archived'],
        'archived' => [],
        'cancelled' => [],
    ];

    protected $guarded = [];
    protected $casts = [
        'start_at' => 'datetime', 'end_at' => 'datetime',
        'registration_opens' => 'datetime', 'registration_deadline' => 'datetime',
        'featured' => 'boolean',
    ];

    /** Links look like /activities/5-kayole-mentoring-day; the number is what identifies the activity. */
    public function getRouteKey()
    {
        return rtrim($this->getKey().'-'.Str::slug($this->title), '-');
    }

    public function resolveRouteBinding($value, $field = null)
    {
        return $this->whereKey((int) $value)->first();
    }

    public function project() { return $this->belongsTo(Project::class); }
    public function partner() { return $this->belongsTo(Partner::class); }
    public function leaderships() { return $this->hasMany(Leadership::class); }
    public function announcements() { return $this->hasMany(Announcement::class)->latest(); }
    public function registrations() { return $this->hasMany(Registration::class); }

    public function taken(): int { return $this->registrations()->where('status', 'registered')->count(); }
    public function spaces(): int { return max($this->capacity - $this->taken(), 0); }
    public function deadline() { return $this->registration_deadline ?? $this->start_at; }

    public function registrationState(): string
    {
        if ($this->status === 'cancelled') return 'Cancelled';
        if ($this->status !== 'published') return 'Closed';
        if ($this->registration_opens && now()->lt($this->registration_opens)) return 'Not yet open';
        if (now()->gt($this->deadline())) return 'Deadline passed';
        if ($this->spaces() === 0) return 'Full';
        return 'Open';
    }
}
