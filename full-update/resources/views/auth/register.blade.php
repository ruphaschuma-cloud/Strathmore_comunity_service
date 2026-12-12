@extends('layouts.app')
@section('title', 'Create account')
@section('content')
<div class="narrow card">
  <h1>Create account</h1>
  <p class="mut">Use your university email. An email address alone does not prove ownership; verification will be added with IT.</p>
  <form method="post" action="{{ url('/register') }}">@csrf
    <label for="name">Full name</label><input id="name" name="name" value="{{ old('name') }}" required>
    <label for="email">University email</label><input id="email" type="email" name="email" value="{{ old('email') }}" required>
    <label for="password">Password (8+ characters)</label><input id="password" type="password" name="password" required>
    <label for="pc">Confirm password</label><input id="pc" type="password" name="password_confirmation" required>
    <p><button class="btn">Create account</button></p>
  </form>
</div>
@endsection
