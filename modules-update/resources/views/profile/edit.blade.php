@extends('layouts.app')
@section('title', 'My profile')
@section('content')
<h1>My profile</h1>
<div class="row">
  <div class="card">
    <h2 style="margin-top:0">Details</h2>
    <form method="post" action="{{ route('profile.update') }}">@csrf @method('PUT')
      <label for="name">Name</label><input id="name" name="name" value="{{ old('name', auth()->user()->name) }}" required>
      <label>Email</label><input value="{{ auth()->user()->email }}" disabled>
      <label for="phone">M-Pesa phone number</label><input id="phone" name="phone" value="{{ old('phone', auth()->user()->phone) }}" placeholder="0712345678" inputmode="tel">
      <p><button class="btn">Save</button></p>
    </form>
  </div>
  <div class="card">
    <h2 style="margin-top:0">Change password</h2>
    <form method="post" action="{{ route('profile.password') }}">@csrf @method('PUT')
      <label for="current_password">Current password</label><input id="current_password" type="password" name="current_password" required>
      <label for="password">New password</label><input id="password" type="password" name="password" minlength="8" required>
      <label for="password_confirmation">Repeat new password</label><input id="password_confirmation" type="password" name="password_confirmation" required>
      <p><button class="btn">Change password</button></p>
    </form>
  </div>
</div>
@endsection
