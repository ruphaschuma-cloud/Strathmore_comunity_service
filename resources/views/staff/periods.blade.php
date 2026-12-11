@extends('layouts.app')
@section('title', 'Membership periods')
@section('content')
<h1>Membership periods</h1>
<form class="card" method="post" action="{{ route('staff.periods.store') }}">@csrf
  <div class="row">
    <div><label for="name">Name</label><input id="name" name="name" placeholder="2027/28" required></div>
    <div><label for="start_date">Start</label><input id="start_date" type="date" name="start_date" required></div>
    <div><label for="end_date">End</label><input id="end_date" type="date" name="end_date" required></div>
    <div><label for="fee">Fee (KES)</label><input id="fee" type="number" step="0.01" min="0" name="fee" required></div>
  </div><p><button class="btn">Open period</button></p>
</form>
<div class="card scroll"><table><tr><th>Name</th><th>Dates</th><th>Fee</th></tr>
@foreach($periods as $p)<tr><td>{{ $p->name }}</td><td>{{ $p->start_date->format('j M Y') }} – {{ $p->end_date->format('j M Y') }}</td><td>{{ $p->currency }} {{ number_format($p->fee) }}</td></tr>@endforeach</table></div>
@endsection
