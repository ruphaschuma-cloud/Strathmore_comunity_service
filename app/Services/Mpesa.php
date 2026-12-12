<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Membership;
use App\Models\MembershipPeriod;
use App\Models\MpesaRequest;
use App\Models\MpesaSetting;
use App\Models\Notice;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/** M-Pesa Express (STK Push) through Safaricom Daraja. */
class Mpesa
{
    public function __construct(private MpesaSetting $s) {}

    public static function make(): self { return new self(MpesaSetting::current()); }

    public static function normalizePhone(string $raw): ?string
    {
        $p = preg_replace('/\D/', '', $raw);
        if (preg_match('/^0([17]\d{8})$/', $p, $m) || preg_match('/^([17]\d{8})$/', $p, $m)) return '254'.$m[1];
        if (preg_match('/^(254[17]\d{8})$/', $p, $m)) return $m[1];
        return null;
    }

    private function base(): string
    {
        return $this->s->environment === 'production' ? 'https://api.safaricom.co.ke' : 'https://sandbox.safaricom.co.ke';
    }

    private function token(): string
    {
        $key = 'daraja_token_'.md5($this->s->environment.$this->s->consumer_key);
        return Cache::remember($key, 3000, function () {
            $r = Http::withBasicAuth($this->s->consumer_key, $this->s->consumer_secret)->acceptJson()->timeout(20)
                ->get($this->base().'/oauth/v1/generate', ['grant_type' => 'client_credentials']);
            if (! $r->successful() || ! $r->json('access_token')) {
                throw new RuntimeException('Could not sign in to M-Pesa. Check the consumer key and secret.');
            }
            return $r->json('access_token');
        });
    }

    private function stamp(): array
    {
        $ts = now()->format('YmdHis'); // app timezone is Africa/Nairobi, which Safaricom expects
        return [$ts, base64_encode($this->s->shortcode.$this->s->passkey.$ts)];
    }

    private function call(string $path, array $payload): array
    {
        $r = Http::withToken($this->token())->acceptJson()->timeout(25)->post($this->base().$path, $payload);
        if (! $r->successful()) {
            Cache::forget('daraja_token_'.md5($this->s->environment.$this->s->consumer_key));
            throw new RuntimeException($r->json('errorMessage') ?: $r->json('ResponseDescription') ?: 'M-Pesa did not accept the request.');
        }
        return $r->json() ?? [];
    }

    /** Ask the member's phone to approve the membership fee. Returns the stored request. */
    public function push(User $user, MembershipPeriod $period, string $phone): MpesaRequest
    {
        if (! $this->s->isReady()) throw new RuntimeException('M-Pesa payments are not set up yet.');
        $amount = (int) ceil($period->fee);
        [$ts, $pwd] = $this->stamp();
        $till = $this->s->type === 'till';

        $res = $this->call('/mpesa/stkpush/v1/processrequest', [
            'BusinessShortCode' => $this->s->shortcode, 'Password' => $pwd, 'Timestamp' => $ts,
            'TransactionType' => $till ? 'CustomerBuyGoodsOnline' : 'CustomerPayBillOnline',
            'Amount' => $amount, 'PartyA' => $phone,
            'PartyB' => $till ? $this->s->till_number : $this->s->shortcode,
            'PhoneNumber' => $phone, 'CallBackURL' => route('pay.callback', $this->s->callback_token),
            'AccountReference' => Str::limit(preg_replace('/[^A-Za-z0-9]/', '', $this->s->account_reference) ?: 'Membership', 12, ''),
            'TransactionDesc' => 'Membership',
        ]);
        if ((string) ($res['ResponseCode'] ?? '') !== '0' || empty($res['CheckoutRequestID'])) {
            throw new RuntimeException($res['ResponseDescription'] ?? 'M-Pesa did not accept the request.');
        }
        return MpesaRequest::create([
            'user_id' => $user->id, 'period_id' => $period->id, 'phone' => $phone, 'amount' => $amount,
            'shortcode' => $this->s->shortcode, 'checkout_request_id' => $res['CheckoutRequestID'],
            'merchant_request_id' => $res['MerchantRequestID'] ?? null,
        ]);
    }

