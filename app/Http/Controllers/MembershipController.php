<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Membership;
use App\Models\MembershipPeriod;
use App\Models\MpesaRequest;
use App\Models\MpesaSetting;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MembershipController extends Controller
{
    public function show(Request $request)
    {
        $u = $request->user();
        $period = MembershipPeriod::current();
        $history = $u->memberships()->with('period', 'payment')->latest()->get();
        $mpesaReady = MpesaSetting::current()->isReady();
        $waiting = $mpesaReady ? MpesaRequest::where('user_id', $u->id)->whereIn('status', ['pending', 'callback_ok'])
            ->where('created_at', '>', now()->subMinutes(5))->latest()->first() : null;
        return view('membership.show', ['state' => $u->membershipState()] + compact('period', 'history', 'mpesaReady', 'waiting'));
    }

    public function submit(Request $request)
    {
        $u = $request->user();
        $period = MembershipPeriod::current();
        abort_unless($period, 404);
        abort_if($u->suspended, 403);

        $m = Membership::where('user_id', $u->id)->where('period_id', $period->id)->first();
        if ($m && $m->status !== 'rejected') {
            return back()->with('error', 'You already have a membership for this period.');
        }
        $data = $request->validate([
            'reference' => ['required', 'string', 'max:60', 'unique:payments,reference'.($m?->payment ? ','.$m->payment->id : '')],
            'evidence' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:4096',
        ]);

        DB::transaction(function () use ($u, $period, $m, $data, $request) {
            $m ??= Membership::create(['user_id' => $u->id, 'period_id' => $period->id]);
            $m->update(['status' => 'pending']);
            $path = $request->file('evidence')?->store('payment_evidence'); // private disk
            $fields = ['amount' => $period->fee, 'currency' => $period->currency, 'reference' => trim($data['reference']),
                'status' => 'pending', 'reason' => null, 'reviewer_id' => null, 'reviewed_at' => null];
            if ($path) $fields['evidence_path'] = $path;
            Payment::updateOrCreate(['membership_id' => $m->id], $fields);
        });
        return redirect()->route('membership')->with('ok', 'Payment submitted. Staff will verify it against the official record.');
    }
}
