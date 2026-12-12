@extends('layouts.app')
@section('title', $a->exists ? 'Edit activity' : 'New activity')
@section('content')
@php $fmt = 'Y-m-d\TH:i'; $v = fn($f) => old($f, $a->$f); $dt = fn($f) => old($f, $a->$f?->format($fmt)); @endphp
<h1>{{ $a->exists ? 'Edit activity' : 'New activity' }}</h1>
<form class="card" method="post" action="{{ $a->exists ? route('staff.activities.update', $a) : route('staff.activities.store') }}">@csrf @if($a->exists) @method('PUT') @endif
  <label for="title">Title</label><input id="title" name="title" value="{{ $v('title') }}" required>
  <label for="purpose">Purpose</label><textarea id="purpose" name="purpose" required>{{ $v('purpose') }}</textarea>
  <div class="row">
    <div><label for="category">Category</label><input id="category" name="category" value="{{ $v('category') }}"></div>
    <div><label for="project_id">Project</label><select id="project_id" name="project_id"><option value="">No project</option>@foreach($projects as $pr)<option value="{{ $pr->id }}" @selected($v('project_id') == $pr->id)>{{ $pr->name }}</option>@endforeach</select></div>
    <div><label for="partner_id">Partner</label><select id="partner_id" name="partner_id"><option value="">None</option>@foreach($partners as $p)<option value="{{ $p->id }}" @selected($v('partner_id') == $p->id)>{{ $p->name }}</option>@endforeach</select></div>
    <div><label for="location">Location</label><input id="location" name="location" value="{{ $v('location') }}" required></div>
  </div>
  <div class="row">
    <div><label for="start_at">Starts</label><input id="start_at" type="datetime-local" name="start_at" value="{{ $dt('start_at') }}" required></div>
    <div><label for="end_at">Ends</label><input id="end_at" type="datetime-local" name="end_at" value="{{ $dt('end_at') }}" required></div>
    <div><label for="registration_opens">Registration opens</label><input id="registration_opens" type="datetime-local" name="registration_opens" value="{{ $dt('registration_opens') }}"></div>
    <div><label for="registration_deadline">Registration deadline</label><input id="registration_deadline" type="datetime-local" name="registration_deadline" value="{{ $dt('registration_deadline') }}"></div>
  </div>
  <div class="row">
    <div><label for="capacity">Capacity</label><input id="capacity" type="number" min="1" name="capacity" value="{{ $v('capacity') }}" required></div>
    <div><label for="effort_level">Effort level</label><select id="effort_level" name="effort_level">@foreach(['light','moderate','high'] as $o)<option value="{{ $o }}" @selected($v('effort_level') === $o)>{{ ucfirst($o) }}</option>@endforeach</select></div>
    <div><label for="eligibility">Eligibility</label><input id="eligibility" name="eligibility" value="{{ $v('eligibility') }}"></div>
  </div>
  <label for="requirements">Requirements (public): clothing, equipment, skills, transport</label><textarea id="requirements" name="requirements">{{ $v('requirements') }}</textarea>
  <label for="staff_notes">Staff-only notes (never shown publicly)</label><textarea id="staff_notes" name="staff_notes">{{ $v('staff_notes') }}</textarea>
  <p><button class="btn">{{ $a->exists ? 'Save changes' : 'Save draft' }}</button></p>
</form>

@if($a->exists)
<div class="card">
  <h2 style="margin-top:0">Status: <span class="badge {{ $a->status }}">{{ ucfirst($a->status) }}</span></h2>
  <form method="post" action="{{ route('staff.activities.status', $a) }}" class="actions">@csrf
    <select name="status" aria-label="New status">@foreach(\App\Models\Activity::TRANSITIONS[$a->status] ?? [] as $to)<option value="{{ $to }}">{{ $to === 'published' ? ($a->status === 'closed' ? 'Reopen registration' : 'Publish') : ucfirst($to) }}</option>@endforeach
      @if(in_array($a->status, ['draft','published','closed']))<option value="cancelled">Cancel activity</option>@endif</select>
    <input name="reason" placeholder="Reason (needed to cancel or reopen)" style="max-width:320px">
    <button class="btn">Apply</button>
  </form>
  <div class="actions" style="margin-top:12px">
    @if($a->status !== 'draft')<a class="btn ghost sm" href="{{ route('activities.show', $a) }}">Public page</a>@endif
    <form method="post" action="{{ route('staff.activities.feature', $a) }}" class="inline">@csrf<button class="btn ghost sm">{{ $a->featured ? 'Remove from featured' : 'Feature as Activity of the Week' }}</button></form>
  </div>
</div>

<div class="card">
  <h2 style="margin-top:0">Leaders</h2>
  <ul>@forelse($a->leaderships as $l)<li>{{ $l->user->name }} ({{ $l->user->email }})
    <form method="post" class="inline" action="{{ route('staff.activities.leaders.remove', [$a, $l]) }}">@csrf @method('DELETE')<button class="btn ghost sm">Remove</button></form></li>
  @empty <li class="mut">No leaders assigned.</li> @endforelse</ul>
  <form method="post" action="{{ route('staff.activities.leaders.add', $a) }}" class="actions">@csrf<input type="email" name="email" placeholder="Leader's university email" required style="max-width:320px"><button class="btn sm">Assign leader</button></form>
</div>

<div class="card scroll">
  <h2 style="margin-top:0">Registered ({{ $roster->count() }} / {{ $a->capacity }})</h2>
  <p><a class="btn ghost sm" href="{{ route('staff.activities.roster', $a) }}" target="_blank">Print list</a></p>
  <ul>@forelse($roster as $r)<li>{{ $r->user->name }} <span class="mut">{{ $r->user->email }}</span></li>@empty<li class="mut">No registrations.</li>@endforelse</ul>
  <form method="post" action="{{ route('staff.activities.allocate', $a) }}" class="actions">@csrf<input type="email" name="email" placeholder="Allocate a volunteer by email" required style="max-width:320px"><button class="btn sm">Allocate</button></form>
  <p class="mut">Allocation follows the same rules: active membership, deadline and capacity.</p>
</div>
@endif
@endsection
