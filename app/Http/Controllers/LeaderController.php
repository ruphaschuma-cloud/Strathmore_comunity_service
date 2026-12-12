<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\Notice;
use App\Models\Participation;
use App\Models\Registration;
use Carbon\Carbon;
use Illuminate\Http\Request;

class LeaderController extends Controller
{
    public function index(Request $request)
    {
        $activities = Activity::whereHas('leaderships', fn ($q) => $q->where('user_id', $request->user()->id))
            ->orderByDesc('start_at')->get();
        return view('leader.index', compact('activities'));
    }

    public function show(Request $request, Activity $activity)
    {
        $this->authorizeLeader($request, $activity);
        $regs = Registration::with('user', 'participation')->where('activity_id', $activity->id)
            ->where('status', 'registered')->get();
        $announcements = $activity->announcements()->with('author')->get();
        return view('leader.show', compact('activity', 'regs', 'announcements'));
    }

    /** A leader posts an update or important information; every registered volunteer gets a notice. */
    public function announce(Request $request, Activity $activity)
    {
        $this->authorizeLeader($request, $activity);
        $d = $request->validate(['message' => 'required|string|max:500']);
        $me = $request->user();
        Announcement::create(['activity_id' => $activity->id, 'user_id' => $me->id, 'message' => $d['message']]);

        $notice = mb_substr("{$activity->title}: {$d['message']}", 0, 300);
        $ids = Registration::where('activity_id', $activity->id)->where('status', 'registered')->where('user_id', '!=', $me->id)->pluck('user_id');
        foreach ($ids as $uid) Notice::send($uid, $notice);
        return back()->with('ok', 'Posted. '.$ids->count().' volunteer(s) notified.');
    }

    public function removeAnnouncement(Request $request, Activity $activity, Announcement $announcement)
    {
        $this->authorizeLeader($request, $activity);
        abort_unless($announcement->activity_id === $activity->id, 404);
        $announcement->delete();
        return back()->with('ok', 'Update removed.');
    }

    public function save(Request $request, Activity $activity)
    {
        $this->authorizeLeader($request, $activity);
        $me = $request->user();
        $errors = [];
        $saved = 0;

        foreach ((array) $request->input('rows', []) as $regId => $row) {
            $att = $row['attendance'] ?? '';
            if (! in_array($att, ['attended', 'absent', 'excused'], true)) continue;

            $reg = Registration::with('user', 'participation')->where('activity_id', $activity->id)
                ->where('status', 'registered')->find($regId);
            if (! $reg) continue;
            $name = $reg->user->name;
            if ($reg->user_id === $me->id) { $errors[] = "{$name}: you cannot record your own attendance; staff will."; continue; }

            $existing = $reg->participation;
            $reason = trim($row['reason'] ?? '');
            if ($existing?->review_state === 'approved' && $reason === '') {
                $errors[] = "{$name}: a reason is required to change an approved record."; continue;
            }

            $start = $end = null;
            $break = 0;
            if ($att === 'attended') {
                try {
                    $start = ! empty($row['start']) ? Carbon::parse($row['start']) : null;
                    $end = ! empty($row['end']) ? Carbon::parse($row['end']) : null;
                } catch (\Throwable $e) { $errors[] = "{$name}: invalid date or time."; continue; }
                $break = max((int) ($row['break'] ?? 0), 0);
                if (! $start || ! $end) { $errors[] = "{$name}: start and end times are required."; continue; }
                if ($end->lte($start)) { $errors[] = "{$name}: end time must be after start time."; continue; }
                if ($break >= $start->diffInMinutes($end)) { $errors[] = "{$name}: breaks cannot cover the whole service time."; continue; }
                $clash = Participation::where('attendance', 'attended')->where('review_state', '!=', 'rejected')
                    ->where('registration_id', '!=', $reg->id)
                    ->whereHas('registration', fn ($q) => $q->where('user_id', $reg->user_id))
                    ->where('actual_start', '<', $end)->where('actual_end', '>', $start)->exists();
                if ($clash) { $errors[] = "{$name}: these times overlap another service claim."; continue; }
            }

            $effort = in_array($row['effort'] ?? '', ['light', 'moderate', 'high'], true) ? $row['effort'] : 'moderate';
            Participation::updateOrCreate(['registration_id' => $reg->id], [
                'attendance' => $att, 'actual_start' => $start, 'actual_end' => $end, 'break_minutes' => $break,
                'tasks' => $att === 'attended' ? ($row['tasks'] ?? null) : null, 'effort_level' => $effort,
                'review_state' => 'submitted', 'submitted_by' => $me->id, 'reviewer_id' => null, 'reviewed_at' => null,
                'review_note' => $reason ?: null,
            ]);
            if ($existing?->review_state === 'approved') {
                AuditLog::record($me->id, 'change_approved_service', "registration:{$reg->id}", $reason);
            }
            $saved++;
        }

        $back = redirect()->route('leader.show', $activity);
        if ($saved) $back->with('ok', "{$saved} record(s) submitted to staff for verification.");
        return $errors ? $back->with('errors_list', $errors) : $back;
    }

    private function authorizeLeader(Request $request, Activity $activity): void
    {
        abort_unless($request->user()->leadsActivity($activity), 403); // assigned activities only
    }
}
