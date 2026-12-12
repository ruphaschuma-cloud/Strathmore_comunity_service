@extends('layouts.app')
@section('title', 'Activities')
@section('content')
<h1>Activities</h1>
@forelse($groups as $month => $items)
  <div class="card">
    <h2 style="margin-top:0">{{ $month }}</h2>
    <div class="list">
    @foreach($items as $a)
      <a class="item" href="{{ route('activities.show', $a) }}">
        <span><span class="t">{{ $a->title }}</span><br>
          <span class="mut">{{ $a->start_at->format('D j M, g:i A') }} · {{ $a->location }} · {{ $a->spaces() }} of {{ $a->capacity }} places left</span></span>
        <span class="badge {{ $a->status === 'cancelled' ? 'cancelled' : $a->registrationState() }}">{{ $a->status === 'cancelled' ? 'Cancelled' : $a->registrationState() }}</span>
      </a>
    @endforeach
    </div>
  </div>
@empty <p class="mut">No activities published yet.</p> @endforelse
@endsection
