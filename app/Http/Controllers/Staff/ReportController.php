<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Membership;
use App\Models\MembershipPeriod;
use App\Models\Participation;
use App\Models\Project;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public const TYPES = [
        'activities' => 'Activities',
        'attendance' => 'Attendance (per volunteer per activity)',
        'volunteers' => 'Volunteers and approved hours',
        'members' => 'Membership list',
    ];

    public function index(Request $request)
    {
        [$headings, $rows] = $this->build($request);
        $type = $this->type($request);

        if ($request->query('format') === 'csv') return $this->csv($type, $headings, $rows);

        return view('staff.reports', [
            'type' => $type, 'types' => self::TYPES, 'headings' => $headings, 'rows' => $rows,
            'projects' => Project::orderBy('name')->get(), 'periods' => MembershipPeriod::orderByDesc('start_date')->get(),
            'f' => $request->only(['project', 'period', 'from', 'to']),
        ]);
    }

    private function type(Request $r): string
    {
        $t = $r->query('type', 'activities');
        return array_key_exists($t, self::TYPES) ? $t : 'activities';
    }

    private function build(Request $r): array
    {
        $r->validate(['from' => 'nullable|date', 'to' => 'nullable|date', 'project' => 'nullable|integer', 'period' => 'nullable|integer']);
        return match ($this->type($r)) {
            'attendance' => $this->attendance($r),
            'volunteers' => $this->volunteers($r),
            'members' => $this->members($r),
            default => $this->activities($r),
        };
    }

    private function activityQuery(Request $r)
    {
        return Activity::query()
            ->when($r->filled('project'), fn ($q) => $q->where('project_id', $r->query('project')))
            ->when($r->filled('from'), fn ($q) => $q->whereDate('start_at', '>=', $r->query('from')))
            ->when($r->filled('to'), fn ($q) => $q->whereDate('start_at', '<=', $r->query('to')));
    }

    private function activities(Request $r): array
    {
        $rows = $this->activityQuery($r)->with('project')->orderBy('start_at')->get()->map(fn ($a) => [
            $a->start_at->format('Y-m-d H:i'), $a->title, $a->project->name ?? '', $a->location, ucfirst($a->status),
            $a->capacity, $a->taken(),
        ])->all();
        return [['Date', 'Activity', 'Project', 'Location', 'Status', 'Capacity', 'Registered'], $rows];
    }

    private function attendance(Request $r): array
    {
        $ids = $this->activityQuery($r)->pluck('id');
        $rows = Registration::with(['user', 'activity', 'participation'])->whereIn('activity_id', $ids)
            ->where('status', 'registered')->get()
            ->sortBy(fn ($x) => $x->activity->start_at->format('Ymd').$x->user->name)
            ->map(fn ($x) => [
                $x->activity->start_at->format('Y-m-d'), $x->activity->title, $x->user->name, $x->user->email,
                $x->participation ? ucfirst($x->participation->attendance) : 'Not recorded',
                $x->participation ? $x->participation->hours : '',
                $x->participation ? ucfirst($x->participation->review_state) : '',
            ])->values()->all();
        return [['Date', 'Activity', 'Volunteer', 'Email', 'Attendance', 'Hours', 'Review'], $rows];
    }

    private function volunteers(Request $r): array
    {
        $ids = $this->activityQuery($r)->pluck('id');
        $parts = Participation::with('registration')->where('review_state', 'approved')
            ->whereHas('registration', fn ($q) => $q->whereIn('activity_id', $ids))->get();
        $by = $parts->groupBy(fn ($p) => $p->registration->user_id);
        $rows = User::whereIn('id', $by->keys())->orderBy('name')->get()->map(fn ($u) => [
            $u->name, $u->email, $by[$u->id]->count(), round($by[$u->id]->sum(fn ($p) => $p->hours), 2),
        ])->all();
        return [['Volunteer', 'Email', 'Activities attended', 'Approved hours'], $rows];
    }

    private function members(Request $r): array
    {
        $rows = Membership::with(['user', 'payment'])->when($r->filled('period'), fn ($q) => $q->where('period_id', $r->query('period')))
            ->get()->sortBy('user.name')->map(fn ($m) => [
                $m->user->name, $m->user->email, $m->user->phone ?? '', ucfirst($m->status),
                $m->payment ? ucfirst($m->payment->status) : '', $m->payment->reference ?? '',
            ])->values()->all();
        return [['Volunteer', 'Email', 'Phone', 'Membership', 'Payment', 'Reference'], $rows];
    }

    private function csv(string $type, array $headings, array $rows)
    {
        $guard = fn ($v) => is_string($v) && $v !== '' && str_contains("=+-@\t\r", $v[0]) ? "'".$v : $v;
        return response()->streamDownload(function () use ($headings, $rows, $guard) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headings, ',', '"', '');
            foreach ($rows as $row) fputcsv($out, array_map($guard, $row), ',', '"', '');
            fclose($out);
        }, "report-{$type}-".now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
