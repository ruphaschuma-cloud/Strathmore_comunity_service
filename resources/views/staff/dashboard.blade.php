@extends('layouts.app')
@section('title', 'Staff')
@section('content')
<h1>Staff dashboard</h1>
<div class="grid">
  <div class="card"><div class="mut">Payments to verify</div><div class="stat">{{ $pendingPayments }}</div>@if(auth()->user()->canReviewPayments())<a href="{{ route('staff.payments') }}">Review</a>@endif</div>
  <div class="card"><div class="mut">Service records to approve</div><div class="stat">{{ $pendingService }}</div><a href="{{ route('staff.reviews') }}">Review</a></div>
  <div class="card"><div class="mut">Live activities</div><div class="stat">{{ $activityCount }}</div><a href="{{ route('staff.activities') }}">Manage</a></div>
</div>
<div class="card actions">
  <a class="btn" href="{{ route('staff.activities.create') }}">New activity</a>
  <a class="btn ghost" href="{{ route('staff.projects') }}">Projects</a>
  <a class="btn ghost" href="{{ route('staff.partners') }}">Partners</a>
  <a class="btn ghost" href="{{ route('staff.reports') }}">Reports</a>
  <form class="inline" method="post" action="{{ route('staff.reminders') }}">@csrf<button class="btn ghost">Send tomorrow's reminders</button></form>
  @if(auth()->user()->isAdmin())<a class="btn ghost" href="{{ route('staff.users') }}">Users and roles</a><a class="btn ghost" href="{{ route('staff.periods') }}">Membership periods</a><a class="btn ghost" href="{{ route('staff.payment.settings') }}">Payment account</a>@endif
</div>
<div class="card scroll"><h2 style="margin-top:0">Upcoming calendar</h2>
  <table><tr><th>Date</th><th>Activity</th><th>Status</th><th>Registered</th></tr>
  @forelse($upcoming as $a)<tr><td>{{ $a->start_at->format('D j M, g:i A') }}</td><td><a href="{{ route('staff.activities.edit', $a) }}">{{ $a->title }}</a></td>
    <td><span class="badge {{ $a->status }}">{{ ucfirst($a->status) }}</span></td><td>{{ $a->taken() }} / {{ $a->capacity }}</td></tr>
  @empty <tr><td colspan="4" class="mut">Nothing scheduled.</td></tr> @endforelse</table></div>
@endsection
