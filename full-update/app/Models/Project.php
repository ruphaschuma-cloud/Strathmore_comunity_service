<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Project extends Model
{
    protected $guarded = [];
    protected $casts = ['active' => 'boolean'];

    public function activities() { return $this->hasMany(Activity::class); }

    public function getRouteKey()
    {
        return rtrim($this->getKey().'-'.Str::slug($this->name), '-');
    }

    public function resolveRouteBinding($value, $field = null)
    {
        return $this->whereKey((int) $value)->first();
    }
}
