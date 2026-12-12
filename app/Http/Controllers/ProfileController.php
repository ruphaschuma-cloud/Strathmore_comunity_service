<?php

namespace App\Http\Controllers;

use App\Models\Participation;
use App\Services\Mpesa;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    private function history(Request $request)
    {
        return Participation::with('registration.activity')
            ->where('attendance', 'attended')
            ->whereHas('registration', fn ($q) => $q->where('user_id', $request->user()->id))
            ->get()->sortByDesc(fn ($p) => $p->registration->activity->start_at)->values();
    }

    public function edit(Request $request)
    {
        $h = $this->history($request);
        return view('profile.edit', [
            'attended' => $h->count(),
            'hours' => round($h->where('review_state', 'approved')->sum(fn ($p) => $p->hours), 1),
        ]);
    }

    public function activities(Request $request)
    {
        $h = $this->history($request);
        return view('profile.activities', [
            'history' => $h,
            'hours' => round($h->where('review_state', 'approved')->sum(fn ($p) => $p->hours), 1),
        ]);
    }

    public function update(Request $request)
    {
        $d = $request->validate(['name' => 'required|string|max:120', 'phone' => 'nullable|string|max:20']);
        $phone = null;
        if (filled($d['phone'] ?? null)) {
            $phone = Mpesa::normalizePhone($d['phone']);
            if (! $phone) return back()->withInput()->withErrors(['phone' => 'Enter a valid Safaricom number like 0712345678.']);
        }
        $request->user()->update(['name' => $d['name'], 'phone' => $phone]);
        return back()->with('ok', 'Profile saved.');
    }

    public function password(Request $request)
    {
        $d = $request->validate(['current_password' => 'required|current_password', 'password' => 'required|string|min:8|confirmed']);
        $request->user()->update(['password' => $d['password']]);
        return back()->with('ok', 'Password changed.');
    }
}
