@extends('layouts.app')
@section('title', 'Membership')
@section('content')
<h1>Membership</h1>
<div class="card">
  <span class="badge {{ $state[0] }}">{{ $state[1] }}</span>
  <p>{{ $state[2] }}</p>
  @if($period && in_array($state[0], ['renewal','rejected']))
    <p>Period: <strong>{{ $period->name }}</strong> ({{ $period->start_date->format('j M Y') }} – {{ $period->end_date->format('j M Y') }}) · Fee: <strong>{{ $period->currency }} {{ number_format($period->fee) }}</strong></p>
    @if($mpesaReady)
      <div class="card" style="margin-top:14px;border-left:6px solid var(--gold)">
        <h2 style="margin-top:0">Pay with M-Pesa</h2>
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
          <form method="post" action="{{ route('membership.pay') }}">@csrf
            <label for="phone">M-Pesa phone number</label><input id="phone" name="phone" value="{{ old('phone') }}" placeholder="0712345678" inputmode="tel" required>
            <p><button class="btn gold">Send payment request to my phone</button></p>
          </form>
        @endif
      </div>
      <p class="mut">Paid another way? Submit the reference below and staff will verify it.</p>
    @else
      <p class="mut">Pay using the department's official channel, then enter the payment reference below. Staff verify it against the official record; a typed reference alone does not confirm payment.</p>
    @endif
    <form method="post" action="{{ route('membership.submit') }}" enctype="multipart/form-data">@csrf
      <label for="reference">Payment reference</label><input id="reference" name="reference" value="{{ old('reference') }}" required>
      <label for="evidence">Evidence (optional: image or PDF, max 4 MB)</label><input id="evidence" type="file" name="evidence" accept=".jpg,.jpeg,.png,.pdf">
      <p><button class="btn">Submit payment</button></p>
    </form>
  @endif
</div>
<div class="card scroll"><h2 style="margin-top:0">History</h2>
  <table><tr><th>Period</th><th>Status</th><th>Reference</th></tr>
  @forelse($history as $m)<tr><td>{{ $m->period->name }}</td><td><span class="badge {{ $m->status }}">{{ ucfirst($m->status) }}</span></td><td>{{ $m->payment?->reference }}</td></tr>
  @empty <tr><td colspan="3" class="mut">No membership records yet.</td></tr> @endforelse</table></div>
@endsection
