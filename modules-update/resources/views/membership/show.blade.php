@extends('layouts.app')
@section('title', 'Membership')
@section('content')
<h1>Membership</h1>

<div class="grid">
  <div class="card">
    <div class="mut">Status</div>
    <div style="margin:8px 0"><span class="badge {{ $state[0] }}">{{ $state[1] }}</span></div>
    <div class="mut">{{ $state[2] }}</div>
  </div>
  @if($period)
  <div class="card">
    <div class="mut">Membership period</div>
    <div class="stat" style="font-size:1.4rem">{{ $period->name }}</div>
    <div class="mut">{{ $period->start_date->format('j M Y') }} to {{ $period->end_date->format('j M Y') }}</div>
  </div>
  <div class="card">
    <div class="mut">Annual fee</div>
    <div class="stat">{{ $period->currency }} {{ number_format($period->fee) }}</div>
    <div class="mut">Paid once per period</div>
  </div>
  @endif
</div>

@if($state[0] === 'active')
  <div class="card feature" style="margin-top:20px">
    <div class="feature-title">You're all set</div>
    <p>Your membership is active, so you can register for activities.</p>
    <a class="btn" href="{{ route('activities.index') }}">Browse activities</a>
  </div>
@elseif($state[0] === 'pending')
  <div class="card feature" style="margin-top:20px">
    <div class="feature-title">Your payment is being checked</div>
    <p>Staff are verifying your payment. Registration opens as soon as it is approved, and you will get a notice.</p>
  </div>
@elseif($period && in_array($state[0], ['renewal', 'rejected']))
  <h2 class="section-title">Activate your membership</h2>

  @if($mpesaReady)
    <div class="card feature">
      <div class="feature-title">Pay with M-Pesa</div>
      @if($waiting)
        <p id="wait-msg">Waiting for you to approve on your phone...</p>
        <p class="mut">Enter your M-Pesa PIN when the prompt appears. This page updates by itself.</p>
        <script>
        (function(){var url={{ \Illuminate\Support\Js::from(route('membership.pay.status', $waiting)) }},el=document.getElementById('wait-msg');
        function check(){fetch(url,{headers:{'Accept':'application/json'},credentials:'same-origin'}).then(function(r){return r.json()}).then(function(d){
          el.textContent=d.message; if(d.final){setTimeout(function(){location.reload()},1500)}else{setTimeout(check,4000)}}).catch(function(){setTimeout(check,6000)})}
        setTimeout(check,3000)})();
        </script>
      @else
        <p class="mut">Enter your Safaricom number. A prompt appears on your phone, and your membership turns on as soon as you approve it.</p>
        <form method="post" action="{{ route('membership.pay') }}">@csrf
          <label for="phone">M-Pesa phone number</label>
          <input id="phone" name="phone" value="{{ old('phone', auth()->user()->phone) }}" placeholder="0712345678" inputmode="tel" required style="max-width:320px">
          <p><button class="btn gold">Send payment request to my phone</button></p>
        </form>
      @endif
    </div>
  @endif

  <div class="card">
    <div class="feature-title" style="font-size:1.15rem">{{ $mpesaReady ? 'Paid another way?' : 'Pay, then submit your reference' }}</div>
    <ol style="padding-left:20px;margin:10px 0 14px">
      <li>Pay {{ $period->currency }} {{ number_format($period->fee) }} using the department's official channel.</li>
      <li>Type the payment reference (for example your M-Pesa code) below.</li>
      <li>Staff check it against the official record and turn your membership on.</li>
    </ol>
    <form method="post" action="{{ route('membership.submit') }}">@csrf
      <label for="reference">Payment reference</label>
      <input id="reference" name="reference" value="{{ old('reference') }}" placeholder="e.g. SLK1A2B3C4" required style="max-width:320px">
      <p><button class="btn">Submit payment</button></p>
    </form>
  </div>
@endif

<h2 class="section-title">History</h2>
<div class="card scroll">
  <table><tr><th>Period</th><th>Status</th><th>Reference</th></tr>
  @forelse($history as $m)
    <tr><td>{{ $m->period->name }}</td><td><span class="badge {{ $m->status }}">{{ ucfirst($m->status) }}</span></td><td>{{ $m->payment?->reference }}</td></tr>
  @empty
    <tr><td colspan="3" class="mut">No membership records yet.</td></tr>
  @endforelse
  </table>
</div>
@endsection
