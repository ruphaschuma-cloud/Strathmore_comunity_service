<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MembershipPeriod extends Model
{
    protected $guarded = [];
    protected $casts = ['start_date' => 'date', 'end_date' => 'date'];

    public static function current(): ?self
    {
        return static::whereDate('start_date', '<=', today())->whereDate('end_date', '>=', today())
            ->orderByDesc('start_date')->first();
    }
}
