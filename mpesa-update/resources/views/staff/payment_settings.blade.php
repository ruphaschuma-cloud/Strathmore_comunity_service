@extends('layouts.app')
@section('title', 'Payment account')
@section('content')
<h1>Payment account</h1>
<p class="mut">The account that receives membership fees through M-Pesa (STK Push). Change it here at any time. New payments use the new account straight away; past payments keep a record of the account they went to.</p>

<form class="card" method="post" action="{{ route('staff.payment.settings.update') }}">@csrf @method('PUT')
  <div class="row">
    <div><label for="environment">Mode</label>
      <select id="environment" name="environment"><option value="sandbox" @selected(old('environment', $s->environment) === 'sandbox')>Sandbox (testing, no real money)</option><option value="production" @selected(old('environment', $s->environment) === 'production')>Production (real money)</option></select></div>
    <div><label for="type">Account type</label>
      <select id="type" name="type"><option value="paybill" @selected(old('type', $s->type) === 'paybill')>Paybill</option><option value="till" @selected(old('type', $s->type) === 'till')>Till (Buy Goods)</option></select></div>
  </div>
  <div class="row">
    <div><label for="shortcode">Business shortcode (paybill number, or the store number for a till)</label><input id="shortcode" name="shortcode" value="{{ old('shortcode', $s->shortcode) }}" inputmode="numeric" required></div>
    <div><label for="till_number">Till number (only for a till)</label><input id="till_number" name="till_number" value="{{ old('till_number', $s->till_number) }}" inputmode="numeric"></div>
    <div><label for="account_reference">Account reference (letters and numbers, max 12)</label><input id="account_reference" name="account_reference" value="{{ old('account_reference', $s->account_reference) }}" maxlength="12"></div>
  </div>
  <div class="row">
    <div><label for="consumer_key">Consumer key {!! $s->consumer_key ? '<span class="badge active">saved</span>' : '' !!}</label><input id="consumer_key" type="password" name="consumer_key" autocomplete="off" placeholder="{{ $s->consumer_key ? 'Leave blank to keep the saved one' : '' }}"></div>
    <div><label for="consumer_secret">Consumer secret {!! $s->consumer_secret ? '<span class="badge active">saved</span>' : '' !!}</label><input id="consumer_secret" type="password" name="consumer_secret" autocomplete="off" placeholder="{{ $s->consumer_secret ? 'Leave blank to keep the saved one' : '' }}"></div>
    <div><label for="passkey">Passkey {!! $s->passkey ? '<span class="badge active">saved</span>' : '' !!}</label><input id="passkey" type="password" name="passkey" autocomplete="off" placeholder="{{ $s->passkey ? 'Leave blank to keep the saved one' : '' }}"></div>
  </div>
  <label><input type="checkbox" name="enabled" value="1" @checked(old('enabled', $s->enabled))> Turn M-Pesa payments on</label>
  <p class="mut">Keys and passkey are stored encrypted and never shown again. These come from your Safaricom Daraja app (Lipa Na M-Pesa Online).</p>
  <p><button class="btn">Save payment account</button></p>
</form>

<div class="card">
  <h2 style="margin-top:0">Callback address</h2>
  <p class="mut">Safaricom sends the payment result here. It is added to every request automatically, so there is nothing to register. It only works when the site is public on https (not on 127.0.0.1); locally the page still confirms payments by asking Safaricom directly.</p>
  <p><code style="word-break:break-all">{{ route('pay.callback', $s->callback_token) }}</code></p>
  <form method="post" action="{{ route('staff.payment.settings.token') }}">@csrf<button class="btn ghost sm">Create a new secret address</button></form>
</div>

<div class="card scroll"><h2 style="margin-top:0">Recent M-Pesa payments</h2>
<table><tr><th>When</th><th>Volunteer</th><th>Phone</th><th>Amount</th><th>Account</th><th>Receipt</th><th>Status</th></tr>
@forelse($recent as $r)<tr><td>{{ $r->created_at->format('j M, g:i A') }}</td><td>{{ $r->user->name }}</td><td>{{ $r->maskedPhone() }}</td><td>KES {{ number_format($r->amount) }}</td><td>{{ $r->shortcode }}</td><td>{{ $r->receipt }}</td>
  <td><span class="badge {{ $r->status === 'paid' ? 'approved' : ($r->status === 'failed' || $r->status === 'cancelled' ? 'rejected' : 'pending') }}">{{ ucfirst(str_replace('_', ' ', $r->status)) }}</span>@if($r->result_desc)<div class="mut">{{ $r->result_desc }}</div>@endif</td></tr>
@empty <tr><td colspan="7" class="mut">No M-Pesa payments yet.</td></tr> @endforelse</table></div>
@endsection
