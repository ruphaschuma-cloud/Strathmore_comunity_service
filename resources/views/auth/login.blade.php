@extends('layouts.app')
@section('title', 'Sign in')
@section('content')
<div class="narrow card">
  <h1>Sign in</h1>
  <p class="mut">Development sign-in with test accounts. Production will use the university's approved identity service.</p>
  <form method="post" action="{{ url('/login') }}">@csrf
    <label for="email">University email</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
    <label for="password">Password</label><input id="password" type="password" name="password" required>
    <label><input type="checkbox" name="remember" value="1"> Keep me signed in</label>
    <p><button class="btn">Sign in</button></p>
  </form>
  <p class="mut"><a href="{{ route('password.request') }}">Forgot password?</a></p>
  <p class="mut">New volunteer? <a href="{{ route('register') }}">Create an account</a></p>
</div>
@endsection
