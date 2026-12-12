@extends('layouts.app')
@section('title', 'My profile')
@section('content')
@php $u = auth()->user(); [$code, $label] = $u->membershipState(); @endphp
<h1>My profile</h1>
<div class="card">
  <h2 style="margin-top:0">My details</h2>
  <div class="row">
    <div><div class="mut">Name</div><strong>{{ $u->name }}</strong></div>
    <div><div class="mut">Email</div><strong>{{ $u->email }}</strong></div>
    <div><div class="mut">Membership</div><span class="badge {{ $code }}">{{ $label }}</span></div>
    <div><div class="mut">Member since</div><strong>{{ $u->created_at->format('j M Y') }}</strong></div>
    <div><div class="mut">Activities attended</div><strong>{{ $attended }}</strong></div>
    <div><div class="mut">Approved hours</div><strong>{{ number_format($hours, 1) }}</strong></div>
  </div>
  <p class="mut">Your email, membership and hours are managed by the university and cannot be edited here.</p>
  <p class="actions">
    <a class="btn" href="{{ route('profile.activities') }}">Activities attended</a>
    <button type="button" class="btn ghost" onclick="var f=document.getElementById('pw');f.hidden=!f.hidden;if(!f.hidden)document.getElementById('current_password').focus()">Change password</button>
  </p>
</div>

<div class="card" id="pw" {{ $errors->hasAny(['current_password', 'password']) ? '' : 'hidden' }}>
  <h2 style="margin-top:0">Change password</h2>
  <form method="post" action="{{ route('profile.password') }}" style="max-width:380px">@csrf @method('PUT')
    <label for="current_password">Current password</label><input id="current_password" type="password" name="current_password" required>
    <label for="password">New password</label><input id="password" type="password" name="password" minlength="8" required>
    <label for="password_confirmation">Repeat new password</label><input id="password_confirmation" type="password" name="password_confirmation" required>
    <p><button class="btn">Save new password</button></p>
  </form>
</div>

<div class="card">
  <h2 style="margin-top:0">Contact details</h2>
  <form method="post" action="{{ route('profile.update') }}" style="max-width:380px">@csrf @method('PUT')
    <label for="name">Name</label><input id="name" name="name" value="{{ old('name', $u->name) }}" required>
    <label for="phone">M-Pesa phone number</label><input id="phone" name="phone" value="{{ old('phone', $u->phone) }}" placeholder="0712345678" inputmode="tel">
    <p><button class="btn">Save</button></p>
  </form>
</div>
@endsection
