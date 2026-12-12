<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Notice;
use App\Models\Registration;
use App\Models\User;
use App\Models\UserRole;
use App\Services\Reminders;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class ModulesTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $n, array $roles = []): User
    {
        $u = User::create(['name' => $n, 'email' => "$n@strathmore.edu", 'password' => 'test1234']);
        foreach (array_merge(['volunteer'], $roles) as $r) UserRole::create(['user_id' => $u->id, 'role' => $r]);
        return $u;
    }

    private function activity(array $o = []): Activity
    {
        return Activity::create($o + ['title' => 'Beach clean', 'purpose' => 'P', 'location' => 'L', 'start_at' => now()->addHours(20),
            'end_at' => now()->addHours(23), 'capacity' => 5, 'status' => 'published']);
    }

    public function test_only_admin_can_open_user_management(): void
    {
        $this->actingAs($this->user('staff', ['staff']))->get('/staff/users')->assertForbidden();
        $this->actingAs($this->user('admin', ['admin']))->get('/staff/users')->assertOk();
    }

    public function test_admin_can_grant_and_remove_roles(): void
    {
        $admin = $this->user('admin', ['admin']);
        $v = $this->user('vol');
        $this->actingAs($admin)->put("/staff/users/{$v->id}", ['name' => 'Vol', 'roles' => ['staff', 'payment_reviewer']])->assertRedirect();
        $v->refresh()->load('roles');
        $this->assertTrue($v->isStaff());
        $this->assertTrue($v->canReviewPayments());
        $this->actingAs($admin)->put("/staff/users/{$v->id}", ['name' => 'Vol', 'roles' => []]);
        $this->assertFalse($v->fresh()->load('roles')->isStaff());
        $this->assertTrue($v->fresh()->load('roles')->hasRole('volunteer'));
    }

    public function test_last_admin_and_self_are_protected(): void
    {
        $admin = $this->user('admin', ['admin']);
        $this->actingAs($admin)->put("/staff/users/{$admin->id}", ['name' => 'A', 'roles' => ['staff']]);
        $this->assertTrue($admin->fresh()->load('roles')->isAdmin());
        $this->actingAs($admin)->post("/staff/users/{$admin->id}/suspend", ['reason' => 'x']);
        $this->assertFalse((bool) $admin->fresh()->suspended);
    }

    public function test_suspend_and_restore(): void
    {
        $admin = $this->user('admin', ['admin']);
        $v = $this->user('vol');
        $this->actingAs($admin)->post("/staff/users/{$v->id}/suspend", ['reason' => 'No-shows']);
        $this->assertTrue($v->fresh()->suspended);
        $this->assertSame('suspended', $v->fresh()->membershipState()[0]);
        $this->actingAs($admin)->post("/staff/users/{$v->id}/restore");
        $this->assertFalse((bool) $v->fresh()->suspended);
    }

    public function test_admin_can_add_user(): void
    {
        $admin = $this->user('admin', ['admin']);
        $this->actingAs($admin)->post('/staff/users', ['name' => 'New', 'email' => 'new@strathmore.edu', 'password' => 'password99', 'roles' => ['staff']])->assertRedirect();
        $n = User::where('email', 'new@strathmore.edu')->first()->load('roles');
        $this->assertTrue($n->isStaff());
        $this->assertTrue(Hash::check('password99', $n->password));
    }

    public function test_reports_are_staff_only_and_csv_is_safe(): void
    {
        $this->actingAs($this->user('vol'))->get('/staff/reports')->assertForbidden();
        $this->activity(['title' => '=HYPERLINK("x")']);
        $r = $this->actingAs($this->user('staff', ['staff']))->get('/staff/reports?type=activities&format=csv');
        $r->assertOk();
        $body = $r->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $body);
        $this->assertStringContainsString("'=HYPERLINK", $body);
        $this->assertStringContainsString('Activity', $body);
    }

    public function test_every_report_type_renders(): void
    {
        $s = $this->user('staff', ['staff']);
        $this->activity();
        foreach (['activities', 'attendance', 'volunteers', 'members'] as $t) {
            $this->actingAs($s)->get("/staff/reports?type=$t")->assertOk();
        }
    }

    public function test_profile_update_normalizes_phone_and_changes_password(): void
    {
        $u = $this->user('vol');
        $this->actingAs($u)->put('/profile', ['name' => 'Vol Two', 'phone' => '0712345678'])->assertRedirect();
        $this->assertSame('254712345678', $u->fresh()->phone);
        $this->actingAs($u)->put('/profile', ['name' => 'Vol', 'phone' => '123'])->assertSessionHasErrors('phone');
        $this->actingAs($u)->put('/profile/password', ['current_password' => 'wrong', 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])->assertSessionHasErrors('current_password');
        $this->actingAs($u)->put('/profile/password', ['current_password' => 'test1234', 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('newpass123', $u->fresh()->password));
    }

    public function test_password_reset_flow(): void
    {
        Notification::fake();
        $u = $this->user('vol');
        $this->post('/forgot-password', ['email' => $u->email])->assertSessionHas('ok');
        Notification::assertSentTo($u, ResetPassword::class);
        $this->post('/forgot-password', ['email' => 'nobody@strathmore.edu'])->assertSessionHas('ok');

        $token = Password::createToken($u);
        $this->post('/reset-password', ['token' => $token, 'email' => $u->email, 'password' => 'brandnew99', 'password_confirmation' => 'brandnew99'])
            ->assertRedirect('/login');
        $this->assertTrue(Hash::check('brandnew99', $u->fresh()->password));
    }

    public function test_bell_shows_unread_and_list_marks_read(): void
    {
        $u = $this->user('vol');
        Notice::send($u->id, 'Hello there');
        $this->actingAs($u)->get('/profile')->assertSee('class="count"', false);
        $this->actingAs($u)->get('/notices')->assertOk()->assertSee('Hello there');
        $this->assertSame(0, $u->notices()->where('read', false)->count());
    }

    public function test_reminders_sent_once_to_registered_volunteers(): void
    {
        $a = $this->activity();
        $far = $this->activity(['title' => 'Far', 'start_at' => now()->addDays(10), 'end_at' => now()->addDays(10)->addHours(2)]);
        $v = $this->user('vol');
        Registration::create(['activity_id' => $a->id, 'user_id' => $v->id, 'status' => 'registered']);
        Registration::create(['activity_id' => $far->id, 'user_id' => $v->id, 'status' => 'registered']);

        $this->assertSame(1, Reminders::send());
        $this->assertSame(0, Reminders::send());
        $this->assertSame(1, Notice::where('user_id', $v->id)->count());
        $this->artisan('activities:remind')->assertSuccessful();
    }

    public function test_staff_button_sends_reminders(): void
    {
        $s = $this->user('staff', ['staff']);
        $this->actingAs($s)->post('/staff/reminders')->assertRedirect()->assertSessionHas('error');
        $a = $this->activity(['start_at' => now()->addDay()->endOfDay()->subHour(), 'end_at' => now()->addDay()->endOfDay()]);
        $v = $this->user('vol');
        Registration::create(['activity_id' => $a->id, 'user_id' => $v->id, 'status' => 'registered']);
        $this->actingAs($s)->post('/staff/reminders')->assertSessionHas('ok');
        $this->assertSame(1, Notice::where('user_id', $v->id)->count());
    }

    public function test_profile_summary_and_attended_list(): void
    {
        $u = $this->user('vol');
        $a = $this->activity(['title' => 'Tree planting']);
        $r = Registration::create(['activity_id' => $a->id, 'user_id' => $u->id, 'status' => 'registered']);
        \App\Models\Participation::create(['registration_id' => $r->id, 'attendance' => 'attended', 'actual_start' => now()->subHours(3),
            'actual_end' => now(), 'break_minutes' => 0, 'review_state' => 'approved']);
        $this->actingAs($u)->get('/profile')->assertOk()->assertSee('Activities attended')->assertSee('vol@strathmore.edu');
        $this->actingAs($u)->get('/profile/activities')->assertOk()->assertSee('Tree planting');
    }

    public function test_leader_posts_update_and_registered_volunteers_see_it(): void
    {
        $a = $this->activity();
        $leader = $this->user('lead');
        \App\Models\Leadership::create(['activity_id' => $a->id, 'user_id' => $leader->id]);
        $reg = $this->user('reg');
        $other = $this->user('other');
        Registration::create(['activity_id' => $a->id, 'user_id' => $reg->id, 'status' => 'registered']);

        $this->actingAs($leader)->post("/leader/{$a->id}/announce", ['message' => 'Meet at the gate at 7:45'])->assertSessionHas('ok');
        $this->assertSame(1, Notice::where('user_id', $reg->id)->count());
        $this->assertSame(0, Notice::where('user_id', $other->id)->count());
        $this->actingAs($reg)->get("/activities/{$a->id}")->assertSee('Meet at the gate at 7:45');
        $this->actingAs($other)->get("/activities/{$a->id}")->assertDontSee('Meet at the gate at 7:45');
        $this->actingAs($reg)->post("/leader/{$a->id}/announce", ['message' => 'x'])->assertForbidden();
    }

    public function test_existing_project_is_not_added_twice(): void
    {
        $s = $this->user('staff', ['staff']);
        $this->actingAs($s)->post('/staff/projects', ['name' => 'Tree Planting', 'description' => 'x'])->assertSessionHas('ok');
        $this->actingAs($s)->post('/staff/projects', ['name' => '  tree planting ', 'description' => 'y'])->assertSessionHas('error');
        $this->assertSame(1, \App\Models\Project::count());
    }

    public function test_only_leaders_and_staff_see_copy_link(): void
    {
        $a = $this->activity();
        $leader = $this->user('lead');
        \App\Models\Leadership::create(['activity_id' => $a->id, 'user_id' => $leader->id]);
        $this->get("/activities/{$a->id}")->assertOk()->assertDontSee('id="copy"', false);
        $this->actingAs($this->user('vol'))->get("/activities/{$a->id}")->assertDontSee('id="copy"', false);
        $this->actingAs($leader)->get("/activities/{$a->id}")->assertSee('id="copy"', false);
        $this->actingAs($this->user('staff', ['staff']))->get("/activities/{$a->id}")->assertSee('id="copy"', false);
    }
}
