@extends('layouts.app')
@section('title', 'Forgot password')
@section('content')
<div class="narrow card">
  <h1>Forgot password</h1>
  <p class="mut">Enter your university email and we will send you a reset link.</p>
  <form method="post" action="{{ route('password.email') }}">@csrf
    <label for="email">University email</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
    <p><button class="btn">Send reset link</button></p>
  </form>
  <p class="mut"><a href="{{ route('login') }}">Back to sign in</a></p>
</div>
@endsection
