@extends('layouts.app')
@section('title', 'Home')
@section('content')
<section class="hero">
  <h1>Serve. Learn. Make a difference.</h1>
  <p>Join Strathmore volunteers in meaningful community projects, and keep a verified record of your service.</p>
  <div class="actions">
    @guest <a class="btn gold" href="{{ route('login') }}">Sign in</a> @else <a class="btn gold" href="{{ route('dashboard') }}">My dashboard</a> @endguest
    <a class="btn light" href="{{ route('activities.index') }}">Browse activities</a>
  </div>
</section>

@if($projects->count())
<h2 class="section-title">Our projects</h2>
<div class="grid projects">
  @foreach($projects as $p)
  <a class="card proj" href="{{ route('projects.show', $p) }}">
    <span class="proj-ico">{{ strtoupper(substr($p->name, 0, 1)) }}</span>
    <div class="proj-name">{{ $p->name }}</div>
    <p class="mut">{{ \Illuminate\Support\Str::limit($p->description, 110) }}</p>
    <div class="proj-foot"><span class="badge">{{ $p->live_count }} {{ \Illuminate\Support\Str::plural('activity', $p->live_count) }}</span><span class="more">View activities &rarr;</span></div>
  </a>
  @endforeach
</div>
@endif

@if($featured)
<h2 class="section-title">Activity of the Week</h2>
<a class="card feature" href="{{ route('activities.show', $featured) }}">
  <div class="feature-title">{{ $featured->title }}</div>
  <p>{{ \Illuminate\Support\Str::limit($featured->purpose, 200) }}</p>
  <p class="mut">{{ $featured->start_at->format('D j M, g:i A') }} · {{ $featured->location }}</p>
  <span class="more">View &amp; register &rarr;</span>
</a>
@endif

<h2 class="section-title">Upcoming activities</h2>
<div class="card list">
  @forelse($upcoming as $a)
    <a class="item" href="{{ route('activities.show', $a) }}">
      <span><span class="t">{{ $a->title }}</span><br><span class="mut">{{ $a->start_at->format('D j M, g:i A') }} · {{ $a->location }}</span></span>
      <span class="badge {{ $a->registrationState() }}">{{ $a->registrationState() }}</span>
    </a>
  @empty <p class="mut">No upcoming activities yet.</p> @endforelse
</div>

<h2 class="section-title">How it works</h2>
<div class="grid steps">
  <div class="card step"><span class="num">1</span><strong>Sign in</strong><p class="mut">Use your university email.</p></div>
  <div class="card step"><span class="num">2</span><strong>Activate membership</strong><p class="mut">Pay the annual fee and submit your reference.</p></div>
  <div class="card step"><span class="num">3</span><strong>Register &amp; serve</strong><p class="mut">Pick an activity. Your hours are verified by staff.</p></div>
</div>
@endsection
