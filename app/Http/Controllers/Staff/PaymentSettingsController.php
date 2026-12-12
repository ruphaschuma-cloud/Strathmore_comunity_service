<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\MpesaRequest;
use App\Models\MpesaSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PaymentSettingsController extends Controller
{
    public function edit()
    {
        return view('staff.payment_settings', [
            's' => MpesaSetting::current(),
            'recent' => MpesaRequest::with('user')->latest()->take(15)->get(),
        ]);
    }

    public function update(Request $request)
    {
        $s = MpesaSetting::current();
        $d = $request->validate([
            'environment' => 'required|in:sandbox,production',
            'type' => 'required|in:paybill,till',
            'shortcode' => ['required', 'regex:/^\d{5,7}$/'],
            'till_number' => ['nullable', 'required_if:type,till', 'regex:/^\d{5,7}$/'],
            'account_reference' => ['nullable', 'regex:/^[A-Za-z0-9]{1,12}$/'],
            'passkey' => 'nullable|string|max:300',
            'consumer_key' => 'nullable|string|max:300',
            'consumer_secret' => 'nullable|string|max:300',
        ]);
        $fill = [
            'environment' => $d['environment'], 'type' => $d['type'], 'shortcode' => $d['shortcode'],
            'till_number' => $d['type'] === 'till' ? ($d['till_number'] ?? null) : null,
            'account_reference' => ($d['account_reference'] ?? null) ?: 'Membership',
            'enabled' => $request->boolean('enabled'), 'updated_by' => $request->user()->id,
        ];
        foreach (['passkey', 'consumer_key', 'consumer_secret'] as $f) { // blank means keep the saved value
            if (filled($d[$f] ?? null)) $fill[$f] = trim($d[$f]);
        }
        $s->fill($fill);
        if ($s->enabled && ! $s->isReady()) {
            return back()->withInput()->with('error', 'To switch M-Pesa on, fill in every field, including the passkey, consumer key and consumer secret.');
        }
        $s->save();
        AuditLog::record($request->user()->id, 'update_payment_account', "shortcode:{$s->shortcode} env:{$s->environment} enabled:".($s->enabled ? 'yes' : 'no')); // never log secrets
        return back()->with('ok', 'Payment account saved. New payments use it straight away.');
    }

    public function newToken(Request $request)
    {
        $s = MpesaSetting::current();
        $s->update(['callback_token' => Str::random(40)]);
        AuditLog::record($request->user()->id, 'rotate_callback_token', 'mpesa_settings');
        return back()->with('ok', 'New callback address created.');
    }
}
