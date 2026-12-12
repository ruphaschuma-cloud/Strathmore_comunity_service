<?php

namespace Tests\Feature;

use App\Models\Membership;
use App\Models\MembershipPeriod;
use App\Models\MpesaRequest;
use App\Models\MpesaSetting;
use App\Models\Payment;
use App\Models\User;
use App\Models\UserRole;
use App\Services\Mpesa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MpesaTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $n, array $roles = []): User
    {
        $u = User::create(['name' => $n, 'email' => "$n@strathmore.edu", 'password' => 'test1234']);
        foreach (array_merge(['volunteer'], $roles) as $r) UserRole::create(['user_id' => $u->id, 'role' => $r]);
        return $u;
    }

    private function ready(): MpesaSetting
    {
        $s = MpesaSetting::current();
        $s->update(['shortcode' => '174379', 'passkey' => 'PASS', 'consumer_key' => 'CK', 'consumer_secret' => 'CS', 'enabled' => true]);
        return $s;
    }

    private function fakeDaraja(string $queryCode = '0'): void
    {
        Http::fake([
            '*/oauth/v1/generate*' => Http::response(['access_token' => 'tok', 'expires_in' => '3599']),
            '*/mpesa/stkpush/v1/processrequest' => Http::response(['ResponseCode' => '0', 'CheckoutRequestID' => 'ws_CO_1', 'MerchantRequestID' => 'm1']),
            '*/mpesa/stkpushquery/v1/query' => Http::response(['ResultCode' => $queryCode, 'ResultDesc' => 'x']),
        ]);
    }

    private function period(): MembershipPeriod
    {
        return MembershipPeriod::create(['name' => 'P', 'start_date' => today()->subMonth(), 'end_date' => today()->addMonths(10), 'fee' => 500]);
    }

    private function callbackBody(int $code = 0, string $receipt = 'RCP123'): array
    {
        $cb = ['MerchantRequestID' => 'm1', 'CheckoutRequestID' => 'ws_CO_1', 'ResultCode' => $code, 'ResultDesc' => 'done'];
        if ($code === 0) {
            $cb['CallbackMetadata']['Item'] = [['Name' => 'Amount', 'Value' => 500], ['Name' => 'MpesaReceiptNumber', 'Value' => $receipt]];
        }
        return ['Body' => ['stkCallback' => $cb]];
    }

    public function test_phone_numbers_are_normalised(): void
    {
        $this->assertSame('254712345678', Mpesa::normalizePhone('0712345678'));
        $this->assertSame('254712345678', Mpesa::normalizePhone('+254 712 345 678'));
        $this->assertSame('254112345678', Mpesa::normalizePhone('0112345678'));
        $this->assertNull(Mpesa::normalizePhone('12345'));
    }

    public function test_only_admin_can_open_payment_account_and_secrets_are_encrypted(): void
    {
        $admin = $this->user('adm', ['admin', 'staff']);
        $staff = $this->user('stf', ['staff']);
        $this->actingAs($staff)->get('/staff/payment-settings')->assertForbidden();

        $this->actingAs($admin)->put('/staff/payment-settings', [
            'environment' => 'sandbox', 'type' => 'paybill', 'shortcode' => '174379', 'account_reference' => 'Fees',
            'passkey' => 'SECRETPASS', 'consumer_key' => 'CK', 'consumer_secret' => 'CS', 'enabled' => '1',
        ])->assertSessionHas('ok');

        $raw = DB::table('mpesa_settings')->first();
        $this->assertStringNotContainsString('SECRETPASS', $raw->passkey);
        $this->assertSame('SECRETPASS', MpesaSetting::current()->passkey);

        // changing the receiving account keeps saved secrets when left blank
        $this->actingAs($admin)->put('/staff/payment-settings', [
            'environment' => 'production', 'type' => 'till', 'shortcode' => '123456', 'till_number' => '654321', 'enabled' => '1',
        ])->assertSessionHas('ok');
        $s = MpesaSetting::current();
        $this->assertSame('654321', $s->till_number);
        $this->assertSame('SECRETPASS', $s->passkey);
    }

    public function test_cannot_switch_on_without_all_credentials(): void
    {
        $admin = $this->user('adm2', ['admin', 'staff']);
        $this->actingAs($admin)->put('/staff/payment-settings', ['environment' => 'sandbox', 'type' => 'paybill', 'shortcode' => '174379', 'enabled' => '1'])
            ->assertSessionHas('error');
        $this->assertFalse(MpesaSetting::current()->enabled);
    }

    public function test_stk_push_then_callback_activates_membership_once(): void
    {
        $this->period();
        $s = $this->ready();
        $this->fakeDaraja('0');
        $u = $this->user('vol');

        $this->actingAs($u)->post('/membership/pay', ['phone' => '0712345678'])->assertSessionHas('ok');
        $req = MpesaRequest::firstOrFail();
        $this->assertSame('pending', $req->status);
        $this->assertSame('254712345678', $req->phone);

        $url = '/pay/callback/'.$s->callback_token;
        $this->postJson($url, $this->callbackBody())->assertOk()->assertJson(['ResultCode' => 0]);
        $this->postJson($url, $this->callbackBody())->assertOk(); // Safaricom retry

        $this->assertSame('paid', $req->fresh()->status);
        $this->assertTrue($u->fresh()->isActiveMember());
        $this->assertSame(1, Payment::count());
        $this->assertSame('RCP123', Payment::first()->reference);
        $this->assertSame('approved', Payment::first()->status);
    }

    public function test_wrong_callback_token_is_rejected(): void
    {
        $this->ready();
        $this->postJson('/pay/callback/not-the-token', $this->callbackBody())->assertNotFound();
    }

    public function test_callback_is_not_trusted_unless_safaricom_confirms(): void
    {
        $this->period();
        $s = $this->ready();
        $this->fakeDaraja('1'); // Safaricom says the payment did not succeed
        $u = $this->user('vol2');
        $this->actingAs($u)->post('/membership/pay', ['phone' => '0712345678']);

        $this->postJson('/pay/callback/'.$s->callback_token, $this->callbackBody())->assertOk();
        $this->assertFalse($u->fresh()->isActiveMember());
        $this->assertSame(0, Membership::count());
    }

    public function test_cancelled_prompt_does_not_grant_membership(): void
    {
        $this->period();
        $s = $this->ready();
        $this->fakeDaraja('0');
        $u = $this->user('vol3');
        $this->actingAs($u)->post('/membership/pay', ['phone' => '0712345678']);

        $this->postJson('/pay/callback/'.$s->callback_token, $this->callbackBody(1032))->assertOk();
        $this->assertSame('cancelled', MpesaRequest::first()->status);
        $this->assertFalse($u->fresh()->isActiveMember());
    }

    public function test_status_check_confirms_payment_when_callback_never_arrives(): void
    {
        $this->period();
        $this->ready();
        $this->fakeDaraja('0');
        $u = $this->user('vol4');
        $this->actingAs($u)->post('/membership/pay', ['phone' => '0712345678']);
        $req = MpesaRequest::first();
        $req->forceFill(['created_at' => now()->subMinute()])->save();

        $this->actingAs($u)->getJson("/membership/pay/{$req->id}/status")->assertOk()->assertJson(['status' => 'paid', 'final' => true]);
        $this->assertTrue($u->fresh()->isActiveMember());
        $this->assertSame('ws_CO_1', Payment::first()->reference); // no receipt without a callback
    }

    public function test_another_member_cannot_read_my_payment_status(): void
    {
        $this->period();
        $this->ready();
        $this->fakeDaraja();
        $a = $this->user('owner'); $b = $this->user('other');
        $this->actingAs($a)->post('/membership/pay', ['phone' => '0712345678']);
        $this->actingAs($b)->getJson('/membership/pay/'.MpesaRequest::first()->id.'/status')->assertForbidden();
    }

    public function test_second_payment_never_overwrites_an_active_membership(): void
    {
        $p = $this->period();
        $s = $this->ready();
        $this->fakeDaraja('0');
        $u = $this->user('vol5');
        $m = Membership::create(['user_id' => $u->id, 'period_id' => $p->id, 'status' => 'active']);
        Payment::create(['membership_id' => $m->id, 'amount' => 500, 'reference' => 'FIRST', 'status' => 'approved']);
        MpesaRequest::create(['user_id' => $u->id, 'period_id' => $p->id, 'phone' => '254712345678', 'amount' => 500, 'shortcode' => '174379', 'checkout_request_id' => 'ws_CO_1']);

        $this->postJson('/pay/callback/'.$s->callback_token, $this->callbackBody(0, 'RCP999'))->assertOk();
        $this->assertSame('FIRST', Payment::first()->reference);
        $this->assertSame('review', MpesaRequest::first()->status);
    }
}
