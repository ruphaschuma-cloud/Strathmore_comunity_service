@extends('layouts.app')
@section('title', $a->title)
@section('content')
@php $state = $a->registrationState(); @endphp
<div class="card">
  <span class="badge {{ $a->status }}">{{ ucfirst($a->status) }}</span>
  @if($a->featured)<span class="badge">Activity of the Week</span>@endif
  <h1>{{ $a->title }}</h1>
  @if($a->status === 'cancelled')<div class="flash err"><strong>This activity was cancelled.</strong> {{ $a->cancel_reason }}</div>@endif
  <p>{{ $a->purpose }}</p>
  <div class="grid">
    <div><div class="mut">When</div>{{ $a->start_at->format('D j M Y, g:i A') }} – {{ $a->end_at->format('g:i A') }}</div>
    <div><div class="mut">Where</div>{{ $a->location }}</div>
    <div><div class="mut">Places</div>{{ $a->spaces() }} of {{ $a->capacity }} left</div>
    <div><div class="mut">Register by</div>{{ $a->deadline()->format('j M, g:i A') }}</div>
    @if($a->project)<div><div class="mut">Project</div><a href="{{ route('projects.show', $a->project) }}">{{ $a->project->name }}</a></div>@endif
    @if($a->partner)<div><div class="mut">Partner</div>{{ $a->partner->name }}</div>@endif
    @if($a->leaderships->count())<div><div class="mut">Led by</div>{{ $a->leaderships->pluck('user.name')->join(', ') }}</div>@endif
    @if($a->eligibility)<div><div class="mut">Eligibility</div>{{ $a->eligibility }}</div>@endif
  </div>
  @if($a->requirements)<h2>What to bring / know</h2><p style="white-space:pre-line">{{ $a->requirements }}</p>@endif

  <div class="actions" style="margin-top:18px">
    @if($mine)
      <span class="badge active">You are registered</span>
      @if(!$a->start_at->isPast())
      <form method="post" action="{{ route('activities.unregister', $a) }}" class="inline">@csrf @method('DELETE')<button class="btn ghost">Cancel registration</button></form>
      @endif
    @elseif($state === 'Open')
      @auth
        <form method="post" action="{{ route('activities.register', $a) }}" class="inline">@csrf<button class="btn">Register</button></form>
        @if(!auth()->user()->isActiveMember())<span class="mut">Active membership required — <a href="{{ route('membership') }}">renew here</a>.</span>@endif
      @else
        <a class="btn" href="{{ route('login', ['next' => parse_url(route('activities.show', $a), PHP_URL_PATH)]) }}">Sign in to register</a>
      @endauth
    @else
      <span class="badge {{ $state }}">{{ $state }}</span>
    @endif
    @if($canCopy)<button class="btn ghost" type="button" id="copy">Copy link</button>@endif
  </div>
</div>
@if($updates->count())
<div class="card">
  <h2 style="margin-top:0">Updates from the leaders</h2>
  @foreach($updates as $n)
    <div style="padding:8px 0;border-top:1px solid var(--line)">{{ $n->message }}<div class="mut">{{ $n->author->name }} · {{ $n->created_at->diffForHumans() }}</div></div>
  @endforeach
</div>
@endif
@if($canCopy)
<script>
document.getElementById('copy').addEventListener('click', function(){
  var b=this, url={{ \Illuminate\Support\Js::from(route('activities.show', $a)) }};
  (navigator.clipboard ? navigator.clipboard.writeText(url) : Promise.reject()).then(function(){b.textContent='Link copied'},function(){window.prompt('Copy this link',url)});
});
</script>
@endif
@endsection
