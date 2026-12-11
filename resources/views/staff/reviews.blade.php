@extends('layouts.app')
@section('title', 'Service review')
@section('content')
<h1>Service records to approve</h1>
<div class="card scroll"><p class="mut">You cannot approve your own records or records you submitted.</p>
<table><tr><th>Volunteer</th><th>Activity</th><th>Attendance</th><th>Hours</th><th>Tasks / note</th><th>Decision</th></tr>
@forelse($items as $p)<tr><td>{{ $p->registration->user->name }}</td><td>{{ $p->registration->activity->title }}</td><td>{{ ucfirst($p->attendance) }}</td><td>{{ $p->hours }}</td>
  <td>{{ $p->tasks }}@if($p->review_note)<div class="mut">Change reason: {{ $p->review_note }}</div>@endif</td>
  <td><form method="post" action="{{ route('staff.reviews.decide', $p) }}" class="actions">@csrf<input name="note" placeholder="Reason if returning" style="min-width:150px">
    <button class="btn sm" name="decision" value="approve">Approve</button><button class="btn bad sm" name="decision" value="reject">Return</button></form></td></tr>
@empty <tr><td colspan="6" class="mut">Nothing waiting.</td></tr> @endforelse</table></div>
@endsection
