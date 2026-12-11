<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Leadership;
use App\Models\Membership;
use App\Models\MembershipPeriod;
use App\Models\Participation;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\User;
use App\Models\UserRole;
use App\Services\Registrar;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommunityServiceTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $n, array $roles = []): User
    {
        $u = User::create(['name' => $n, 'email' => "$n@strathmore.edu", 'password' => 'test1234']);
        foreach (array_merge(['volunteer'], $roles) as $r) UserRole::create(['user_id' => $u->id, 'role' => $r]);
        return $u;
    }

    private function period(): MembershipPeriod
    {
        return MembershipPeriod::create(['name' => 'P', 'start_date' => today()->subMonth(), 'end_date' => today()->addMonths(10), 'fee' => 500]);
    }

    private function member(string $n, MembershipPeriod $p): User
    {
        $u = $this->user($n);
        Membership::create(['user_id' => $u->id, 'period_id' => $p->id, 'status' => 'active']);
        return $u;
    }

    private function activity(array $o = []): Activity
    {
        return Activity::create($o + ['title' => 'A', 'purpose' => 'P', 'location' => 'L', 'start_at' => now()->addDays(3),
            'end_at' => now()->addDays(3)->addHours(3), 'capacity' => 1, 'status' => 'published']);
    }

    public function test_draft_activity_is_not_visible_by_url(): void
    {
        $a = $this->activity(['status' => 'draft']);
        $this->get("/activities/{$a->id}")->assertNotFound();
    }

    public function test_cancelled_activity_still_shows_cancellation(): void
    {
        $a = $this->activity(['status' => 'cancelled', 'cancel_reason' => 'Heavy rain']);
        $this->get("/activities/{$a->id}")->assertOk()->assertSee('Heavy rain');
    }

    public function test_staff_notes_are_never_public(): void
    {
        $a = $this->activity(['staff_notes' => 'SECRET-NOTE']);
        $this->get("/activities/{$a->id}")->assertOk()->assertDontSee('SECRET-NOTE');
    }

    public function test_registration_requires_active_membership(): void
    {
        $this->period();
        $u = $this->user('nomember');
        $this->expectException(DomainException::class);
        Registrar::register($u, $this->activity());
    }

    public function test_last_place_goes_to_exactly_one_volunteer(): void
    {
        $p = $this->period();
        $a = $this->activity(['capacity' => 1]);
        Registrar::register($this->member('one', $p), $a);
        try {
            Registrar::register($this->member('two', $p), $a);
            $this->fail('Second registration should be refused');
        } catch (DomainException $e) {
            $this->assertStringContainsString('Full', $e->getMessage());
        }
        $this->assertSame(1, Registration::where('status', 'registered')->count());
    }

    public function test_expired_period_blocks_registration_but_keeps_history(): void
    {
        $old = MembershipPeriod::create(['name' => 'Old', 'start_date' => today()->subYear()->subMonth(), 'end_date' => today()->subMonth(), 'fee' => 500]);
        $u = $this->member('expired', $old);
        $this->assertFalse($u->isActiveMember());
        $this->assertSame(1, $u->memberships()->count());
    }

    public function test_login_returns_to_the_same_activity(): void
    {
        $a = $this->activity();
        $this->user('back');
        $this->get('/login?next=/activities/'.$a->id)->assertOk();
        $this->post('/login', ['email' => 'back@strathmore.edu', 'password' => 'test1234'])->assertRedirect("http://localhost/activities/{$a->id}");
    }

    public function test_staff_cannot_approve_own_payment_and_approval_is_repeat_safe(): void
    {
        $p = $this->period();
        $staff = $this->user('staffer', ['staff', 'payment_reviewer']);
        $other = $this->user('reviewer', ['staff', 'payment_reviewer']);
        $m = Membership::create(['user_id' => $staff->id, 'period_id' => $p->id, 'status' => 'pending']);
        $pay = Payment::create(['membership_id' => $m->id, 'amount' => 500, 'reference' => 'R1']);

        $this->actingAs($staff)->post("/staff/payments/{$pay->id}", ['decision' => 'approve'])->assertSessionHas('error');
        $this->assertSame('pending', $pay->fresh()->status);

        $this->actingAs($other)->post("/staff/payments/{$pay->id}", ['decision' => 'approve']);
        $this->actingAs($other)->post("/staff/payments/{$pay->id}", ['decision' => 'approve']); // retry
        $this->assertSame('approved', $pay->fresh()->status);
        $this->assertSame('active', $m->fresh()->status);
        $this->assertSame(1, Membership::count());
    }

    public function test_payment_reference_cannot_be_reused(): void
    {
        $p = $this->period();
        $a = $this->user('payer1'); $b = $this->user('payer2');
        $this->actingAs($a)->post('/membership', ['reference' => 'SAME'])->assertSessionDoesntHaveErrors();
        $this->actingAs($b)->post('/membership', ['reference' => 'SAME'])->assertSessionHasErrors('reference');
    }

    public function test_unassigned_user_cannot_open_leader_page(): void
    {
        $p = $this->period();
        $lead = $this->member('lead', $p);
        $intruder = $this->member('intruder', $p);
        $a = $this->activity();
        Leadership::create(['activity_id' => $a->id, 'user_id' => $lead->id]);
        $this->actingAs($intruder)->get("/leader/{$a->id}")->assertForbidden();
        $this->actingAs($lead)->get("/leader/{$a->id}")->assertOk();
    }

    public function test_leader_hours_use_actual_times_and_staff_approval_counts(): void
    {
        $p = $this->period();
        $lead = $this->member('lead2', $p);
        $vol = $this->member('vol', $p);
        $staff = $this->user('staff2', ['staff']);
        $a = $this->activity(['capacity' => 5]);
        Leadership::create(['activity_id' => $a->id, 'user_id' => $lead->id]);
        $reg = Registrar::register($vol, $a);

        $start = now()->addDays(3)->setTime(22, 0);
        $this->actingAs($lead)->post("/leader/{$a->id}", ['rows' => [$reg->id => [
            'attendance' => 'attended', 'start' => $start->format('Y-m-d\TH:i'), 'end' => $start->copy()->addHours(4)->format('Y-m-d\TH:i'), 'break' => 30, 'tasks' => 'Sorting']]]);
        $part = Participation::firstOrFail();
        $this->assertSame(3.5, $part->hours); // crosses midnight, minus 30 min break
        $this->assertSame('submitted', $part->review_state);

        $this->actingAs($staff)->post("/staff/reviews/{$part->id}", ['decision' => 'approve']);
        $this->assertSame('approved', $part->fresh()->review_state);
    }

    public function test_end_before_start_is_rejected(): void
    {
        $p = $this->period();
        $lead = $this->member('lead3', $p); $vol = $this->member('vol3', $p);
        $a = $this->activity(['capacity' => 5]);
        Leadership::create(['activity_id' => $a->id, 'user_id' => $lead->id]);
        $reg = Registrar::register($vol, $a);
        $this->actingAs($lead)->post("/leader/{$a->id}", ['rows' => [$reg->id => ['attendance' => 'attended', 'start' => '2027-01-01T10:00', 'end' => '2027-01-01T09:00']]]);
        $this->assertSame(0, Participation::count());
    }

    public function test_volunteer_cannot_reach_staff_area(): void
    {
        $this->actingAs($this->user('plain'))->get('/staff')->assertForbidden();
    }
}
