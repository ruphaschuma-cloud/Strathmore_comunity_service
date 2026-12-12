<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\AuditLog;
use App\Models\Leadership;
use App\Models\Notice;
use App\Models\Participation;
use App\Models\Partner;
use App\Models\Project;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\User;
use App\Models\VolunteerOfWeek;
use App\Models\MembershipPeriod;
use App\Models\Membership;
use App\Services\Registrar;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class StaffController extends Controller
{
    public function dashboard()
    {
        return view('staff.dashboard', [
            'pendingPayments' => Payment::where('status', 'pending')->count(),
            'pendingService' => Participation::where('review_state', 'submitted')->count(),
            'activityCount' => Activity::whereIn('status', ['published', 'closed'])->count(),
            'upcoming' => Activity::whereIn('status', ['draft', 'published', 'closed'])->where('end_at', '>=', now())->orderBy('start_at')->take(8)->get(),
        ]);
    }

    // ---------- activities ----------
    public function activities()
    {
        return view('staff.activities', ['activities' => Activity::with('project')->orderByDesc('start_at')->get()]);
    }

    public function createActivity()
    {
        return view('staff.activity_form', ['a' => new Activity(['capacity' => 20, 'effort_level' => 'moderate']), 'partners' => Partner::orderBy('name')->get(), 'projects' => Project::orderBy('name')->get()]);
    }

    public function storeActivity(Request $request)
    {
        $a = Activity::create($this->activityData($request) + ['created_by' => $request->user()->id, 'status' => 'draft']);
        AuditLog::record($request->user()->id, 'create_activity', "activity:{$a->id}");
        return redirect()->route('staff.activities.edit', $a)->with('ok', 'Draft saved. Publish it when ready.');
    }

    public function editActivity(Activity $activity)
    {
        $activity->load('leaderships.user');
        $roster = Registration::with('user')->where('activity_id', $activity->id)->where('status', 'registered')->get();
        return view('staff.activity_form', ['a' => $activity, 'partners' => Partner::orderBy('name')->get(), 'projects' => Project::orderBy('name')->get(), 'roster' => $roster]);
    }

    public function roster(Activity $activity)
    {
        $roster = Registration::with('user')->where('activity_id', $activity->id)
            ->where('status', 'registered')->get()->sortBy('user.name')->values();
        return view('staff.roster', ['a' => $activity, 'roster' => $roster]);
    }

    // ---------- projects ----------
    public function projects()
    {
        return view('staff.projects', ['projects' => Project::withCount('activities')->orderBy('name')->get()]);
    }

    public function storeProject(Request $request)
    {
        $d = $request->validate(['name' => 'required|max:120', 'description' => 'nullable|max:600']);
        $p = Project::create($d + ['active' => true]);
        AuditLog::record($request->user()->id, 'create_project', "project:{$p->id}");
        return back()->with('ok', 'Project added. Choose it when you create or edit an activity.');
    }

    public function updateProject(Request $request, Project $project)
    {
        $d = $request->validate(['name' => 'required|max:120', 'description' => 'nullable|max:600']);
        $project->update($d + ['active' => $request->boolean('active')]);
        AuditLog::record($request->user()->id, 'update_project', "project:{$project->id}");
        return back()->with('ok', 'Project saved.');
    }

    public function updateActivity(Request $request, Activity $activity)
    {
        $before = [$activity->start_at, $activity->location];
        $activity->update($this->activityData($request, $activity->taken()));
        if ($activity->status !== 'draft' && ($before[0]->ne($activity->start_at) || $before[1] !== $activity->location)) {
            foreach ($activity->registrations()->where('status', 'registered')->get() as $r) {
                Notice::send($r->user_id, "Schedule or location changed for {$activity->title}. Please check the details.");
            }
        }
        AuditLog::record($request->user()->id, 'update_activity', "activity:{$activity->id}");
        return back()->with('ok', 'Activity updated.');
    }

    private function activityData(Request $r, int $minCapacity = 1): array
    {
        return $r->validate([
            'title' => 'required|max:150', 'purpose' => 'required', 'category' => 'nullable|max:60',
            'project_id' => 'nullable|exists:projects,id', 'partner_id' => 'nullable|exists:partners,id', 'location' => 'required|max:150',
            'start_at' => 'required|date', 'end_at' => 'required|date|after:start_at',
            'registration_opens' => 'nullable|date', 'registration_deadline' => 'nullable|date|before_or_equal:start_at',
            'capacity' => 'required|integer|min:'.max($minCapacity, 1), 'eligibility' => 'nullable|max:200',
            'requirements' => 'nullable', 'staff_notes' => 'nullable', 'effort_level' => 'required|in:light,moderate,high',
        ]);
    }

    public function setStatus(Request $request, Activity $activity)
    {
        $to = $request->validate(['status' => 'required|in:published,closed,completed,archived,cancelled', 'reason' => 'nullable|max:300'])['status'];
        $reason = trim((string) $request->input('reason'));
        if ($to === 'cancelled') {
            if (! in_array($activity->status, ['draft', 'published', 'closed'])) return back()->with('error', 'Only activities not yet completed can be cancelled.');
            if ($reason === '') return back()->with('error', 'A reason is required to cancel.');
            $activity->update(['status' => 'cancelled', 'cancel_reason' => $reason, 'featured' => false]);
            foreach ($activity->registrations()->where('status', 'registered')->get() as $r) {
                Notice::send($r->user_id, "{$activity->title} was cancelled: {$reason}");
            }
        } else {
            if (! in_array($to, Activity::TRANSITIONS[$activity->status] ?? [])) return back()->with('error', "Cannot move from {$activity->status} to {$to}.");
            if ($activity->status === 'closed' && $to === 'published' && $reason === '') return back()->with('error', 'Give a reason for reopening registration.');
            $activity->update(['status' => $to]);
        }
        AuditLog::record($request->user()->id, "activity_{$to}", "activity:{$activity->id}", $reason ?: null);
        return back()->with('ok', "Status is now {$activity->status}.");
    }

    public function feature(Request $request, Activity $activity)
    {
        if (in_array($activity->status, ['draft', 'cancelled', 'archived'])) return back()->with('error', 'Only live activities can be featured.');
        DB::transaction(function () use ($activity) {
            $on = ! $activity->featured;
            Activity::where('featured', true)->update(['featured' => false]);
            $activity->update(['featured' => $on]);
        });
        return back()->with('ok', $activity->featured ? 'Featured as Activity of the Week.' : 'Removed from featured.');
    }

    public function addLeader(Request $request, Activity $activity)
    {
        $email = $request->validate(['email' => 'required|email|exists:users,email'])['email'];
        $user = User::where('email', $email)->first();
        Leadership::firstOrCreate(['activity_id' => $activity->id, 'user_id' => $user->id]);
        Notice::send($user->id, "You were assigned to lead {$activity->title}.");
        AuditLog::record($request->user()->id, 'assign_leader', "activity:{$activity->id} user:{$user->id}");
        return back()->with('ok', "{$user->name} is now a leader.");
    }

    public function removeLeader(Request $request, Activity $activity, Leadership $leadership)
    {
        abort_unless($leadership->activity_id === $activity->id, 404);
        if (in_array($activity->status, ['completed', 'archived'])) return back()->with('error', 'Leadership of a completed activity is kept as history.');
        $leadership->delete();
        AuditLog::record($request->user()->id, 'remove_leader', "activity:{$activity->id} user:{$leadership->user_id}");
        return back()->with('ok', 'Leader removed.');
    }

    public function allocate(Request $request, Activity $activity)
    {
        $email = $request->validate(['email' => 'required|email|exists:users,email'])['email'];
        try {
            Registrar::register(User::where('email', $email)->first(), $activity, $request->user());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
        return back()->with('ok', 'Volunteer allocated.');
    }

    // ---------- payments ----------
    public function payments()
    {
        return view('staff.payments', [
            'pending' => Payment::with('membership.user', 'membership.period')->where('status', 'pending')->oldest()->get(),
            'recent' => Payment::with('membership.user', 'membership.period', 'reviewer')->where('status', '!=', 'pending')->latest('reviewed_at')->take(15)->get(),
        ]);
    }

    public function reviewPayment(Request $request, Payment $payment)
    {
        $data = $request->validate(['decision' => 'required|in:approve,reject', 'reason' => 'nullable|max:300']);
        if ($data['decision'] === 'reject' && trim((string) $data['reason']) === '') return back()->with('error', 'A reason is required to reject.');

        $result = DB::transaction(function () use ($request, $payment, $data) {
            $p = Payment::whereKey($payment->id)->lockForUpdate()->first();
            if ($p->status !== 'pending') return 'Already reviewed — nothing changed.'; // repeat-safe
            $m = $p->membership;
            if ($m->user_id === $request->user()->id) return 'You cannot review your own payment.';
            $approve = $data['decision'] === 'approve';
            $p->update(['status' => $approve ? 'approved' : 'rejected', 'reason' => $approve ? null : $data['reason'],
                'reviewer_id' => $request->user()->id, 'reviewed_at' => now()]);
            $m->update(['status' => $approve ? 'active' : 'rejected']);
            Notice::send($m->user_id, $approve ? 'Your membership payment was verified. You can now register for activities.'
                : "Your membership payment was rejected: {$data['reason']}");
            AuditLog::record($request->user()->id, $approve ? 'approve_payment' : 'reject_payment', "payment:{$p->id}", $data['reason'] ?? null);
            return null;
        });
        return back()->with($result ? 'error' : 'ok', $result ?? 'Payment reviewed.');
    }

    public function evidence(Payment $payment)
    {
        abort_unless($payment->evidence_path && Storage::exists($payment->evidence_path), 404);
        return Storage::download($payment->evidence_path);
    }

    public function periods()
    {
        return view('staff.periods', ['periods' => MembershipPeriod::orderByDesc('start_date')->get()]);
    }

    public function storePeriod(Request $request)
    {
        $d = $request->validate(['name' => 'required|max:80', 'start_date' => 'required|date', 'end_date' => 'required|date|after:start_date', 'fee' => 'required|numeric|min:0']);
        $p = MembershipPeriod::create($d + ['currency' => 'KES']);
        AuditLog::record($request->user()->id, 'create_period', "period:{$p->id}");
        return back()->with('ok', 'Membership period created.');
    }

    // ---------- service review ----------
    public function reviews()
    {
        return view('staff.reviews', ['items' => Participation::with('registration.user', 'registration.activity')->where('review_state', 'submitted')->oldest()->get()]);
    }

    public function reviewService(Request $request, Participation $participation)
    {
        $data = $request->validate(['decision' => 'required|in:approve,reject', 'note' => 'nullable|max:300']);
        $owner = $participation->registration->user_id;
        if ($owner === $request->user()->id || $participation->submitted_by === $request->user()->id) {
            return back()->with('error', 'You cannot approve your own or your own submitted records. Another staff member must review.');
        }
        if ($participation->review_state !== 'submitted') return back()->with('error', 'Already reviewed.');
        if ($data['decision'] === 'reject' && trim((string) $data['note']) === '') return back()->with('error', 'A reason is required to return a record.');
        $approve = $data['decision'] === 'approve';
        $participation->update(['review_state' => $approve ? 'approved' : 'rejected', 'reviewer_id' => $request->user()->id,
            'reviewed_at' => now(), 'review_note' => $approve ? $participation->review_note : $data['note']]);
        Notice::send($owner, $approve ? "Your service record for {$participation->registration->activity->title} was approved."
            : "Your service record for {$participation->registration->activity->title} was returned: {$data['note']}");
        AuditLog::record($request->user()->id, $approve ? 'approve_service' : 'reject_service', "participation:{$participation->id}", $data['note'] ?? null);
        return back()->with('ok', 'Record reviewed.');
    }

    // ---------- partners ----------
    public function partners()
    {
        return view('staff.partners', ['partners' => Partner::orderBy('name')->get()]);
    }

    public function storePartner(Request $request)
    {
        Partner::create($request->validate(['name' => 'required|max:150', 'contact_person' => 'nullable|max:120', 'contact_details' => 'nullable|max:200']));
        return back()->with('ok', 'Partner added.');
    }

    // ---------- recognition ----------
    public function recognition()
    {
        return view('staff.recognition', ['posts' => VolunteerOfWeek::with('user')->latest()->take(10)->get()]);
    }

    public function storeRecognition(Request $request)
    {
        $d = $request->validate(['email' => 'required|email|exists:users,email', 'text' => 'required|max:600',
            'consent' => 'accepted', 'start_date' => 'required|date', 'end_date' => 'required|date|after_or_equal:start_date']);
        $u = User::where('email', $d['email'])->first();
        VolunteerOfWeek::create(['user_id' => $u->id, 'text' => $d['text'], 'consent' => true, 'start_date' => $d['start_date'],
            'end_date' => $d['end_date'], 'published_by' => $request->user()->id]);
        AuditLog::record($request->user()->id, 'publish_volunteer_of_week', "user:{$u->id}");
        return back()->with('ok', 'Published for the chosen dates.');
    }
}
