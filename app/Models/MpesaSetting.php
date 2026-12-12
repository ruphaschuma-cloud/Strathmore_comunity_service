<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class MpesaSetting extends Model
{
    protected $guarded = [];
    protected $hidden = ['passkey', 'consumer_key', 'consumer_secret'];

    protected function casts(): array
    {
        return ['passkey' => 'encrypted', 'consumer_key' => 'encrypted', 'consumer_secret' => 'encrypted', 'enabled' => 'boolean'];
    }

    /** The single settings row (created on first use). */
    public static function current(): self
    {
        return static::first() ?? static::create(['callback_token' => Str::random(40)]);
    }

    public function isReady(): bool
    {
        return $this->enabled && $this->shortcode && $this->passkey && $this->consumer_key && $this->consumer_secret
            && ($this->type !== 'till' || $this->till_number);
    }
}
