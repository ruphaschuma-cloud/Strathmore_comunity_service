@extends('layouts.app')
@section('title', 'Volunteer of the Week')
@section('content')
<h1>Volunteer of the Week</h1>
<form class="card" method="post" action="{{ route('staff.recognition.store') }}">@csrf
  <p class="mut">Staff choose the recipient. Nothing is published without the volunteer's consent.</p>
  <label for="email">Volunteer's university email</label><input id="email" type="email" name="email" required>
  <label for="text">Appreciation text (shown publicly)</label><textarea id="text" name="text" required></textarea>
  <div class="row"><div><label for="sd">Show from</label><input id="sd" type="date" name="start_date" required></div><div><label for="ed">Show until</label><input id="ed" type="date" name="end_date" required></div></div>
  <label><input type="checkbox" name="consent" value="1" required> The volunteer agreed to their name and this text being shown publicly</label>
  <p><button class="btn">Publish</button></p>
</form>
<div class="card scroll"><table><tr><th>Volunteer</th><th>Dates</th></tr>
@foreach($posts as $p)<tr><td>{{ $p->user->name }}</td><td>{{ $p->start_date->format('j M') }} – {{ $p->end_date->format('j M Y') }}</td></tr>@endforeach</table></div>
@endsection
