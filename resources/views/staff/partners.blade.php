@extends('layouts.app')
@section('title', 'Partners')
@section('content')
<h1>Partner organisations</h1>
<form class="card" method="post" action="{{ route('staff.partners.store') }}">@csrf
  <div class="row"><div><label for="name">Name</label><input id="name" name="name" required></div>
  <div><label for="cp">Contact person</label><input id="cp" name="contact_person"></div>
  <div><label for="cd">Contact details</label><input id="cd" name="contact_details"></div></div><p><button class="btn">Add partner</button></p>
</form>
<div class="card scroll"><table><tr><th>Name</th><th>Contact</th><th>Details</th></tr>
@foreach($partners as $p)<tr><td>{{ $p->name }}</td><td>{{ $p->contact_person }}</td><td>{{ $p->contact_details }}</td></tr>@endforeach</table></div>
@endsection