    /** Ask Safaricom directly what happened, so a forged callback can never grant membership. */
    private function query(MpesaRequest $r): ?array
    {
        [$ts, $pwd] = $this->stamp();
        try {
            return $this->call('/mpesa/stkpushquery/v1/query', [
                'BusinessShortCode' => $this->s->shortcode, 'Password' => $pwd, 'Timestamp' => $ts,
                'CheckoutRequestID' => $r->checkout_request_id,
            ]);
        } catch (\Throwable $e) {
            return null; // still processing, or Safaricom unreachable: try again on the next check
        }
    }

    /** Called by the callback and by the page's status checks. Safe to call repeatedly. */
    public function settle(MpesaRequest $r): MpesaRequest
    {
        $r->refresh();
        if ($r->isFinal()) return $r;

        $res = $this->query($r);
        if ($res === null || ! isset($res['ResultCode'])) return $r;

        $code = (string) $res['ResultCode'];
        if ($code !== '0') {
            $r->update(['status' => $code === '1032' ? 'cancelled' : 'failed', 'result_code' => $code, 'result_desc' => Str::limit($res['ResultDesc'] ?? '', 300, '')]);
            return $r;
        }
        return $this->applySuccess($r);
    }

    private function applySuccess(MpesaRequest $r): MpesaRequest
    {
        return DB::transaction(function () use ($r) {
            $r = MpesaRequest::whereKey($r->id)->lockForUpdate()->first();
            if ($r->isFinal()) return $r;

            $m = Membership::firstOrCreate(['user_id' => $r->user_id, 'period_id' => $r->period_id], ['status' => 'pending']);
            $ref = $r->receipt ?: $r->checkout_request_id;

            if ($m->status === 'active') { // already active: never overwrite the first payment
                $r->update(['status' => 'review', 'result_code' => '0', 'result_desc' => 'Paid twice. Membership was already active; consider a refund.']);
                AuditLog::record(null, 'mpesa_duplicate_payment', "membership:{$m->id}", $ref);
                return $r;
            }
            if ($r->paid_amount !== null && (float) $r->paid_amount < (float) $r->amount) {
                Payment::updateOrCreate(['membership_id' => $m->id], ['amount' => $r->paid_amount, 'currency' => 'KES', 'reference' => $ref,
                    'status' => 'pending', 'reason' => 'M-Pesa amount is less than the fee: staff to review']);
                $m->update(['status' => 'pending']);
                $r->update(['status' => 'review', 'result_code' => '0', 'result_desc' => 'Amount paid is less than the fee.']);
                return $r;
            }

            Payment::updateOrCreate(['membership_id' => $m->id], [
                'amount' => $r->amount, 'currency' => 'KES', 'reference' => $ref, 'status' => 'approved',
                'reason' => 'Verified automatically through M-Pesa', 'reviewer_id' => null, 'reviewed_at' => now(),
            ]);
            $m->update(['status' => 'active']);
            $r->update(['status' => 'paid', 'result_code' => '0', 'result_desc' => 'Verified']);
            Notice::send($r->user_id, 'Your M-Pesa payment was received. Your membership is active.');
            AuditLog::record(null, 'mpesa_payment_verified', "membership:{$m->id}", $ref);
            return $r;
        });
    }

    /** Record what Safaricom's callback says, then confirm it with a direct query. */
    public function handleCallback(array $payload): void
    {
        $cb = $payload['Body']['stkCallback'] ?? null;
        $r = $cb ? MpesaRequest::where('checkout_request_id', $cb['CheckoutRequestID'] ?? '')->first() : null;
        if (! $r || $r->isFinal()) return;

        $code = (string) ($cb['ResultCode'] ?? '');
        if ($code !== '0') {
            $r->update(['status' => $code === '1032' ? 'cancelled' : 'failed', 'result_code' => $code, 'result_desc' => Str::limit($cb['ResultDesc'] ?? '', 300, '')]);
            return;
        }
        $items = collect($cb['CallbackMetadata']['Item'] ?? [])->pluck('Value', 'Name');
        $receipt = $items->get('MpesaReceiptNumber');
        $r->update(['status' => 'callback_ok', 'result_code' => '0',
            'receipt' => $receipt && ! MpesaRequest::where('receipt', $receipt)->where('id', '!=', $r->id)->exists() ? $receipt : null,
            'paid_amount' => $items->get('Amount')]);
        $this->settle($r);
    }

    /** Used by the member's page while it waits. */
    public function refresh(MpesaRequest $r): MpesaRequest
    {
        if (! $r->isFinal() && ($r->status === 'callback_ok' || $r->created_at->diffInSeconds(now()) > 15)) {
            return $this->settle($r);
        }
        return $r;
    }
}
