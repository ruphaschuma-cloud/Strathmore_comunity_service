<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\Leadership;
use App\Models\Membership;
use App\Models\MembershipPeriod;
use App\Models\Participation;
use App\Models\Partner;
use App\Models\Project;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\User;
use App\Models\UserRole;
use App\Models\VolunteerOfWeek;
use Illuminate\Database\Seeder;

/** Synthetic test data only. Every account uses the password: test1234 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $make = function (string $handle, string $name, array $extra = []) {
            $u = User::create(['name' => $name, 'email' => "{$handle}@strathmore.edu", 'password' => 'test1234']);
            foreach (array_merge(['volunteer'], $extra) as $r) UserRole::create(['user_id' => $u->id, 'role' => $r]);
            return $u;
        };
        $admin = $make('test_admin', 'Test Admin', ['admin', 'staff', 'payment_reviewer']);
        $staff = $make('test_staff', 'Test Staff', ['staff', 'payment_reviewer']);
        $leader = $make('test_leader', 'Test Leader');
        $v1 = $make('test_volunteer1', 'Amina Volunteer');
        $v2 = $make('test_volunteer2', 'Brian Volunteer');
        $v3 = $make('test_volunteer3', 'Carol Volunteer');

        $start = now()->subMonths(3)->startOfMonth();
        $period = MembershipPeriod::create(['name' => $start->format('Y').'/'.$start->copy()->addYear()->format('y'),
            'start_date' => $start, 'end_date' => $start->copy()->addYear()->subDay(), 'fee' => 500, 'currency' => 'KES']);

        foreach ([[$leader, 'DEMO-000', 'approved'], [$v1, 'DEMO-001', 'approved'], [$v2, 'DEMO-002', 'pending']] as [$u, $ref, $st]) {
            $m = Membership::create(['user_id' => $u->id, 'period_id' => $period->id, 'status' => $st === 'approved' ? 'active' : 'pending']);
            Payment::create(['membership_id' => $m->id, 'amount' => 500, 'currency' => 'KES', 'reference' => $ref, 'status' => $st,
                'reviewer_id' => $st === 'approved' ? $staff->id : null, 'reviewed_at' => $st === 'approved' ? now() : null]);
        }
        // test_volunteer3 has no membership: shows "Renewal required"

        $partner = Partner::create(['name' => 'Kayole Youth Network', 'contact_person' => 'Demo Contact', 'contact_details' => 'demo@example.org']);
        $mentor = Project::create(['name' => 'Mentorship', 'description' => 'Mentoring secondary school students on study skills, careers and life skills.', 'active' => true]);
        $green = Project::create(['name' => 'Environment', 'description' => 'Tree planting, clean-ups and recycling drives in our communities.', 'active' => true]);
        $day = fn (int $d, int $h) => now()->addDays($d)->setTime($h, 0);

        $a1 = Activity::create(['title' => 'Kayole Mentoring Day', 'purpose' => 'Mentor secondary school students on study skills and career paths.',
            'category' => 'Mentoring', 'project_id' => $mentor->id, 'partner_id' => $partner->id, 'location' => 'Kayole South Secondary School', 'start_at' => $day(5, 9), 'end_at' => $day(5, 14),
            'capacity' => 30, 'eligibility' => 'Active members', 'requirements' => "Smart casual dress\nBring a water bottle\nTransport: bus leaves campus at 8:00 AM",
            'staff_notes' => 'Internal: confirm bus booking.', 'effort_level' => 'moderate', 'status' => 'published', 'featured' => true, 'created_by' => $staff->id]);
        $a2 = Activity::create(['title' => 'Tree Planting at Karura', 'purpose' => 'Plant indigenous trees with the forest rangers.', 'category' => 'Environment', 'project_id' => $green->id,
            'location' => 'Karura Forest', 'start_at' => $day(12, 8), 'end_at' => $day(12, 13), 'capacity' => 2, 'requirements' => 'Closed shoes and gloves',
            'effort_level' => 'high', 'status' => 'published', 'created_by' => $staff->id]);
        Activity::create(['title' => 'Food Drive (draft)', 'purpose' => 'Collect and pack food parcels.', 'location' => 'Campus', 'start_at' => $day(20, 9),
            'end_at' => $day(20, 12), 'capacity' => 25, 'status' => 'draft', 'created_by' => $staff->id]);
        $a4 = Activity::create(['title' => 'Campus Clean-up', 'project_id' => $green->id, 'purpose' => 'Clean and sort recyclables around campus.', 'location' => 'Strathmore campus',
            'start_at' => $day(-14, 9), 'end_at' => $day(-14, 13), 'capacity' => 20, 'status' => 'completed', 'created_by' => $staff->id]);

        foreach ([$a1, $a2, $a4] as $a) Leadership::create(['activity_id' => $a->id, 'user_id' => $leader->id]);
        Registration::create(['activity_id' => $a1->id, 'user_id' => $v1->id]);
        $r = Registration::create(['activity_id' => $a4->id, 'user_id' => $v1->id]);
        Participation::create(['registration_id' => $r->id, 'attendance' => 'attended', 'actual_start' => $a4->start_at, 'actual_end' => $a4->end_at,
            'break_minutes' => 30, 'tasks' => 'Sorting recyclables', 'effort_level' => 'moderate', 'review_state' => 'submitted', 'submitted_by' => $leader->id]);

        VolunteerOfWeek::create(['user_id' => $v1->id, 'text' => 'Thank you for your steady, cheerful service this term.', 'consent' => true,
            'start_date' => today()->subDays(2), 'end_date' => today()->addDays(5), 'published_by' => $staff->id]);
    }
}
