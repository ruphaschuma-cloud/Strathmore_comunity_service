@extends('layouts.app')
@section('title', 'Projects')
@section('content')
<h1>Projects</h1>
<p class="mut">Projects group activities. Active projects appear on the landing page; each opens a page listing its activities.</p>
<p><button type="button" class="btn" onclick="var f=document.getElementById('newproject');f.hidden=!f.hidden;if(!f.hidden)document.getElementById('name').focus()">+ Add project</button></p>
<form class="card" id="newproject" hidden method="post" action="{{ route('staff.projects.store') }}">@csrf
  <h2 style="margin-top:0">Add a project</h2>
  <label for="name">Name</label><input id="name" name="name" required>
  <label for="description">Short description</label><textarea id="description" name="description"></textarea>
  <p><button class="btn">Add project</button></p>
</form>
@foreach($projects as $p)
<form class="card" method="post" action="{{ route('staff.projects.update', $p) }}">@csrf @method('PUT')
  <div class="row">
    <div><label for="n{{ $p->id }}">Name</label><input id="n{{ $p->id }}" name="name" value="{{ $p->name }}" required></div>
    <div><label for="d{{ $p->id }}">Description</label><input id="d{{ $p->id }}" name="description" value="{{ $p->description }}"></div>
  </div>
  <div class="actions" style="margin-top:10px">
    <label style="margin:0"><input type="checkbox" name="active" value="1" @checked($p->active)> Show on landing page</label>
    <span class="mut">{{ $p->activities_count }} {{ \Illuminate\Support\Str::plural('activity', $p->activities_count) }}</span>
    <button class="btn sm">Save</button>
    <a class="btn ghost sm" href="{{ route('projects.show', $p) }}" target="_blank">View public page</a>
  </div>
</form>
@endforeach
@endsection
