<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RequireRole
{
    /** Usage: RequireRole::class.':staff' — roles: staff, admin, leader, payments */
    public function handle(Request $request, Closure $next, string $role)
    {
        $u = $request->user();
        $ok = $u && match ($role) {
            'staff' => $u->isStaff(),
            'admin' => $u->isAdmin(),
            'leader' => $u->isLeader(),
            'payments' => $u->canReviewPayments(),
            default => false,
        };
        abort_unless($ok, 403);
        return $next($request);
    }
}
