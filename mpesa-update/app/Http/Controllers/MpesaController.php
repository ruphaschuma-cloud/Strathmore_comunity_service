<?php

namespace App\Http\Controllers;

use App\Models\MembershipPeriod;
use App\Models\MpesaRequest;
use App\Models\MpesaSetting;
use App\Services\Mpesa;
use Illuminate\Http\Request;

class MpesaController extends Controller
{
    public function pay(Request $request)
    {
        $u = $request->user();
        $data = $request->validate(['phone' => 'required|string|max:20']);
        $phone = Mpesa::normalizePhone($data['phone']);
        if (! $phone) return back()->withErrors(['phone' => 'Enter a Safaricom number like 0712345678.'])->withInput();
        if ($u->suspended) abort(403);

        $period = MembershipPeriod::current();
        if (! $period) return back()->with('error', 'No membership period is open yet.');
        if ($u->isActiveMember()) return back()->with('error', 'Your membership is already active.');

        try {
            Mpesa::make()->push($u, $period, $phone);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
        return redirect()->route('membership')->with('ok', 'Check your phone and enter your M-Pesa PIN to approve the payment.');
    }

    public function status(Request $request, MpesaRequest $mpesaRequest)
    {
        abort_unless($mpesaRequest->user_id === $request->user()->id, 403);
        $r = Mpesa::make()->refresh($mpesaRequest);
        $msg = match ($r->status) {
            'paid' => 'Payment received. Your membership is active.',
            'review' => $r->result_desc ?: 'Payment received. Staff will review it.',
            'cancelled' => 'The payment was cancelled on your phone.',
            'failed' => $r->result_desc ?: 'The payment did not go through.',
            default => 'Waiting for you to approve on your phone...',
        };
        return response()->json(['status' => $r->status, 'final' => $r->isFinal(), 'message' => $msg]);
    }

    /** Safaricom calls this. It is public, so the URL carries a secret token and the result is re-checked with Safaricom. */
    public function callback(Request $request, string $token)
    {
        abort_unless(hash_equals(MpesaSetting::current()->callback_token, $token), 404);
        try {
            Mpesa::make()->handleCallback($request->json()->all());
        } catch (\Throwable $e) {
            report($e);
        }
        return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
    }
}
