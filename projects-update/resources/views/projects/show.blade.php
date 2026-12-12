@extends('layouts.app')
@section('title', $project->name)
@section('content')
<p class="mut"><a href="{{ route('home') }}">&larr; All projects</a></p>
<h1>{{ $project->name }}</h1>
@if($project->description)<p>{{ $project->description }}</p>@endif
<div class="card list">
  <h2 style="margin-top:0">Activities in this project</h2>
  @forelse($activities as $a)
    <a class="item" href="{{ route('activities.show', $a) }}">
      <span><span class="t">{{ $a->title }}</span><br>
        <span class="mut">{{ $a->start_at->format('D j M Y, g:i A') }} · {{ $a->location }} · {{ $a->spaces() }} of {{ $a->capacity }} places left</span></span>
      <span class="badge {{ $a->status === 'cancelled' ? 'cancelled' : $a->registrationState() }}">{{ $a->status === 'cancelled' ? 'Cancelled' : $a->registrationState() }}</span>
    </a>
  @empty
    <p class="mut">No activities in this project yet.</p>
  @endforelse
</div>
@endsection
