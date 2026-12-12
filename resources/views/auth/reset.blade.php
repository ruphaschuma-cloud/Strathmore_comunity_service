@extends('layouts.app')
@section('title', 'Reset password')
@section('content')
<div class="narrow card">
  <h1>Choose a new password</h1>
  <form method="post" action="{{ route('password.update') }}">@csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email', $email) }}" required>
    <label for="password">New password</label><input id="password" type="password" name="password" minlength="8" required>
    <label for="password_confirmation">Repeat password</label><input id="password_confirmation" type="password" name="password_confirmation" required>
    <p><button class="btn">Update password</button></p>
  </form>
</div>
@endsection
