@extends('layouts.app')
@section('title', 'Manage activities')
@section('content')
<div class="actions" style="justify-content:space-between"><h1>Activities</h1><a class="btn" href="{{ route('staff.activities.create') }}">New activity</a></div>
<div class="card scroll"><table><tr><th>Activity</th><th>Project</th><th>Date</th><th>Status</th><th>Registered</th></tr>
@foreach($activities as $a)<tr><td><a href="{{ route('staff.activities.edit', $a) }}">{{ $a->title }}</a>@if($a->featured) <span class="badge">Featured</span>@endif</td>
  <td>{{ $a->project?->name }}</td><td>{{ $a->start_at->format('j M Y, g:i A') }}</td><td><span class="badge {{ $a->status }}">{{ ucfirst($a->status) }}</span></td><td>{{ $a->taken() }} / {{ $a->capacity }}</td></tr>@endforeach
</table></div>
@endsection
