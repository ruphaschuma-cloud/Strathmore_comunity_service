<?php

namespace App\Http\Controllers;

use App\Models\Participation;
use App\Models\Registration;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $u = $request->user();
        $regs = Registration::with('activity', 'participation')->where('user_id', $u->id)
            ->where('status', 'registered')->get()->sortBy('activity.start_at');
        $upcoming = $regs->filter(fn ($r) => $r->activity->end_at->isFuture() && $r->activity->status !== 'cancelled');
        $history = Participation::with('registration.activity')
            ->whereHas('registration', fn ($q) => $q->where('user_id', $u->id))->latest()->get();
        $approved = $history->where('review_state', 'approved')->sum('hours');
        $pending = $history->where('review_state', 'submitted')->sum('hours');
        $notices = $u->notices()->where('read', false)->take(5)->get();
        return view('dashboard.volunteer', ['state' => $u->membershipState()] + compact('upcoming', 'history', 'approved', 'pending', 'notices'));
    }

    public function readNotices(Request $request)
    {
        \App\Models\Notice::where('user_id', $request->user()->id)->update(['read' => true]);
        return back();
    }
}
