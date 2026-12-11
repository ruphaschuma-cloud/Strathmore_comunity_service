@extends('layouts.app')
@section('title', 'Leading')
@section('content')
<h1>Activities I lead</h1>
<div class="card list">
@forelse($activities as $a)
  <a class="item" href="{{ route('leader.show', $a) }}"><span><span class="t">{{ $a->title }}</span><br><span class="mut">{{ $a->start_at->format('D j M Y, g:i A') }} · {{ $a->location }}</span></span><span class="badge {{ $a->status }}">{{ ucfirst($a->status) }}</span></a>
@empty <p class="mut">You are not assigned to any activity.</p> @endforelse
</div>
@endsection
