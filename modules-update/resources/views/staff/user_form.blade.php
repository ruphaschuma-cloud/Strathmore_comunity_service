@extends('layouts.app')
@section('title', $u ? 'Edit user' : 'Add user')
@section('content')
<h1>{{ $u ? 'Edit '.$u->name : 'Add user' }}</h1>
@php $have = $u ? $u->roles->pluck('role')->all() : []; @endphp
<div class="card narrow" style="margin-left:0">
<form method="post" action="{{ $u ? route('staff.users.update', $u) : route('staff.users.store') }}">@csrf @if($u) @method('PUT') @endif
  <label for="name">Name</label><input id="name" name="name" value="{{ old('name', $u->name ?? '') }}" required>
  <label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email', $u->email ?? '') }}" {{ $u ? 'disabled' : 'required' }}>
  <label for="password">{{ $u ? 'New password (leave blank to keep)' : 'Password' }}</label><input id="password" name="password" type="text" minlength="8" autocomplete="off" {{ $u ? '' : 'required' }}>
  <label>Roles <span class="mut">(everyone is a volunteer)</span></label>
  @foreach($roles as $key => $label)
    <label style="font-weight:400"><input type="checkbox" name="roles[]" value="{{ $key }}" @checked(in_array($key, old('roles', $have)))> {{ $label }}</label>
  @endforeach
  <p class="mut">Leaders are assigned per activity from the activity page.</p>
  <p class="actions"><button class="btn">Save</button><a class="btn ghost" href="{{ route('staff.users') }}">Cancel</a></p>
</form></div>
@endsection
