<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Mail;

class Notice extends Model
{
    protected $guarded = [];
    protected $casts = ['read' => 'boolean'];

    public function user() { return $this->belongsTo(User::class); }

    /** In-system notice; also emailed when NOTICE_EMAILS=true. Email failure never blocks the action. */
    public static function send(int $userId, string $message): void
    {
        static::create(['user_id' => $userId, 'message' => $message]);

        if (! env('NOTICE_EMAILS', false)) return;
        try {
            $email = User::whereKey($userId)->value('email');
            if ($email) Mail::raw($message, fn ($m) => $m->to($email)->subject('Strathmore Community Service'));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
