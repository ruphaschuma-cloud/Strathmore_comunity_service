<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Project;
use App\Models\Registration;

class PublicController extends Controller
{
    public function landing()
    {
        if (auth()->guest()) return redirect()->route('login'); // sign in comes first
        $featured = Activity::where('featured', true)->whereNotIn('status', ['draft', 'archived'])->first();
        $upcoming = Activity::where('status', 'published')->where('end_at', '>=', now())->orderBy('start_at')->take(6)->get();
        $projects = Project::where('active', true)->orderBy('name')
            ->withCount(['activities as live_count' => fn ($q) => $q->whereNotIn('status', ['draft', 'archived'])])->get();
        return view('landing', compact('featured', 'upcoming', 'projects'));
    }

    public function index()
    {
        $groups = Activity::whereNotIn('status', ['draft', 'archived'])->orderBy('start_at')->get()
            ->groupBy(fn ($a) => $a->start_at->format('F Y'));
        return view('activities.index', compact('groups'));
    }

    public function project(Project $project)
    {
        abort_unless($project->active, 404);
        $activities = $project->activities()->whereNotIn('status', ['draft', 'archived'])->orderBy('start_at')->get();
        return view('projects.show', compact('project', 'activities'));
    }

    public function show(Activity $activity)
    {
        abort_if($activity->status === 'draft', 404); // drafts are never visible by URL
        $activity->load('partner', 'project', 'leaderships.user');
        $mine = auth()->check()
            ? Registration::where('activity_id', $activity->id)->where('user_id', auth()->id())->where('status', 'registered')->first()
            : null;
        $u = auth()->user();
        $see = $u && ($mine || $u->isStaff() || $u->leadsActivity($activity));
        $updates = $see ? $activity->announcements()->with('author')->get() : collect();
        $canCopy = $u && ($u->isStaff() || $u->leadsActivity($activity));
        return view('activities.show', ['a' => $activity, 'mine' => $mine, 'updates' => $updates, 'canCopy' => $canCopy]);
    }
}
