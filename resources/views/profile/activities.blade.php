@extends('layouts.app')
@section('title', 'Activities attended')
@section('content')
<p><a href="{{ route('profile') }}">&larr; Back to profile</a></p>
<h1>Activities attended</h1>
<div class="card scroll">
  <p class="mut">{{ $history->count() }} attended &middot; {{ number_format($hours, 1) }} approved hours</p>
  <table><tr><th>Date</th><th>Activity</th><th>Hours</th><th>Status</th></tr>
  @forelse($history as $p)
    <tr><td>{{ $p->registration->activity->start_at->format('j M Y') }}</td>
      <td><a href="{{ route('activities.show', $p->registration->activity) }}">{{ $p->registration->activity->title }}</a></td>
      <td>{{ $p->hours }}</td><td><span class="badge {{ $p->review_state }}">{{ ucfirst($p->review_state) }}</span></td></tr>
  @empty <tr><td colspan="4" class="mut">You have not attended an activity yet.</td></tr> @endforelse</table>
</div>
@endsection
