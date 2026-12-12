<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MpesaRequest extends Model
{
    protected $guarded = [];

    public function user() { return $this->belongsTo(User::class); }
    public function period() { return $this->belongsTo(MembershipPeriod::class, 'period_id'); }

    public function isFinal(): bool { return in_array($this->status, ['paid', 'review', 'failed', 'cancelled']); }

    public function maskedPhone(): string { return substr($this->phone, 0, 5).'****'.substr($this->phone, -3); }
}
