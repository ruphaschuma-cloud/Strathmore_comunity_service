@extends('layouts.app')
@section('title', 'My dashboard')
@section('content')
<h1>Hello, {{ auth()->user()->name }}</h1>
@if($notices->count())
<div class="card"><strong>Notices</strong>
  <ul>@foreach($notices as $n)<li>{{ $n->message }}</li>@endforeach</ul>
  <form method="post" action="{{ route('notices.read') }}">@csrf<button class="btn ghost sm">Mark as read</button></form></div>
@endif
<div class="grid">
  <div class="card"><div class="mut">Membership</div><span class="badge {{ $state[0] }}">{{ $state[1] }}</span>
    <p class="mut">{{ $state[2] }}</p>@if($state[0] !== 'active')<a class="btn sm" href="{{ route('membership') }}">Renew / view</a>@endif</div>
  <div class="card"><div class="mut">Approved hours</div><div class="stat">{{ number_format($approved, 1) }}</div></div>
  <div class="card"><div class="mut">Pending hours</div><div class="stat">{{ number_format($pending, 1) }}</div><div class="mut">Waiting for staff approval</div></div>
</div>

<div class="card"><h2 style="margin-top:0">Upcoming registrations</h2>
  <div class="list">@forelse($upcoming as $r)
    <a class="item" href="{{ route('activities.show', $r->activity) }}"><span class="t">{{ $r->activity->title }}</span><span class="mut">{{ $r->activity->start_at->format('D j M, g:i A') }}</span></a>
  @empty <p class="mut">Nothing yet. <a href="{{ route('activities.index') }}">Find an activity</a>.</p> @endforelse</div></div>

<div class="card scroll"><h2 style="margin-top:0">Service history</h2>
  <table><tr><th>Activity</th><th>Attendance</th><th>Hours</th><th>Status</th></tr>
  @forelse($history as $p)<tr><td>{{ $p->registration->activity->title }}</td><td>{{ ucfirst($p->attendance) }}</td><td>{{ $p->hours }}</td>
    <td><span class="badge {{ $p->review_state }}">{{ $p->review_state === 'submitted' ? 'Pending' : ucfirst($p->review_state) }}</span>@if($p->review_state==='rejected')<div class="mut">{{ $p->review_note }}</div>@endif</td></tr>
  @empty <tr><td colspan="4" class="mut">No service records yet.</td></tr> @endforelse</table></div>
@endsection
