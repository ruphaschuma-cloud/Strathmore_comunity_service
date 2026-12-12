<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Membership extends Model
{
    protected $guarded = [];

    public function user() { return $this->belongsTo(User::class); }
    public function period() { return $this->belongsTo(MembershipPeriod::class, 'period_id'); }
    public function payment() { return $this->hasOne(Payment::class); }
}
