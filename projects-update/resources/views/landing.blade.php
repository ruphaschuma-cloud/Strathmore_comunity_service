@extends('layouts.app')
@section('title', 'Home')
@section('content')
<section class="hero">
  <h1>Serve. Learn. Make a difference.</h1>
  <p>The Community Service Department connects Strathmore volunteers with meaningful activities and keeps a verified record of your service.</p>
  <div class="actions">
    @guest <a class="btn gold" href="{{ route('login') }}">Sign in</a> @else <a class="btn gold" href="{{ route('dashboard') }}">My dashboard</a> @endguest
    <a class="btn ghost" href="{{ route('activities.index') }}">Browse activities</a>
  </div>
</section>

@if($projects->count())
<h2 style="margin-top:0">Our projects</h2>
<div class="grid" style="margin-bottom:8px">
  @foreach($projects as $p)
  <a class="card" href="{{ route('projects.show', $p) }}" style="text-decoration:none;color:inherit;margin:0">
    <div class="t" style="font-weight:700;color:var(--blue);font-size:1.05rem">{{ $p->name }}</div>
    <p class="mut" style="margin:6px 0">{{ \Illuminate\Support\Str::limit($p->description, 110) }}</p>
    <span class="badge">{{ $p->live_count }} {{ \Illuminate\Support\Str::plural('activity', $p->live_count) }}</span>
  </a>
  @endforeach
</div>
@endif

@if($featured)
<div class="card">
  <span class="badge">Activity of the Week</span>
  <h2 style="margin-top:8px"><a href="{{ route('activities.show', $featured) }}">{{ $featured->title }}</a></h2>
  <p>{{ \Illuminate\Support\Str::limit($featured->purpose, 200) }}</p>
  <p class="mut">{{ $featured->start_at->format('D j M, g:i A') }} · {{ $featured->location }}</p>
  <a class="btn" href="{{ route('activities.show', $featured) }}">View &amp; register</a>
</div>
@endif

<div class="grid">
  <div class="card" style="grid-column:span 2;min-width:0">
    <h2 style="margin-top:0">Upcoming activities</h2>
    <div class="list">
      @forelse($upcoming as $a)
        <a class="item" href="{{ route('activities.show', $a) }}">
          <span><span class="t">{{ $a->title }}</span><br><span class="mut">{{ $a->start_at->format('D j M, g:i A') }} · {{ $a->location }}</span></span>
          <span class="badge {{ $a->registrationState() }}">{{ $a->registrationState() }}</span>
        </a>
      @empty <p class="mut">No upcoming activities yet.</p> @endforelse
    </div>
  </div>
  @if($vow)
  <div class="card">
    <span class="badge">Volunteer of the Week</span>
    <h2>{{ $vow->user->name }}</h2>
    <p>{{ $vow->text }}</p>
  </div>
  @endif
</div>
@endsection
