<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $guarded = [];
    protected $casts = ['reviewed_at' => 'datetime'];

    public function membership() { return $this->belongsTo(Membership::class); }
    public function reviewer() { return $this->belongsTo(User::class, 'reviewer_id'); }
}
