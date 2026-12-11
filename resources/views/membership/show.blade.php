@extends('layouts.app')
@section('title', 'Membership')
@section('content')
<h1>Membership</h1>
<div class="card">
  <span class="badge {{ $state[0] }}">{{ $state[1] }}</span>
  <p>{{ $state[2] }}</p>
  @if($period && in_array($state[0], ['renewal','rejected']))
    <p>Period: <strong>{{ $period->name }}</strong> ({{ $period->start_date->format('j M Y') }} – {{ $period->end_date->format('j M Y') }}) · Fee: <strong>{{ $period->currency }} {{ number_format($period->fee) }}</strong></p>
    <p class="mut">Pay using the department's official channel, then enter the payment reference below. Staff verify it against the official record; a typed reference alone does not confirm payment.</p>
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
