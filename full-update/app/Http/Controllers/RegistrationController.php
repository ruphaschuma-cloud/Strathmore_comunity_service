<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Registration;
use App\Services\Registrar;
use DomainException;
use Illuminate\Http\Request;

class RegistrationController extends Controller
{
    public function store(Request $request, Activity $activity)
    {
        abort_if($activity->status === 'draft', 404);
        try {
            Registrar::register($request->user(), $activity);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
        return back()->with('ok', 'You are registered.');
    }

    public function destroy(Request $request, Activity $activity)
    {
        $reg = Registration::where('activity_id', $activity->id)->where('user_id', $request->user()->id)
            ->where('status', 'registered')->firstOrFail();
        if ($reg->participation()->exists() || $activity->start_at->isPast()) {
            return back()->with('error', 'This registration can no longer be cancelled.');
        }
        $reg->update(['status' => 'cancelled']);
        return back()->with('ok', 'Registration cancelled.');
    }
}
